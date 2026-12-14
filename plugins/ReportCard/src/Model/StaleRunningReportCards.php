<?php
declare(strict_types=1);

namespace ReportCard\Model;

use Cake\ORM\Table;
use DateTimeInterface;

/**
 * POCOR-9966: marks report cards whose worker is gone as errors, so they can be generated again.
 *
 * Works on any two tables with the report_card_processes and institution_students_report_cards columns it uses,
 * so it can be tested without the application (see plugins/ReportCard/tests). Used by
 * ReportCardProcessesTable::markStaleRunningAsError().
 */
class StaleRunningReportCards
{
    // report_card_processes.status (same values as ReportCardProcessesTable)
    public const PROCESS_NEW = 1;
    public const PROCESS_RUNNING = 2;
    public const PROCESS_ERROR = -1;
    // institution_students_report_cards.status (same values as InstitutionStudentsReportCardsTable)
    public const CARD_NEW = 1;
    public const CARD_IN_PROGRESS = 2;
    public const CARD_ERROR = -1;
    // settleUnfinished() results
    public const RESULT_ERROR = 'error';
    public const RESULT_QUEUED_AGAIN = 'queued_again';
    public const RESULT_NONE = 'none';

    /**
     * A row is stale when it is RUNNING and its 'modified' (stamped by the worker when it took the row, in the
     * system time zone) is more than $minutes before $now. Rows with no 'modified' and rows dated in the future
     * (e.g. stamped in UTC by an external script) are left alone: their age is unknown.
     * The student's report card is set to error only while it is still New or In progress, so a card that was
     * generated or published in the meantime is never touched.
     *
     * @param \Cake\ORM\Table $processes report_card_processes
     * @param \Cake\ORM\Table $studentCards institution_students_report_cards
     * @param \DateTimeInterface $now Current time in the system time zone.
     * @param int $minutes Age after which a RUNNING row is stale.
     * @param int|null $institutionId Only this institution's rows; null for all institutions.
     * @param int $limit Most rows handled in one call.
     * @return int Number of processes marked as errors.
     */
    public static function mark(
        Table $processes,
        Table $studentCards,
        DateTimeInterface $now,
        int $minutes,
        ?int $institutionId = null,
        int $limit = 1000
    ): int {
        $nowText = $now->format('Y-m-d H:i:s');
        $cutoff = \DateTimeImmutable::createFromInterface($now)->modify('-' . $minutes . ' minutes')->format('Y-m-d H:i:s');
        $staleWhere = [
            'status' => self::PROCESS_RUNNING,
            'modified IS NOT' => null,
            'modified <' => $cutoff,
        ];
        if (!empty($institutionId)) {
            $staleWhere['institution_id'] = $institutionId;
        }

        $stale = $processes->find()
            ->select(['report_card_id', 'student_id'])
            ->where($staleWhere)
            ->disableHydration()
            ->limit($limit)
            ->toArray();
        if (empty($stale)) {
            return 0;
        }

        $studentsByReportCard = [];
        foreach ($stale as $row) {
            $studentsByReportCard[$row['report_card_id']][] = $row['student_id'];
        }
        $marked = 0;
        foreach ($studentsByReportCard as $reportCardId => $studentIds) {
            $changed = $processes->updateAll(
                ['status' => self::PROCESS_ERROR, 'modified' => $nowText],
                $staleWhere + ['report_card_id' => $reportCardId, 'student_id IN' => $studentIds]
            );
            if ($changed > 0) {
                $studentCards->updateAll(['status' => self::CARD_ERROR], [
                    'report_card_id' => $reportCardId,
                    'student_id IN' => $studentIds,
                    'status IN' => [self::CARD_NEW, self::CARD_IN_PROGRESS],
                ]);
            }
            $marked += $changed;
        }

        return $marked;
    }

    /**
     * A worker's render ended but did not finish the student's report card (it failed, or returned without
     * saving), so the queue row is still RUNNING with the stamp the worker set when it took it ('modified' =
     * $claimedAt). Instead of leaving it "In progress" until the 40-minute rule above, it is settled now:
     *  - marked "run again" (Generate clicked while it ran: 'created' = claim stamp + 1 second, see
     *    ReportCardStatusesTable::addReportCardsToProcesses): back to New, keeping its place, and the student's card
     *    stays In progress; the data may have been fixed, so it is tried again;
     *  - otherwise: Error, and the student's card Error while it is still New or In progress.
     * One UPDATE decides between the two, so a click between checking and writing cannot be lost. A row that is no
     * longer RUNNING or no longer carries the claim stamp (completed, re-queued, marked by the 40-minute rule,
     * taken by another worker) is not touched.
     *
     * @param \Cake\ORM\Table $processes report_card_processes
     * @param \Cake\ORM\Table $studentCards institution_students_report_cards
     * @param array $record The claimed queue row: report_card_id, institution_class_id, student_id, institution_id,
     *   academic_period_id, education_grade_id.
     * @param string $claimedAt The 'modified' value the worker wrote when it took the row (Y-m-d H:i:s).
     * @param \DateTimeInterface $now Current time in the system time zone.
     * @return string RESULT_ERROR, RESULT_QUEUED_AGAIN or RESULT_NONE (row not touched).
     */
    public static function settleUnfinished(
        Table $processes,
        Table $studentCards,
        array $record,
        string $claimedAt,
        DateTimeInterface $now
    ): string {
        $nowText = $now->format('Y-m-d H:i:s');
        $runAgainCreated = (new \DateTimeImmutable($claimedAt))->modify('+1 second')->format('Y-m-d H:i:s');
        $processKeys = [
            'report_card_id' => $record['report_card_id'],
            'institution_class_id' => $record['institution_class_id'],
            'student_id' => $record['student_id'],
        ];
        $status = $processes->query()->newExpr()->case()
            ->when(['created' => $runAgainCreated])->then(self::PROCESS_NEW, 'integer')
            ->else(self::PROCESS_ERROR, 'integer');
        $changed = $processes->updateAll(
            ['status' => $status, 'modified' => $nowText],
            $processKeys + ['status' => self::PROCESS_RUNNING, 'modified' => $claimedAt]
        );
        if ($changed === 0) {
            return self::RESULT_NONE;
        }
        // Checked as "is it Error now" rather than "is it New": a row queued again may already have been taken by
        // another worker, and its card must then stay In progress. Nothing takes an Error row, so this is reliable.
        $isError = $processes->exists($processKeys + ['status' => self::PROCESS_ERROR, 'modified' => $nowText]);
        if (!$isError) {
            return self::RESULT_QUEUED_AGAIN;
        }
        $studentCards->updateAll(['status' => self::CARD_ERROR], [
            'report_card_id' => $record['report_card_id'],
            'student_id' => $record['student_id'],
            'institution_id' => $record['institution_id'],
            'academic_period_id' => $record['academic_period_id'],
            'education_grade_id' => $record['education_grade_id'],
            'status IN' => [self::CARD_NEW, self::CARD_IN_PROGRESS],
        ]);

        return self::RESULT_ERROR;
    }
}

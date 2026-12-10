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
    public const PROCESS_RUNNING = 2;
    public const PROCESS_ERROR = -1;
    // institution_students_report_cards.status (same values as InstitutionStudentsReportCardsTable)
    public const CARD_NEW = 1;
    public const CARD_IN_PROGRESS = 2;
    public const CARD_ERROR = -1;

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
}

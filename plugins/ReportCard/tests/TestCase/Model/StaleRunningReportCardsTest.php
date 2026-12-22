<?php
declare(strict_types=1);

namespace ReportCard\Test\TestCase\Model;

use Cake\Core\Configure;
use Cake\Database\Connection;
use Cake\Database\Driver\Sqlite;
use Cake\ORM\Table;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use ReportCard\Model\StaleRunningReportCards;
use ReportCard\Model\Table\ReportCardProcessesTable;

/**
 * POCOR-9966: the rule that marks report cards stuck In Progress as errors
 * (ReportCardProcessesTable::markStaleRunningAsError), on real tables in an in-memory SQLite database.
 */
class StaleRunningReportCardsTest extends TestCase
{
    private const NOW = '2026-12-10 07:30:00';
    private const MINUTES = ReportCardProcessesTable::STALE_RUNNING_MINUTES;

    // report_card_processes.status
    private const P_NEW = 1;
    private const P_RUNNING = 2;
    private const P_COMPLETED = 3;
    private const P_ERROR = -1;
    // institution_students_report_cards.status
    private const C_NEW = 1;
    private const C_IN_PROGRESS = 2;
    private const C_GENERATED = 3;
    private const C_PUBLISHED = 4;
    private const C_ERROR = -1;

    private Connection $connection;
    private Table $processes;
    private Table $cards;

    protected function setUp(): void
    {
        if (!extension_loaded('pdo_sqlite')) {
            $this->markTestSkipped('pdo_sqlite is needed');
        }
        $this->connection = new Connection(['driver' => Sqlite::class, 'database' => ':memory:']);
        $this->connection->execute('CREATE TABLE report_card_processes (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            report_card_id INTEGER NOT NULL, institution_class_id INTEGER NOT NULL, student_id INTEGER NOT NULL,
            institution_id INTEGER NOT NULL, status INTEGER NOT NULL, modified DATETIME NULL, created DATETIME NOT NULL)');
        $this->connection->execute('CREATE TABLE institution_students_report_cards (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            report_card_id INTEGER NOT NULL, student_id INTEGER NOT NULL, institution_id INTEGER NOT NULL,
            academic_period_id INTEGER NOT NULL DEFAULT 31, education_grade_id INTEGER NOT NULL DEFAULT 260,
            status INTEGER NOT NULL)');
        $this->processes = new Table(['table' => 'report_card_processes', 'connection' => $this->connection]);
        $this->cards = new Table(['table' => 'institution_students_report_cards', 'connection' => $this->connection]);
    }

    protected function tearDown(): void
    {
        Configure::delete('ReportCards');
    }

    /** Adds a process row and its student report card; $minutesAgo null = no 'modified'. */
    private function addStudent(int $studentId, int $processStatus, ?float $minutesAgo, int $cardStatus,
        int $reportCardId = 95, int $institutionId = 33): void
    {
        $modified = $minutesAgo === null ? null
            : (new DateTimeImmutable(self::NOW))->modify(sprintf('%+d seconds', -(int)round($minutesAgo * 60)))
                ->format('Y-m-d H:i:s');
        $this->connection->insert('report_card_processes', [
            'report_card_id' => $reportCardId, 'institution_class_id' => 28123, 'student_id' => $studentId,
            'institution_id' => $institutionId, 'status' => $processStatus, 'modified' => $modified,
            'created' => '2026-12-04 19:19:18',
        ]);
        $this->connection->insert('institution_students_report_cards', [
            'report_card_id' => $reportCardId, 'student_id' => $studentId, 'institution_id' => $institutionId,
            'status' => $cardStatus,
        ]);
    }

    private function mark(?int $institutionId = null, int $limit = 1000): int
    {
        return StaleRunningReportCards::mark($this->processes, $this->cards, new DateTimeImmutable(self::NOW),
            self::MINUTES, $institutionId, $limit);
    }

    /** @return array{0: int, 1: ?string, 2: int} process status, process modified, card status */
    private function state(int $studentId, int $reportCardId = 95): array
    {
        $process = $this->connection->execute(
            'SELECT status, modified FROM report_card_processes WHERE student_id = ? AND report_card_id = ?',
            [$studentId, $reportCardId])->fetch('assoc');
        $card = $this->connection->execute(
            'SELECT status FROM institution_students_report_cards WHERE student_id = ? AND report_card_id = ?',
            [$studentId, $reportCardId])->fetch('assoc');

        return [(int)$process['status'], $process['modified'], (int)$card['status']];
    }

    public function testStaleUsesTheFortyMinuteRule(): void
    {
        $this->assertSame(40, self::MINUTES);
    }

    public function testRunningOverTheLimitIsMarkedAsError(): void
    {
        $this->addStudent(1, self::P_RUNNING, self::MINUTES + 1, self::C_IN_PROGRESS);

        $this->assertSame(1, $this->mark());
        $this->assertSame([self::P_ERROR, self::NOW, self::C_ERROR], $this->state(1));
    }

    public function testRunningWithinTheLimitIsLeftAlone(): void
    {
        $this->addStudent(1, self::P_RUNNING, self::MINUTES - 1, self::C_IN_PROGRESS);
        $this->addStudent(2, self::P_RUNNING, self::MINUTES, self::C_IN_PROGRESS); // exactly 40 minutes: not yet

        $this->assertSame(0, $this->mark());
        $this->assertSame(self::P_RUNNING, $this->state(1)[0]);
        $this->assertSame(self::P_RUNNING, $this->state(2)[0]);
        $this->assertSame(self::C_IN_PROGRESS, $this->state(2)[2]);
    }

    public function testRowsWithUnknownAgeAreLeftAlone(): void
    {
        $this->addStudent(1, self::P_RUNNING, null, self::C_IN_PROGRESS);        // no 'modified'
        $this->addStudent(2, self::P_RUNNING, -240, self::C_IN_PROGRESS);        // 4 hours in the future (UTC stamp)

        $this->assertSame(0, $this->mark());
        $this->assertSame([self::P_RUNNING, null, self::C_IN_PROGRESS], $this->state(1));
        $this->assertSame(self::P_RUNNING, $this->state(2)[0]);
    }

    public function testOnlyRunningRowsAreConsidered(): void
    {
        $this->addStudent(1, self::P_NEW, 600, self::C_NEW);
        $this->addStudent(2, self::P_COMPLETED, 600, self::C_GENERATED);
        $this->addStudent(3, self::P_ERROR, 600, self::C_ERROR);

        $this->assertSame(0, $this->mark());
        $this->assertSame(self::P_NEW, $this->state(1)[0]);
        $this->assertSame(self::P_COMPLETED, $this->state(2)[0]);
    }

    public function testCardGeneratedOrPublishedMeanwhileIsNotTouched(): void
    {
        $this->addStudent(1, self::P_RUNNING, 120, self::C_GENERATED);
        $this->addStudent(2, self::P_RUNNING, 120, self::C_PUBLISHED);
        $this->addStudent(3, self::P_RUNNING, 120, self::C_NEW);

        $this->assertSame(3, $this->mark());
        $this->assertSame([self::P_ERROR, self::C_GENERATED], [$this->state(1)[0], $this->state(1)[2]]);
        $this->assertSame([self::P_ERROR, self::C_PUBLISHED], [$this->state(2)[0], $this->state(2)[2]]);
        $this->assertSame([self::P_ERROR, self::C_ERROR], [$this->state(3)[0], $this->state(3)[2]]);
    }

    public function testInstitutionFilterLimitsItToThatSchool(): void
    {
        $this->addStudent(1, self::P_RUNNING, 120, self::C_IN_PROGRESS, 95, 33);
        $this->addStudent(2, self::P_RUNNING, 120, self::C_IN_PROGRESS, 94, 68);

        $this->assertSame(1, $this->mark(33));
        $this->assertSame(self::P_ERROR, $this->state(1)[0]);
        $this->assertSame([self::P_RUNNING, self::C_IN_PROGRESS], [$this->state(2, 94)[0], $this->state(2, 94)[2]]);

        $this->assertSame(1, $this->mark()); // null: all schools
        $this->assertSame(self::P_ERROR, $this->state(2, 94)[0]);
    }

    public function testCardsOfOtherReportCardsOfTheSameStudentAreNotTouched(): void
    {
        $this->addStudent(1, self::P_RUNNING, 120, self::C_IN_PROGRESS, 95);
        $this->addStudent(1, self::P_RUNNING, 5, self::C_IN_PROGRESS, 94); // same student, other report card, live

        $this->assertSame(1, $this->mark());
        $this->assertSame(self::C_ERROR, $this->state(1, 95)[2]);
        $this->assertSame([self::P_RUNNING, self::C_IN_PROGRESS], [$this->state(1, 94)[0], $this->state(1, 94)[2]]);
    }

    public function testSeveralReportCardsAreMarkedInOneCall(): void
    {
        $this->addStudent(1, self::P_RUNNING, 60, self::C_IN_PROGRESS, 95);
        $this->addStudent(2, self::P_RUNNING, 60, self::C_IN_PROGRESS, 95);
        $this->addStudent(3, self::P_RUNNING, 60, self::C_IN_PROGRESS, 94);

        $this->assertSame(3, $this->mark());
        foreach ([[1, 95], [2, 95], [3, 94]] as [$student, $reportCard]) {
            $this->assertSame(self::C_ERROR, $this->state($student, $reportCard)[2]);
        }
        $this->assertSame(0, $this->mark(), 'a second call finds nothing more');
    }

    public function testLimitCapsOneCall(): void
    {
        for ($student = 1; $student <= 5; $student++) {
            $this->addStudent($student, self::P_RUNNING, 60, self::C_IN_PROGRESS);
        }

        $this->assertSame(2, $this->mark(null, 2));
        $this->assertSame(3, $this->mark(null, 1000));
    }

    // --- settleUnfinished: a worker's render ended without finishing the report card ---

    private const CLAIMED_AT = '2026-12-10 07:20:00';

    /** Adds a claimed row as a worker leaves it after its render, and the student's card. */
    private function addClaimed(int $studentId, int $processStatus, ?string $modified, int $cardStatus,
        string $created = '2026-12-04 19:19:18', int $reportCardId = 95): void
    {
        $this->connection->insert('report_card_processes', [
            'report_card_id' => $reportCardId, 'institution_class_id' => 28123, 'student_id' => $studentId,
            'institution_id' => 33, 'status' => $processStatus, 'modified' => $modified, 'created' => $created,
        ]);
        $this->connection->insert('institution_students_report_cards', [
            'report_card_id' => $reportCardId, 'student_id' => $studentId, 'institution_id' => 33,
            'status' => $cardStatus,
        ]);
    }

    private function settle(int $studentId, int $reportCardId = 95, string $claimedAt = self::CLAIMED_AT): string
    {
        $record = [
            'report_card_id' => $reportCardId, 'institution_class_id' => 28123, 'student_id' => $studentId,
            'institution_id' => 33, 'academic_period_id' => 31, 'education_grade_id' => 260,
        ];

        return StaleRunningReportCards::settleUnfinished($this->processes, $this->cards, $record, $claimedAt,
            new DateTimeImmutable(self::NOW));
    }

    private function created(int $studentId, int $reportCardId = 95): string
    {
        return (string)$this->connection->execute(
            'SELECT created FROM report_card_processes WHERE student_id = ? AND report_card_id = ?',
            [$studentId, $reportCardId])->fetchColumn(0);
    }

    public function testFailedRenderIsMarkedAsErrorAtOnce(): void
    {
        $this->addClaimed(1, self::P_RUNNING, self::CLAIMED_AT, self::C_IN_PROGRESS);

        $this->assertSame(StaleRunningReportCards::RESULT_ERROR, $this->settle(1));
        $this->assertSame([self::P_ERROR, self::NOW, self::C_ERROR], $this->state(1));
    }

    public function testFailedRenderRequestedAgainIsQueuedAgainInItsPlace(): void
    {
        // Generate clicked while it ran: 'created' = claim stamp + 1 second
        $this->addClaimed(1, self::P_RUNNING, self::CLAIMED_AT, self::C_IN_PROGRESS, '2026-12-10 07:20:01');

        $this->assertSame(StaleRunningReportCards::RESULT_QUEUED_AGAIN, $this->settle(1));
        $this->assertSame([self::P_NEW, self::NOW, self::C_IN_PROGRESS], $this->state(1));
        $this->assertSame('2026-12-10 07:20:01', $this->created(1), 'keeps its place in the queue');
    }

    public function testCreatedOtherThanTheMarkerIsNotTakenAsRunAgain(): void
    {
        $this->addClaimed(1, self::P_RUNNING, self::CLAIMED_AT, self::C_IN_PROGRESS, '2026-12-10 07:20:02');

        $this->assertSame(StaleRunningReportCards::RESULT_ERROR, $this->settle(1));
        $this->assertSame(self::P_ERROR, $this->state(1)[0]);
    }

    public function testFinishedRowsAreNotTouched(): void
    {
        $this->addClaimed(1, self::P_COMPLETED, '2026-12-10 07:21:00', self::C_GENERATED);  // generated
        $this->addClaimed(2, self::P_NEW, '2026-12-10 07:21:00', self::C_IN_PROGRESS);      // generated, run again
        $this->addClaimed(3, self::P_ERROR, '2026-12-10 07:25:00', self::C_ERROR);          // 40-minute rule

        foreach ([1, 2, 3] as $student) {
            $this->assertSame(StaleRunningReportCards::RESULT_NONE, $this->settle($student));
        }
        $this->assertSame([self::P_COMPLETED, '2026-12-10 07:21:00', self::C_GENERATED], $this->state(1));
        $this->assertSame([self::P_NEW, '2026-12-10 07:21:00', self::C_IN_PROGRESS], $this->state(2));
        $this->assertSame([self::P_ERROR, '2026-12-10 07:25:00', self::C_ERROR], $this->state(3));
    }

    public function testRowTakenByAnotherWorkerIsNotTouched(): void
    {
        // queued again and taken by another worker since: RUNNING with that worker's stamp
        $this->addClaimed(1, self::P_RUNNING, '2026-12-10 07:22:30', self::C_IN_PROGRESS);

        $this->assertSame(StaleRunningReportCards::RESULT_NONE, $this->settle(1));
        $this->assertSame([self::P_RUNNING, '2026-12-10 07:22:30', self::C_IN_PROGRESS], $this->state(1));
    }

    public function testCardGeneratedOrPublishedIsNotSetToError(): void
    {
        $this->addClaimed(1, self::P_RUNNING, self::CLAIMED_AT, self::C_PUBLISHED);

        $this->assertSame(StaleRunningReportCards::RESULT_ERROR, $this->settle(1));
        $this->assertSame([self::P_ERROR, self::C_PUBLISHED], [$this->state(1)[0], $this->state(1)[2]]);
    }

    public function testOnlyThisStudentAndReportCardAreSettled(): void
    {
        $this->addClaimed(1, self::P_RUNNING, self::CLAIMED_AT, self::C_IN_PROGRESS, '2026-12-04 19:19:18', 95);
        $this->addClaimed(1, self::P_RUNNING, self::CLAIMED_AT, self::C_IN_PROGRESS, '2026-12-04 19:19:18', 94);
        $this->addClaimed(2, self::P_RUNNING, self::CLAIMED_AT, self::C_IN_PROGRESS, '2026-12-04 19:19:18', 95);

        $this->assertSame(StaleRunningReportCards::RESULT_ERROR, $this->settle(1, 95));
        $this->assertSame([self::P_RUNNING, self::C_IN_PROGRESS], [$this->state(1, 94)[0], $this->state(1, 94)[2]]);
        $this->assertSame([self::P_RUNNING, self::C_IN_PROGRESS], [$this->state(2, 95)[0], $this->state(2, 95)[2]]);
    }

    public function testSettlingTwiceChangesNothingMore(): void
    {
        $this->addClaimed(1, self::P_RUNNING, self::CLAIMED_AT, self::C_IN_PROGRESS);

        $this->assertSame(StaleRunningReportCards::RESULT_ERROR, $this->settle(1));
        $this->assertSame(StaleRunningReportCards::RESULT_NONE, $this->settle(1));
    }

    public function testMaxWorkersDefaultsToThree(): void
    {
        Configure::delete('ReportCards');
        $this->assertSame(3, ReportCardProcessesTable::maxWorkers());
    }

    public function testMaxWorkersReadsTheSetting(): void
    {
        Configure::write('ReportCards.maxWorkersPerServer', 8);
        $this->assertSame(8, ReportCardProcessesTable::maxWorkers());
        Configure::write('ReportCards.maxWorkersPerServer', '6'); // a string, e.g. from app_local.php
        $this->assertSame(6, ReportCardProcessesTable::maxWorkers());
    }

    public function testMaxWorkersIsAtLeastOne(): void
    {
        Configure::write('ReportCards.maxWorkersPerServer', 0);
        $this->assertSame(1, ReportCardProcessesTable::maxWorkers());
        Configure::write('ReportCards.maxWorkersPerServer', -4);
        $this->assertSame(1, ReportCardProcessesTable::maxWorkers());
    }
}

<?php
declare(strict_types=1);

use Migrations\AbstractMigration;

/**
 * POCOR-9949 (WOJMMOE-82)
 *
 * Student attendance summary per grade / custom report "Student Attendance per Programme
 * and Gender".
 *
 * 1. summary_student_attendances_insert (report_queries): the join to
 *    student_attendance_marked_records matched class + date + period only. Marked records
 *    are saved per grade, so in a multi-grade class where only one grade was marked, the
 *    other grades were also flagged as marked and all their students counted present. These
 *    counts flowed into summary_area_institution_grade_attendances (dashboard, custom
 *    report). The join now also matches education_grade_id. The row is updated in place by
 *    name, so it keeps its id and its place in openemis_core_reports' `ORDER BY id` run order.
 *
 * 2. Custom report "Student Attendance per Programme and Gender" (only where it exists and
 *    its filter has academic_period_id): institution / area / academic period names come
 *    from their own tables (no NULL rows), only dates inside the academic period are
 *    included, and grades are bucketed by grade code (as in the r5 version).
 *
 * 3. Current academic period clean-up, then the four attendance summary queries are run
 *    once, in their normal run order, to rebuild the summaries:
 *    - missing academic_period_name filled in from academic_periods;
 *    - orphan rows the summary queries never remove: classes/grades no longer linked in
 *      institution_class_grades, dates outside the academic period, dashboard rows with no
 *      class row behind them, and absence rows whose student left the class, whose absence
 *      was corrected, or whose day is no longer marked for the grade;
 *    - summary_student_attendances rows flagged as marked with no marked record for their
 *      grade.
 *    A read-only check is printed afterwards (expected 0). Only the current period is rebuilt:
 *    the summary queries compute the current period only.
 *
 * Backups (created and filled once, kept when up() is re-run): z_9949_report_queries,
 * z_9949_reports, and the current period's rows of summary_class_attendances,
 * summary_student_attendances, summary_student_absences and
 * summary_area_institution_grade_attendances. down() restores all of them.
 */
class POCOR9949 extends AbstractMigration
{
    private const STUDENT_ATTENDANCES_QUERY = 'summary_student_attendances_insert';

    private const REPORT_NAME = 'Student Attendance per Programme and Gender';

    private const OLD_JOIN = 'samr ON samr.`institution_class_id` = count_date_class_students.`institution_class_id` AND samr.`date` = count_date_class_students.`date` AND samr.`period` = count_date_class_students.`period_id`';

    private const GRADE_CONDITION = ' AND samr.`education_grade_id` = count_date_class_students.`education_grade_id`';

    private const SUMMARY_QUERY_NAMES = [
        'summary_class_attendances_insert',
        'summary_student_attendances_insert',
        'summary_student_absences_insert',
        'summary_area_institution_grade_attendances_insert',
    ];

    private const CURRENT_PERIOD_SQL = '(SELECT `id` FROM `academic_periods` WHERE `current` = 1 AND `parent_id` > 0 AND `editable` = 1 AND `visible` > 0 ORDER BY `start_date` DESC LIMIT 1)';

    /**
     * Rows of summary_student_attendances flagged as marked although no marked record
     * exists for their class, grade, date, period and subject.
     */
    private const STALE_MARKED_CONDITION = 'ssa.`marked_attendance` = 1 AND NOT EXISTS (SELECT 1 FROM `student_attendance_marked_records` m WHERE m.`academic_period_id` = ssa.`academic_period_id` AND m.`institution_id` = ssa.`institution_id` AND m.`institution_class_id` = ssa.`class_id` AND m.`education_grade_id` = ssa.`education_grade_id` AND m.`date` = ssa.`attendance_date` AND m.`period` = ssa.`period_id` AND m.`subject_id` = ssa.`subject_id` AND m.`no_scheduled_class` = 0)';

    /** Summary tables rebuilt for the current academic period (backed up and restored by down()). */
    private const SUMMARY_TABLES = [
        'summary_class_attendances',
        'summary_student_attendances',
        'summary_student_absences',
        'summary_area_institution_grade_attendances',
    ];

    public function up(): void
    {
        $currentPeriodId = $this->currentPeriodId();

        $this->backup($currentPeriodId);

        $this->addGradeConditionToStudentAttendancesQuery();
        $this->updateCustomReport();

        $this->withJobSqlMode(function () use ($currentPeriodId) {
            if ($currentPeriodId === null) {
                $this->getOutput()->writeln('<comment>POCOR-9949: no current academic period, summary clean-up skipped; the daily report run rebuilds the summaries.</comment>');
            } else {
                $this->clearOrphanRows($currentPeriodId);
                $this->clearStaleMarkedRows($currentPeriodId);
            }
            $this->regenerateSummaryTables();
        });

        if ($currentPeriodId !== null) {
            $this->reportRemainingMismatches($currentPeriodId);
        }
    }

    public function down(): void
    {
        $this->execute('UPDATE `report_queries` rq INNER JOIN `z_9949_report_queries` z ON z.`id` = rq.`id` SET rq.`query_sql` = z.`query_sql`, rq.`modified_user_id` = z.`modified_user_id`, rq.`modified` = z.`modified` WHERE rq.`name` = \'' . self::STUDENT_ATTENDANCES_QUERY . '\'');
        $this->execute('UPDATE `reports` r INNER JOIN `z_9949_reports` z ON z.`id` = r.`id` SET r.`query` = z.`query`, r.`modified_user_id` = z.`modified_user_id`, r.`modified` = z.`modified`');

        // Put the summary rows of the period the migration rebuilt back as they were.
        foreach (self::SUMMARY_TABLES as $table) {
            $this->execute("DELETE t FROM `{$table}` t WHERE t.`academic_period_id` IN (SELECT DISTINCT z.`academic_period_id` FROM `z_9949_{$table}` z)");
            $this->execute("INSERT INTO `{$table}` SELECT * FROM `z_9949_{$table}`");
        }

        $backups = array_map(function ($table) {
            return "`z_9949_{$table}`";
        }, array_merge(['report_queries', 'reports'], self::SUMMARY_TABLES));
        $this->execute('DROP TABLE IF EXISTS ' . implode(', ', $backups));
    }

    private function currentPeriodId(): ?int
    {
        $row = $this->fetchRow('SELECT ' . self::CURRENT_PERIOD_SQL . ' AS `id`');

        return isset($row['id']) ? (int)$row['id'] : null;
    }

    /**
     * Backups are created and filled only once: when up() is re-run (e.g. on a test server
     * after a refresh) the original data is kept, so down() can still restore it.
     */
    private function backup(?int $currentPeriodId): void
    {
        $this->backupTable('report_queries', '1 = 1');
        $this->backupTable('reports', '`name` = ' . $this->getAdapter()->getConnection()->quote(self::REPORT_NAME));

        // Created even without a current period (left empty) so down() always finds them.
        foreach (self::SUMMARY_TABLES as $table) {
            $this->backupTable($table, $currentPeriodId === null ? '1 = 0' : "`academic_period_id` = {$currentPeriodId}");
        }
    }

    private function backupTable(string $table, string $where): void
    {
        $this->execute("CREATE TABLE IF NOT EXISTS `z_9949_{$table}` LIKE `{$table}`");
        $this->execute("INSERT INTO `z_9949_{$table}` SELECT * FROM `{$table}` WHERE {$where} AND NOT EXISTS (SELECT 1 FROM `z_9949_{$table}` z)");
    }

    /**
     * Appends the grade condition to the marked-records join. Done with REPLACE rather than
     * a full query rewrite so that any other difference in the stored query on an
     * environment is kept. Applied only when the old join appears exactly once and the
     * grade condition is not there yet.
     */
    private function addGradeConditionToStudentAttendancesQuery(): void
    {
        $newJoin = self::OLD_JOIN . self::GRADE_CONDITION;

        $updated = $this->execute(
            'UPDATE `report_queries` SET `query_sql` = REPLACE(`query_sql`, ?, ?), `modified_user_id` = 1, `modified` = NOW() '
            . 'WHERE `name` = ? AND ROUND((LENGTH(`query_sql`) - LENGTH(REPLACE(`query_sql`, ?, \'\'))) / LENGTH(?)) = 1 AND LOCATE(?, `query_sql`) = 0',
            [self::OLD_JOIN, $newJoin, self::STUDENT_ATTENDANCES_QUERY, self::OLD_JOIN, self::OLD_JOIN, $newJoin]
        );

        if ($updated === 0) {
            $this->getOutput()->writeln('<comment>POCOR-9949: ' . self::STUDENT_ATTENDANCES_QUERY . ' not changed (already has the grade condition, or its marked-records join differs) -- check it manually.</comment>');
        }
    }

    /**
     * The report SQL uses :academic_period_id, which CustomReportBehavior::_sql() replaces only
     * when the report's `filter` defines academic_period_id (that is what shows the Academic
     * Period field). Without it the placeholder stays in the SQL and the report fails, so the
     * query is only replaced when the filter has it.
     */
    private function updateCustomReport(): void
    {
        $report = $this->fetchRow('SELECT COUNT(*) AS `total`, SUM(`filter` LIKE \'%"academic_period_id"%\') AS `with_period` FROM `reports` WHERE `name` = ' . $this->getAdapter()->getConnection()->quote(self::REPORT_NAME));
        if ((int)$report['total'] === 0) {
            return;
        }

        $this->execute(
            'UPDATE `reports` SET `query` = JSON_OBJECT(\'Data\', JSON_OBJECT(\'sql\', ?, \'parameters\', JSON_ARRAY(\'academic_period_id\'))), `modified_user_id` = 1, `modified` = NOW() '
            . 'WHERE `name` = ? AND `filter` LIKE \'%"academic_period_id"%\'',
            [$this->customReportSql(), self::REPORT_NAME]
        );

        if ((int)$report['with_period'] < (int)$report['total']) {
            $this->getOutput()->writeln('<comment>POCOR-9949: report "' . self::REPORT_NAME . '" has no academic_period_id in its filter, its query was not changed -- check it manually.</comment>');
        }
    }

    /**
     * Current-period summary rows that the summary queries never update or remove, so they
     * stay on the dashboard: rows of classes or grades no longer linked
     * (institution_class_grades, e.g. a deleted class or a relinked grade), rows dated
     * outside the academic period, and absence rows query 85 can no longer build. Area/dashboard
     * rows left without any class row behind them are removed too. Missing academic period
     * names are filled in. Everything still valid is rebuilt by regenerateSummaryTables().
     */
    private function clearOrphanRows(int $periodId): void
    {
        $unlinked = function (string $classColumn, string $gradeColumn): string {
            return "NOT EXISTS (SELECT 1 FROM `institution_class_grades` icg INNER JOIN `institution_classes` ic ON ic.`id` = icg.`institution_class_id` "
                . "WHERE icg.`institution_class_id` = t.`{$classColumn}` AND icg.`education_grade_id` = t.`{$gradeColumn}` AND ic.`academic_period_id` = t.`academic_period_id`)";
        };

        // A missing academic period name is filled in, not deleted: the row is otherwise valid, and
        // where summary_class_attendances_insert only builds today's rows (CURDATE), a deleted past
        // day would never be rebuilt (nor its summary_student_attendances rows, which depend on it).
        foreach (['summary_class_attendances', 'summary_student_attendances', 'summary_area_institution_grade_attendances'] as $table) {
            $filled = $this->execute("UPDATE `{$table}` t INNER JOIN `academic_periods` ap ON ap.`id` = t.`academic_period_id` SET t.`academic_period_name` = ap.`name` WHERE t.`academic_period_id` = {$periodId} AND t.`academic_period_name` IS NULL");
            $this->getOutput()->writeln("POCOR-9949: {$table}: academic_period_name filled on {$filled} row(s)");
        }

        $deletes = [
            'summary_class_attendances' => "t.`date` NOT BETWEEN ap.`start_date` AND ap.`end_date` OR " . $unlinked('institution_class_id', 'education_grade_id'),
            'summary_student_attendances' => "t.`attendance_date` NOT BETWEEN ap.`start_date` AND ap.`end_date` OR " . $unlinked('class_id', 'education_grade_id'),
            // Query 85 only builds a row from a class student, an absence detail and a marked record
            // of the absence's grade, and it never deletes. Rows of students who left the class, of
            // absences later corrected, or of days no longer marked for the grade would otherwise
            // keep valid_marked_slots > 0 and stay counted as absent by query 86.
            'summary_student_absences' => "t.`date` NOT BETWEEN ap.`start_date` AND ap.`end_date` OR " . $unlinked('institution_class_id', 'education_grade_id')
                . " OR NOT EXISTS (SELECT 1 FROM `institution_class_students` s WHERE s.`institution_class_id` = t.`institution_class_id` AND s.`student_id` = t.`student_id`)"
                . " OR NOT EXISTS (SELECT 1 FROM `institution_student_absence_details` d WHERE d.`student_id` = t.`student_id` AND d.`institution_class_id` = t.`institution_class_id` AND d.`date` = t.`date`)"
                . " OR NOT EXISTS (SELECT 1 FROM `student_attendance_marked_records` m WHERE m.`institution_id` = t.`institution_id` AND m.`academic_period_id` = t.`academic_period_id` "
                . "AND m.`institution_class_id` = t.`institution_class_id` AND m.`education_grade_id` = t.`education_grade_id` AND m.`date` = t.`date` AND m.`no_scheduled_class` = 0)",
            'summary_area_institution_grade_attendances' => "t.`attendance_date` NOT BETWEEN ap.`start_date` AND ap.`end_date` "
                . "OR NOT EXISTS (SELECT 1 FROM `summary_student_attendances` ssa WHERE ssa.`academic_period_id` = t.`academic_period_id` AND ssa.`institution_id` = t.`institution_id` "
                . "AND ssa.`education_grade_id` = t.`education_grade_id` AND ssa.`attendance_date` = t.`attendance_date`)",
        ];

        foreach ($deletes as $table => $condition) {
            $deleted = $this->execute("DELETE t FROM `{$table}` t INNER JOIN `academic_periods` ap ON ap.`id` = t.`academic_period_id` WHERE t.`academic_period_id` = {$periodId} AND ({$condition})");
            $this->getOutput()->writeln("POCOR-9949: {$table}: {$deleted} orphan row(s) removed");
        }
    }

    /**
     * Rows the summary query will rebuild (their summary_class_attendances source row still
     * exists) are deleted: subject_id is part of the unique key, so a wrongly marked subject
     * row would not be overwritten by the rebuilt unmarked row (subject_id 0). Rows it cannot
     * rebuild are kept and reset to unmarked.
     */
    private function clearStaleMarkedRows(int $periodId): void
    {
        $deleted = $this->execute("DELETE ssa FROM `summary_student_attendances` ssa WHERE ssa.`academic_period_id` = {$periodId} AND " . self::STALE_MARKED_CONDITION
            . ' AND EXISTS (SELECT 1 FROM `summary_class_attendances` sca WHERE sca.`academic_period_id` = ssa.`academic_period_id` AND sca.`institution_class_id` = ssa.`class_id` AND sca.`education_grade_id` = ssa.`education_grade_id` AND sca.`date` = ssa.`attendance_date` AND sca.`period_id` = ssa.`period_id`)');

        $reset = $this->execute('UPDATE `summary_student_attendances` ssa SET ssa.`marked_attendance` = 0, ssa.`unmarked_attendance` = 1, '
            . 'ssa.`present_female_count` = 0, ssa.`present_male_count` = 0, ssa.`present_total_count` = 0, '
            . 'ssa.`absent_female_count` = 0, ssa.`absent_male_count` = 0, ssa.`absent_total_count` = 0, '
            . 'ssa.`late_female_count` = 0, ssa.`late_male_count` = 0, ssa.`late_total_count` = 0 '
            . "WHERE ssa.`academic_period_id` = {$periodId} AND " . self::STALE_MARKED_CONDITION);

        $this->getOutput()->writeln("POCOR-9949: summary_student_attendances: {$deleted} stale marked row(s) removed for rebuild, {$reset} reset to unmarked");
    }

    /**
     * Runs the active attendance summary queries once, in the same order the scheduler does,
     * so the current academic period is rebuilt now rather than on the next daily run.
     * Best-effort: the daily run executes the same queries, so a failure here is reported
     * but does not fail the migration.
     */
    private function regenerateSummaryTables(): void
    {
        $quotedNames = "'" . implode("', '", self::SUMMARY_QUERY_NAMES) . "'";
        $rows = $this->fetchAll("SELECT `name`, `query_sql` FROM `report_queries` WHERE `status` = 1 AND `name` IN ({$quotedNames}) ORDER BY `id` ASC");

        foreach ($rows as $row) {
            try {
                $this->execute($row['query_sql']);
            } catch (\Throwable $e) {
                $this->getOutput()->writeln("<comment>POCOR-9949: regenerating via {$row['name']} failed, the daily report run will retry it: {$e->getMessage()}</comment>");
            }
        }
    }

    /**
     * Read-only check after the rebuild, printed in the migration output: dashboard rows still
     * counted as marked, and absence rows still counted, with no marked record for their grade
     * and date. Both are expected to be 0.
     */
    private function reportRemainingMismatches(int $periodId): void
    {
        $dashboard = $this->fetchRow("SELECT COUNT(*) AS `total` FROM `summary_area_institution_grade_attendances` s WHERE s.`academic_period_id` = {$periodId} AND s.`marked_classes` > 0 "
            . 'AND NOT EXISTS (SELECT 1 FROM `student_attendance_marked_records` m WHERE m.`institution_id` = s.`institution_id` AND m.`academic_period_id` = s.`academic_period_id` '
            . 'AND m.`education_grade_id` = s.`education_grade_id` AND m.`date` = s.`attendance_date` AND m.`no_scheduled_class` = 0)');
        $absences = $this->fetchRow("SELECT COUNT(*) AS `total` FROM `summary_student_absences` t WHERE t.`academic_period_id` = {$periodId} AND t.`valid_marked_slots` > 0 "
            . 'AND NOT EXISTS (SELECT 1 FROM `student_attendance_marked_records` m WHERE m.`institution_id` = t.`institution_id` AND m.`academic_period_id` = t.`academic_period_id` '
            . 'AND m.`institution_class_id` = t.`institution_class_id` AND m.`education_grade_id` = t.`education_grade_id` AND m.`date` = t.`date` AND m.`no_scheduled_class` = 0)');

        $this->getOutput()->writeln("POCOR-9949: check (expect 0): {$dashboard['total']} dashboard row(s) and {$absences['total']} absence row(s) counted without a marked record for their grade");
    }

    /**
     * The summary queries are written for the nightly procedure's sql_mode; an
     * ONLY_FULL_GROUP_BY session would reject them. Uses the procedure's sql_mode when
     * available, and restores the session's own afterwards.
     */
    private function withJobSqlMode(callable $callback): void
    {
        $original = $this->fetchRow('SELECT @@SESSION.sql_mode AS `mode`')['mode'];
        $job = $this->fetchRow("SELECT `SQL_MODE` AS `mode` FROM `information_schema`.`ROUTINES` WHERE `ROUTINE_SCHEMA` = DATABASE() AND `ROUTINE_NAME` = 'openemis_core_reports' LIMIT 1");
        $mode = $job['mode'] ?? str_replace('ONLY_FULL_GROUP_BY', '', (string)$original);

        $this->execute('SET SESSION sql_mode = ?', [$mode]);
        try {
            $callback();
        } finally {
            $this->execute('SET SESSION sql_mode = ?', [$original]);
        }
    }

    private function customReportSql(): string
    {
        return <<<'SQL'
SELECT academic_periods.name AS 'Academic Period', areas.code AS 'Area Code', areas.name AS 'Area Name', institutions.code AS 'Institution Code', institutions.name AS 'Institution Name', s.attendance_date AS 'Attendance Date', SUM(CASE WHEN TRIM(education_grades.code) IN ('INF AGE 3','INF AGE 4','INF AGE 5') THEN COALESCE(s.present_male_count, 0) ELSE 0 END) AS 'Present Infant Male Count', SUM(CASE WHEN TRIM(education_grades.code) IN ('INF AGE 3','INF AGE 4','INF AGE 5') THEN COALESCE(s.present_female_count, 0) ELSE 0 END) AS 'Present Infant Female Count', SUM(CASE WHEN TRIM(education_grades.code) IN ('GR 1','GR 2','GR 3','GR 4','GR 5','GR 6') THEN COALESCE(s.present_male_count, 0) ELSE 0 END) AS 'Present Primary Male Count', SUM(CASE WHEN TRIM(education_grades.code) IN ('GR 1','GR 2','GR 3','GR 4','GR 5','GR 6') THEN COALESCE(s.present_female_count, 0) ELSE 0 END) AS 'Present Primary Female Count', SUM(CASE WHEN TRIM(education_grades.code) IN ('GR 7','GR 8','GR 9','GR 10','GR 11') THEN COALESCE(s.present_male_count, 0) ELSE 0 END) AS 'Present Secondary Male Count', SUM(CASE WHEN TRIM(education_grades.code) IN ('GR 7','GR 8','GR 9','GR 10','GR 11') THEN COALESCE(s.present_female_count, 0) ELSE 0 END) AS 'Present Secondary Female Count', SUM(CASE WHEN TRIM(education_grades.code) IN ('GR 12','GR 13') THEN COALESCE(s.present_male_count, 0) ELSE 0 END) AS 'Present Post Secondary Male Count', SUM(CASE WHEN TRIM(education_grades.code) IN ('GR 12','GR 13') THEN COALESCE(s.present_female_count, 0) ELSE 0 END) AS 'Present Post Secondary Female Count' FROM summary_area_institution_grade_attendances s INNER JOIN academic_periods ON academic_periods.id = s.academic_period_id INNER JOIN institutions ON institutions.id = s.institution_id INNER JOIN areas ON areas.id = institutions.area_id INNER JOIN education_grades ON education_grades.id = s.education_grade_id WHERE s.academic_period_id = :academic_period_id AND s.attendance_date BETWEEN academic_periods.start_date AND academic_periods.end_date GROUP BY academic_periods.id, academic_periods.name, areas.id, areas.code, areas.name, institutions.id, institutions.code, institutions.name, s.attendance_date ORDER BY s.attendance_date, areas.code, institutions.code
SQL;
    }
}

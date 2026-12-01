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
 * 2. Custom report "Student Attendance per Programme and Gender" (only where it exists):
 *    institution / area / academic period names come from their own tables (no NULL rows),
 *    only dates inside the academic period are included, and grades are bucketed by grade
 *    code (as in the r5 version).
 *
 * 3. Current academic period: summary_student_attendances rows flagged as marked with no
 *    marked record for their grade are cleared, then the four attendance summary queries
 *    are run once, in their normal run order, to rebuild the summaries.
 *
 * Backups: z_9949_report_queries, z_9949_reports, and the current period's rows
 * of summary_student_attendances / summary_area_institution_grade_attendances.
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

    public function up(): void
    {
        $this->backup();

        $this->addGradeConditionToStudentAttendancesQuery();
        $this->updateCustomReport();

        $this->withJobSqlMode(function () {
            $this->clearStaleMarkedRows();
            $this->regenerateSummaryTables();
        });
    }

    public function down(): void
    {
        $this->execute('UPDATE `report_queries` rq INNER JOIN `z_9949_report_queries` z ON z.`id` = rq.`id` SET rq.`query_sql` = z.`query_sql`, rq.`modified_user_id` = z.`modified_user_id`, rq.`modified` = z.`modified` WHERE rq.`name` = \'' . self::STUDENT_ATTENDANCES_QUERY . '\'');
        $this->execute('UPDATE `reports` r INNER JOIN `z_9949_reports` z ON z.`id` = r.`id` SET r.`query` = z.`query`, r.`modified_user_id` = z.`modified_user_id`, r.`modified` = z.`modified`');

        // Put the summary rows of the period the migration rebuilt back as they were.
        foreach (['summary_student_attendances', 'summary_area_institution_grade_attendances'] as $table) {
            $this->execute("DELETE t FROM `{$table}` t WHERE t.`academic_period_id` IN (SELECT DISTINCT z.`academic_period_id` FROM `z_9949_{$table}` z)");
            $this->execute("INSERT INTO `{$table}` SELECT * FROM `z_9949_{$table}`");
        }

        $this->execute('DROP TABLE IF EXISTS `z_9949_report_queries`, `z_9949_reports`, `z_9949_summary_student_attendances`, `z_9949_summary_area_institution_grade_attendances`');
    }

    private function backup(): void
    {
        $this->execute('DROP TABLE IF EXISTS `z_9949_report_queries`');
        $this->execute('CREATE TABLE `z_9949_report_queries` LIKE `report_queries`');
        $this->execute('INSERT INTO `z_9949_report_queries` SELECT * FROM `report_queries`');

        $this->execute('DROP TABLE IF EXISTS `z_9949_reports`');
        $this->execute('CREATE TABLE `z_9949_reports` LIKE `reports`');
        $this->execute('INSERT INTO `z_9949_reports` SELECT * FROM `reports` WHERE `name` = ?', [self::REPORT_NAME]);

        foreach (['summary_student_attendances', 'summary_area_institution_grade_attendances'] as $table) {
            $this->execute("DROP TABLE IF EXISTS `z_9949_{$table}`");
            $this->execute("CREATE TABLE `z_9949_{$table}` LIKE `{$table}`");
            $this->execute("INSERT INTO `z_9949_{$table}` SELECT * FROM `{$table}` WHERE `academic_period_id` = " . self::CURRENT_PERIOD_SQL);
        }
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

    private function updateCustomReport(): void
    {
        $this->execute(
            'UPDATE `reports` SET `query` = JSON_OBJECT(\'Data\', JSON_OBJECT(\'sql\', ?, \'parameters\', JSON_ARRAY(\'academic_period_id\'))), `modified_user_id` = 1, `modified` = NOW() WHERE `name` = ?',
            [$this->customReportSql(), self::REPORT_NAME]
        );
    }

    /**
     * Rows the summary query will rebuild (their summary_class_attendances source row still
     * exists) are deleted: subject_id is part of the unique key, so a wrongly marked subject
     * row would not be overwritten by the rebuilt unmarked row (subject_id 0). Rows it cannot
     * rebuild are kept and reset to unmarked.
     */
    private function clearStaleMarkedRows(): void
    {
        $this->execute('DELETE ssa FROM `summary_student_attendances` ssa WHERE ssa.`academic_period_id` = ' . self::CURRENT_PERIOD_SQL . ' AND ' . self::STALE_MARKED_CONDITION
            . ' AND EXISTS (SELECT 1 FROM `summary_class_attendances` sca WHERE sca.`academic_period_id` = ssa.`academic_period_id` AND sca.`institution_class_id` = ssa.`class_id` AND sca.`education_grade_id` = ssa.`education_grade_id` AND sca.`date` = ssa.`attendance_date` AND sca.`period_id` = ssa.`period_id`)');

        $this->execute('UPDATE `summary_student_attendances` ssa SET ssa.`marked_attendance` = 0, ssa.`unmarked_attendance` = 1, '
            . 'ssa.`present_female_count` = 0, ssa.`present_male_count` = 0, ssa.`present_total_count` = 0, '
            . 'ssa.`absent_female_count` = 0, ssa.`absent_male_count` = 0, ssa.`absent_total_count` = 0, '
            . 'ssa.`late_female_count` = 0, ssa.`late_male_count` = 0, ssa.`late_total_count` = 0 '
            . 'WHERE ssa.`academic_period_id` = ' . self::CURRENT_PERIOD_SQL . ' AND ' . self::STALE_MARKED_CONDITION);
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

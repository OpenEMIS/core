<?php
use Migrations\AbstractMigration;

/**
 * POCOR-9975: Institutions > Academic > Subjects showed far fewer students for past
 * academic years than were actually taught.
 *
 * The Subjects page counted only subject rows with status CURRENT (Enrolled). Once a
 * year closes, students are Promoted / Graduated / Repeated, so past-year subjects
 * dropped to almost nothing. The stored counters institution_subjects.total_male_students
 * / total_female_students (Excel export, report cards) used yet another rule
 * ("anything but Transferred / Withdrawn"), and were not refreshed on status changes.
 *
 * Counting rule - same as Classes (POCOR-9908); mirrors
 * InstitutionSubjectStudentsTable::getEnrolledCountBySubject() - keep in sync:
 *  - Current academic period: subject row CURRENT + account Active or Locked
 *    (status IN (1, 2), POCOR-9973) + matching CURRENT enrolment in institution_students.
 *  - Past academic periods: subject row CURRENT, PROMOTED, GRADUATED or REPEATED;
 *    account status ignored, so later deactivation never reduces history.
 *
 * This migration:
 *  1. Recalculates the counters for ALL subjects with that rule, backing up only the
 *     rows that change to zz_9975_institution_subjects (restored by down()).
 *  2. security_users trigger: a status/gender change refreshes the counters of that
 *     student's subjects in the CURRENT period only (past periods are never touched).
 *     A separate trigger from POCOR-9908's class trigger (MySQL 5.7.2+ allows several).
 */
class POCOR9975 extends AbstractMigration
{
    /**
     * Correlated count for one subject (alias `sub`) and one gender, per the POCOR-9975 rule.
     */
    private function countSql(int $genderId): string
    {
        return "(
            SELECT COUNT(DISTINCT ss.student_id)
            FROM institution_subject_students ss
            INNER JOIN student_statuses sst ON sst.id = ss.student_status_id
            INNER JOIN security_users u ON u.id = ss.student_id AND u.gender_id = {$genderId}
            INNER JOIN academic_periods sap ON sap.id = sub.academic_period_id
            WHERE ss.institution_subject_id = sub.id
            AND (
                (
                    sap.current = 1
                    AND sst.code = 'CURRENT'
                    AND u.status IN (1, 2)
                    AND EXISTS (
                        SELECT 1 FROM institution_students s
                        INNER JOIN student_statuses es ON es.id = s.student_status_id AND es.code = 'CURRENT'
                        WHERE s.student_id = ss.student_id
                        AND s.institution_id = ss.institution_id
                        AND s.academic_period_id = ss.academic_period_id
                        AND s.education_grade_id = ss.education_grade_id
                    )
                )
                OR (
                    NOT (sap.current <=> 1)
                    AND sst.code IN ('CURRENT', 'PROMOTED', 'GRADUATED', 'REPEATED')
                )
            )
        )";
    }

    public function up()
    {
        $male = $this->countSql(1);
        $female = $this->countSql(2);

        // 1. Stage recalculated counts for all subjects.
        // Explicit CREATE + INSERT ... SELECT rather than CREATE TABLE ... SELECT, which
        // is rejected on servers with enforce_gtid_consistency=ON (e.g. RDS with GTID).
        $this->execute('DROP TABLE IF EXISTS `zz_9975_subject_counts_new`');
        $this->execute('CREATE TABLE `zz_9975_subject_counts_new` (
            `id` INT NOT NULL PRIMARY KEY,
            `total_male_students` INT NOT NULL,
            `total_female_students` INT NOT NULL
        )');
        $this->execute("
            INSERT INTO `zz_9975_subject_counts_new` (id, total_male_students, total_female_students)
            SELECT sub.id, {$male}, {$female}
            FROM institution_subjects sub
        ");

        // Back up only the rows that will change, so down() can restore them.
        $this->execute('CREATE TABLE IF NOT EXISTS `zz_9975_institution_subjects` (
            `id` INT NOT NULL PRIMARY KEY,
            `total_male_students` INT NULL,
            `total_female_students` INT NULL
        )');
        $this->execute('
            INSERT IGNORE INTO `zz_9975_institution_subjects` (id, total_male_students, total_female_students)
            SELECT sub.id, sub.total_male_students, sub.total_female_students
            FROM institution_subjects sub
            INNER JOIN zz_9975_subject_counts_new n ON n.id = sub.id
            WHERE NOT (sub.total_male_students <=> n.total_male_students)
               OR NOT (sub.total_female_students <=> n.total_female_students)
        ');

        $this->execute('
            UPDATE institution_subjects sub
            INNER JOIN zz_9975_subject_counts_new n ON n.id = sub.id
            SET sub.total_male_students = n.total_male_students,
                sub.total_female_students = n.total_female_students
            WHERE NOT (sub.total_male_students <=> n.total_male_students)
               OR NOT (sub.total_female_students <=> n.total_female_students)
        ');
        $this->execute('DROP TABLE IF EXISTS `zz_9975_subject_counts_new`');

        // 2. Account status / gender change -> refresh that student's CURRENT-period subjects only.
        $this->execute('DROP TRIGGER IF EXISTS trigger_security_users_subject_counts_update');
        $this->execute("
            CREATE TRIGGER trigger_security_users_subject_counts_update
            AFTER UPDATE ON security_users
            FOR EACH ROW
            BEGIN
                IF NOT (OLD.status <=> NEW.status) OR NOT (OLD.gender_id <=> NEW.gender_id) THEN
                    UPDATE institution_subjects sub
                    SET sub.total_male_students = {$male},
                        sub.total_female_students = {$female}
                    WHERE sub.id IN (
                        SELECT x.institution_subject_id
                        FROM institution_subject_students x
                        INNER JOIN academic_periods xap ON xap.id = x.academic_period_id AND xap.current = 1
                        WHERE x.student_id = NEW.id
                    );
                END IF;
            END
        ");
    }

    public function down()
    {
        $this->execute('DROP TRIGGER IF EXISTS trigger_security_users_subject_counts_update');

        $this->execute('
            UPDATE institution_subjects sub
            INNER JOIN `zz_9975_institution_subjects` bak ON bak.id = sub.id
            SET sub.total_male_students = bak.total_male_students,
                sub.total_female_students = bak.total_female_students
        ');
        $this->execute('DROP TABLE IF EXISTS `zz_9975_institution_subjects`');
    }
}

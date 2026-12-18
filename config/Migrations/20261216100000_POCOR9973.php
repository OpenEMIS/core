<?php
use Migrations\AbstractMigration;

/**
 * POCOR-9973: Locked students (security_users.status = 2, set automatically after too
 * many failed logins) disappeared from Institutions > Students, the dashboard and the
 * class totals, because those only counted Active (status = 1) accounts. A lock only
 * stops the person from logging in; the student is still enrolled. Only Inactive
 * (status = 0, e.g. a merged duplicate) accounts stay hidden.
 *
 * The POCOR-9908 class-count rule is updated to match
 * InstitutionClassStudentsTable::getEnrolledCountByClass() - keep the two in sync:
 *  - Current academic period: class row CURRENT + account Active or Locked
 *    (status IN (1, 2)) + matching CURRENT enrolment in institution_students.
 *  - Past academic periods: unchanged (account status ignored).
 *
 * This migration:
 *  1. Recalculates institution_classes.total_male_students / total_female_students for
 *     ALL classes, backing up only the rows that change to zz_9973_institution_classes
 *     (restored by down()).
 *  2. Recreates trigger_security_users_class_counts_update with the new rule.
 */
class POCOR9973 extends AbstractMigration
{
    /**
     * Correlated count for one class (alias `c`) and one gender.
     *
     * @param int $genderId 1 male, 2 female
     * @param string $activeStatuses account statuses counted in the current period
     */
    private function countSql(int $genderId, string $activeStatuses): string
    {
        return "(
            SELECT COUNT(DISTINCT cs.student_id)
            FROM institution_class_students cs
            INNER JOIN student_statuses css ON css.id = cs.student_status_id
            INNER JOIN security_users u ON u.id = cs.student_id AND u.gender_id = {$genderId}
            INNER JOIN academic_periods cap ON cap.id = c.academic_period_id
            WHERE cs.institution_class_id = c.id
            AND (
                (
                    cap.current = 1
                    AND css.code = 'CURRENT'
                    AND u.status IN ({$activeStatuses})
                    AND EXISTS (
                        SELECT 1 FROM institution_students s
                        INNER JOIN student_statuses ss ON ss.id = s.student_status_id AND ss.code = 'CURRENT'
                        WHERE s.student_id = cs.student_id
                        AND s.institution_id = cs.institution_id
                        AND s.academic_period_id = cs.academic_period_id
                        AND s.education_grade_id = cs.education_grade_id
                    )
                )
                OR (
                    NOT (cap.current <=> 1)
                    AND css.code IN ('CURRENT', 'PROMOTED', 'GRADUATED', 'REPEATED')
                )
            )
        )";
    }

    private function createTrigger(string $activeStatuses): void
    {
        $male = $this->countSql(1, $activeStatuses);
        $female = $this->countSql(2, $activeStatuses);

        $this->execute('DROP TRIGGER IF EXISTS trigger_security_users_class_counts_update');
        $this->execute("
            CREATE TRIGGER trigger_security_users_class_counts_update
            AFTER UPDATE ON security_users
            FOR EACH ROW
            BEGIN
                IF NOT (OLD.status <=> NEW.status) OR NOT (OLD.gender_id <=> NEW.gender_id) THEN
                    UPDATE institution_classes c
                    SET c.total_male_students = {$male},
                        c.total_female_students = {$female}
                    WHERE c.id IN (
                        SELECT x.institution_class_id
                        FROM institution_class_students x
                        INNER JOIN academic_periods xap ON xap.id = x.academic_period_id AND xap.current = 1
                        WHERE x.student_id = NEW.id
                    );
                END IF;
            END
        ");
    }

    public function up()
    {
        $male = $this->countSql(1, '1, 2');
        $female = $this->countSql(2, '1, 2');

        // 1. Stage recalculated counts for all classes.
        // Explicit CREATE + INSERT ... SELECT rather than CREATE TABLE ... SELECT, which
        // is rejected on servers with enforce_gtid_consistency=ON (e.g. RDS with GTID).
        $this->execute('DROP TABLE IF EXISTS `zz_9973_class_counts_new`');
        $this->execute('CREATE TABLE `zz_9973_class_counts_new` (
            `id` INT NOT NULL PRIMARY KEY,
            `total_male_students` INT NOT NULL,
            `total_female_students` INT NOT NULL
        )');
        $this->execute("
            INSERT INTO `zz_9973_class_counts_new` (id, total_male_students, total_female_students)
            SELECT c.id, {$male}, {$female}
            FROM institution_classes c
        ");

        // Back up only the rows that will change, so down() can restore them.
        $this->execute('CREATE TABLE IF NOT EXISTS `zz_9973_institution_classes` (
            `id` INT NOT NULL PRIMARY KEY,
            `total_male_students` INT NULL,
            `total_female_students` INT NULL
        )');
        $this->execute('
            INSERT IGNORE INTO `zz_9973_institution_classes` (id, total_male_students, total_female_students)
            SELECT c.id, c.total_male_students, c.total_female_students
            FROM institution_classes c
            INNER JOIN zz_9973_class_counts_new n ON n.id = c.id
            WHERE NOT (c.total_male_students <=> n.total_male_students)
               OR NOT (c.total_female_students <=> n.total_female_students)
        ');

        $this->execute('
            UPDATE institution_classes c
            INNER JOIN zz_9973_class_counts_new n ON n.id = c.id
            SET c.total_male_students = n.total_male_students,
                c.total_female_students = n.total_female_students
            WHERE NOT (c.total_male_students <=> n.total_male_students)
               OR NOT (c.total_female_students <=> n.total_female_students)
        ');
        $this->execute('DROP TABLE IF EXISTS `zz_9973_class_counts_new`');

        // 2. Trigger with the new rule (Active + Locked).
        $this->createTrigger('1, 2');
    }

    public function down()
    {
        // Back to the POCOR-9908 rule (Active only).
        $this->createTrigger('1');

        $this->execute('
            UPDATE institution_classes c
            INNER JOIN `zz_9973_institution_classes` bak ON bak.id = c.id
            SET c.total_male_students = bak.total_male_students,
                c.total_female_students = bak.total_female_students
        ');
        $this->execute('DROP TABLE IF EXISTS `zz_9973_institution_classes`');
    }
}

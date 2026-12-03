<?php
use Migrations\AbstractMigration;

/**
 * POCOR-9954: only a Year (the top academic period level) may be Current. Before this ticket a
 * lower level (Term, Semester, ...) could be set Current, which also flagged its Year (POCOR-8645)
 * - or, via a bug in AcademicPeriodsTable::beforeSave, left the Term as the only current period.
 * The form now hides "Current" for lower levels and beforeSave blocks it, so any lower-level
 * period that is still Current could never be switched off again.
 *
 * This clears Current on lower-level periods. If no Year is current at that point, the Year
 * containing the most recent current Term becomes current, so the system keeps a current Year.
 * No-op on clients without lower levels. Changed rows are backed up in zz_9954_academic_periods.
 */
class POCOR9954 extends AbstractMigration
{
    public function up()
    {
        $topLevel = $this->fetchRow('SELECT id FROM academic_period_levels ORDER BY `level` ASC LIMIT 1');
        if (empty($topLevel)) {
            return;
        }
        $topLevelId = (int)$topLevel['id'];

        $currentLowerPeriods = $this->fetchAll(
            "SELECT id, parent_id FROM academic_periods
             WHERE `current` = 1 AND parent_id > 0 AND academic_period_level_id <> $topLevelId
             ORDER BY start_date DESC"
        );
        if (empty($currentLowerPeriods)) {
            return;
        }

        // Year to make current: only when no Year is current; the Year of the latest current Term
        $yearIdToSet = null;
        $currentYear = $this->fetchRow(
            "SELECT id FROM academic_periods
             WHERE `current` = 1 AND parent_id > 0 AND academic_period_level_id = $topLevelId LIMIT 1"
        );
        if (empty($currentYear)) {
            $yearIdToSet = $this->findYearId((int)$currentLowerPeriods[0]['id'], $topLevelId);
        }

        $changedIds = array_map(function ($row) {
            return (int)$row['id'];
        }, $currentLowerPeriods);
        if ($yearIdToSet) {
            $changedIds[] = $yearIdToSet;
        }
        $idList = implode(',', array_unique($changedIds));

        $this->execute('CREATE TABLE IF NOT EXISTS zz_9954_academic_periods LIKE academic_periods');
        $this->execute("INSERT INTO zz_9954_academic_periods SELECT * FROM academic_periods WHERE id IN ($idList)");

        $lowerIds = implode(',', array_map(function ($row) {
            return (int)$row['id'];
        }, $currentLowerPeriods));
        $this->execute("UPDATE academic_periods SET `current` = 0 WHERE id IN ($lowerIds)");

        if ($yearIdToSet) {
            // same as AcademicPeriodsTable::beforeSave for a current period
            $this->execute("UPDATE academic_periods SET `current` = 1, editable = 1, visible = 1 WHERE id = $yearIdToSet");
        }
    }

    public function down()
    {
        if (!$this->hasTable('zz_9954_academic_periods')) {
            return; // up() changed nothing on this client
        }
        $this->execute(
            'UPDATE academic_periods ap
             INNER JOIN zz_9954_academic_periods bak ON bak.id = ap.id
             SET ap.`current` = bak.`current`, ap.editable = bak.editable, ap.visible = bak.visible'
        );
        $this->execute('DROP TABLE IF EXISTS zz_9954_academic_periods');
    }

    /**
     * Walks parent_id up from a period to its top-level (Year) ancestor; null if not found.
     */
    private function findYearId($periodId, $topLevelId)
    {
        $visited = [];
        $id = $periodId;
        while ($id > 0 && !in_array($id, $visited)) {
            $visited[] = $id;
            $row = $this->fetchRow("SELECT id, parent_id, academic_period_level_id FROM academic_periods WHERE id = $id");
            if (empty($row)) {
                return null;
            }
            if ((int)$row['academic_period_level_id'] === $topLevelId) {
                return (int)$row['id'];
            }
            $id = (int)$row['parent_id'];
        }
        return null;
    }
}

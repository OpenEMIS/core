<?php
declare(strict_types=1);

use Migrations\AbstractMigration;

/**
 * POCOR-9952: rename the "Absence" security function (Administration > Security > Roles >
 * Permissions > Institution > Students - Academic) to "Attendance", and populate its
 * `_execute` action mapping with `Absences.excel` (confirmed via the actual Export request
 * URL on Institutions > Students > Academic > Attendance) so the Execute checkbox becomes
 * selectable on the Permissions screen. No application code change needed - the Export
 * button and the `excel` action already exist and are already gated by AccessControlComponent's
 * generic `_execute` check; only System Admin (who bypasses that check) could use it before,
 * since no role could ever be granted a permission with nothing to match against.
 *
 * Identified by stable structural columns, not the raw id - `security_functions` is seeded
 * with explicit ids, but that's not something a migration meant to run across many separately-
 * evolved client databases should rely on. `_view` alone is NOT unique either: there is a
 * second, unrelated row (Staff - Career > Absence) sharing the exact same `_view` value, so
 * `category`/`controller` must be included too.
 */
class POCOR9952 extends AbstractMigration
{
    const MODULE = 'Institutions';
    const CONTROLLER = 'Students';
    const CATEGORY = 'Students - Academic';
    const VIEW_ACTIONS = 'Absences.index|Absences.view';
    const NEW_NAME = 'Attendance';
    const NEW_EXECUTE = 'Absences.excel';

    private function findTargetId(): ?int
    {
        $matches = $this->fetchAll("
            SELECT `id` FROM `security_functions`
            WHERE `module` = '" . self::MODULE . "'
              AND `controller` = '" . self::CONTROLLER . "'
              AND `category` = '" . self::CATEGORY . "'
              AND `_view` = '" . self::VIEW_ACTIONS . "'
        ");

        if (count($matches) !== 1) {
            // Ambiguous or not found on this database - abort rather than guess.
            return null;
        }

        return (int)$matches[0]['id'];
    }

    public function up(): void
    {
        $id = $this->findTargetId();
        if ($id === null) {
            throw new \RuntimeException(
                'POCOR9952: expected exactly one security_functions row matching module="' . self::MODULE
                . '", controller="' . self::CONTROLLER . '", category="' . self::CATEGORY
                . '", _view="' . self::VIEW_ACTIONS . '" - found none or more than one. Aborting.'
            );
        }

        $row = $this->fetchRow("SELECT `name`, `_execute` FROM `security_functions` WHERE `id` = $id");
        $currentExecute = $row['_execute'] ?? null;

        // This row's `_execute` was verified empty on the environment this was built against, but
        // that's not guaranteed across every separately-evolved client database. Don't silently
        // clobber a value someone may have deliberately configured elsewhere - only proceed when
        // it's genuinely empty, or already set to exactly what we'd set it to (safe to re-run).
        if (!empty($currentExecute) && $currentExecute !== self::NEW_EXECUTE) {
            throw new \RuntimeException(
                "POCOR9952: security_functions.id=$id already has a non-empty _execute"
                . " ('$currentExecute') that doesn't match the expected target value"
                . ' (\'' . self::NEW_EXECUTE . '\'). Aborting rather than overwriting - investigate manually.'
            );
        }

        $this->execute('CREATE TABLE IF NOT EXISTS zz_9952_security_functions LIKE security_functions');
        $this->execute("INSERT IGNORE INTO zz_9952_security_functions SELECT * FROM security_functions WHERE id = $id");

        $this->execute("
            UPDATE security_functions
            SET name = '" . self::NEW_NAME . "', `_execute` = '" . self::NEW_EXECUTE . "'
            WHERE id = $id
        ");
    }

    public function down(): void
    {
        if (!$this->hasTable('zz_9952_security_functions')) {
            return;
        }

        $this->execute('
            UPDATE security_functions sf
            INNER JOIN zz_9952_security_functions bak ON bak.id = sf.id
            SET sf.name = bak.name, sf.`_execute` = bak.`_execute`
        ');
        $this->execute('DROP TABLE IF EXISTS zz_9952_security_functions');
    }
}

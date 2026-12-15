<?php
declare(strict_types=1);

use Migrations\AbstractMigration;

class POCOR9861 extends AbstractMigration
{
    const FIELD_OPTION_CATEGORY = 'Institution';
    const FIELD_OPTION_NAMES = ['Unit', 'Course'];
    const FIELD_OPTION_TABLES = ['institution_units', 'institution_courses'];

    const LABEL_MODULE = 'InstitutionClasses';
    const LABEL_FIELDS = ['unit', 'course'];

    const CONFIG_ITEM_CODES = ['class_unit', 'class_course', 'class_ins_unit', 'class_ins_course'];

    public function up(): void
    {
        $this->removeFieldOptions();
        $this->removeLabels();
        $this->removeConfigItems();
    }

    public function down(): void
    {
        $this->restoreFromBackup('field_options', 'zz_9861_field_options');
        $this->restoreFromBackup('labels', 'zz_9861_labels');
        $this->restoreFromBackup('config_items', 'zz_9861_config_items');
    }

    private function removeFieldOptions(): void
    {
        $namesList = $this->quotedList(self::FIELD_OPTION_NAMES);
        $tablesList = $this->quotedList(self::FIELD_OPTION_TABLES);

        $rows = $this->fetchAll("
            SELECT `id` FROM `field_options`
            WHERE `category` = '" . self::FIELD_OPTION_CATEGORY . "'
              AND `name` IN ($namesList)
              AND `table_name` IN ($tablesList)
        ");

        if (count($rows) === 0) {
            return;
        }

        $ids = array_map(fn($row) => (int)$row['id'], $rows);
        $idsList = implode(',', $ids);

        $this->execute('CREATE TABLE IF NOT EXISTS `zz_9861_field_options` LIKE `field_options`');
        $this->execute("INSERT IGNORE INTO `zz_9861_field_options` SELECT * FROM `field_options` WHERE `id` IN ($idsList)");
        $this->execute("DELETE FROM `field_options` WHERE `id` IN ($idsList)");
    }

    private function removeLabels(): void
    {
        $fieldsList = $this->quotedList(self::LABEL_FIELDS);

        $rows = $this->fetchAll("
            SELECT `id` FROM `labels`
            WHERE `module` = '" . self::LABEL_MODULE . "'
              AND `field` IN ($fieldsList)
        ");

        if (count($rows) === 0) {
            return;
        }

        $idsList = $this->quotedList(array_map(fn($row) => (string)$row['id'], $rows));

        $this->execute('CREATE TABLE IF NOT EXISTS `zz_9861_labels` LIKE `labels`');
        $this->execute("INSERT IGNORE INTO `zz_9861_labels` SELECT * FROM `labels` WHERE `id` IN ($idsList)");
        $this->execute("DELETE FROM `labels` WHERE `id` IN ($idsList)");
    }

    private function removeConfigItems(): void
    {
        $codesList = $this->quotedList(self::CONFIG_ITEM_CODES);

        $rows = $this->fetchAll("SELECT `id` FROM `config_items` WHERE `code` IN ($codesList)");

        if (count($rows) === 0) {
            return;
        }

        $ids = array_map(fn($row) => (int)$row['id'], $rows);
        $idsList = implode(',', $ids);

        $this->execute('CREATE TABLE IF NOT EXISTS `zz_9861_config_items` LIKE `config_items`');
        $this->execute("INSERT IGNORE INTO `zz_9861_config_items` SELECT * FROM `config_items` WHERE `id` IN ($idsList)");
        $this->execute("DELETE FROM `config_items` WHERE `id` IN ($idsList)");
    }

    private function restoreFromBackup(string $table, string $backupTable): void
    {
        if (!$this->hasTable($backupTable)) {
            return;
        }

        $this->execute("INSERT IGNORE INTO `$table` SELECT * FROM `$backupTable`");
        $this->execute("DROP TABLE IF EXISTS `$backupTable`");
    }

    private function quotedList(array $values): string
    {
        return "'" . implode("','", array_map(fn($value) => addslashes($value), $values)) . "'";
    }
}

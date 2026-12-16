<?php
declare(strict_types=1);

namespace Institution\Model\Traits;

use Cake\Log\Log;
use Cake\ORM\Table;

/**
 * POCOR-9976: helpers for the report card bulk downloads (merge PDF and zip).
 *
 * Every request works in its own folder under webroot/export/customexcel, so two
 * downloads running at the same time can no longer overwrite or delete each other's
 * files. Report card blobs are read in small batches, so one request does not hold
 * a whole class's PDFs, Excel files and templates in memory at once.
 *
 * Used by ControllerAction tables, which carry the current request in $this->request.
 *
 * @property \Cake\Http\ServerRequest $request
 */
trait ReportCardBulkDownloadTrait
{
    /**
     * Number of report card rows read from the database per query.
     */
    private int $bulkDownloadChunkSize = 10;

    /**
     * Creates a private work folder for one download request and returns its path (with trailing DS).
     */
    private function createBulkDownloadWorkDir(string $prefix): string
    {
        $base = WWW_ROOT . 'export' . DS . 'customexcel' . DS;
        $dir = $base . $prefix . '_' . date('YmdHis') . '_' . bin2hex(random_bytes(8)) . DS;
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new \RuntimeException('Could not create report card download folder: ' . $dir);
        }

        return $dir;
    }

    /**
     * Deletes a work folder made by createBulkDownloadWorkDir() and its files.
     * Only folders directly under webroot/export/customexcel are removed.
     */
    private function removeBulkDownloadWorkDir(?string $dir): void
    {
        if (empty($dir) || !is_dir($dir)) {
            return;
        }
        $base = realpath(WWW_ROOT . 'export' . DS . 'customexcel');
        $real = realpath($dir);
        if ($base === false || $real === false || dirname($real) !== $base) {
            Log::warning('Report card download folder not removed (outside export/customexcel): ' . $dir);

            return;
        }
        foreach (glob($real . DS . '*') ?: [] as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
        }
        @rmdir($real);
    }

    /**
     * Returns the ids of the report card rows matching $conditions, in $order.
     * Selects only the id, so no blob is read here.
     *
     * @param \Cake\ORM\Table $table InstitutionStudentsReportCards or its archive table
     * @param array $conditions where conditions
     * @param array $order order clause; may use the Students association
     * @return array<int>
     */
    private function findBulkDownloadIds(Table $table, array $conditions, array $order): array
    {
        $query = $table->find()
            ->select([$table->aliasField('id')])
            ->where($conditions)
            ->disableHydration();

        foreach ($order as $field) {
            if (strpos((string)$field, 'Students.') === 0) {
                // LEFT JOIN like the old contain(['Students']), so no row is dropped
                $query->leftJoinWith('Students');
                break;
            }
        }

        return array_map(
            'intval',
            $query->order($order)->all()->extract('id')->toList()
        );
    }

    /**
     * Calls $callback($row) for each id, in the order given, reading only $fields
     * and only $bulkDownloadChunkSize rows per query.
     *
     * @param \Cake\ORM\Table $table InstitutionStudentsReportCards or its archive table
     * @param array<int> $ids ids from findBulkDownloadIds()
     * @param array<string> $fields columns to read, e.g. ['file_name', 'file_content_pdf']
     * @param callable $callback receives an array row with 'id' and $fields
     */
    private function eachBulkDownloadRow(Table $table, array $ids, array $fields, callable $callback): void
    {
        $select = [$table->aliasField('id')];
        foreach ($fields as $field) {
            $select[] = $table->aliasField($field);
        }

        foreach (array_chunk($ids, $this->bulkDownloadChunkSize) as $chunk) {
            $rows = $table->find()
                ->select($select)
                ->where([$table->aliasField('id') . ' IN' => $chunk])
                ->disableHydration()
                ->all()
                ->indexBy('id')
                ->toArray();

            foreach ($chunk as $id) {
                if (isset($rows[$id])) {
                    $callback($rows[$id]);
                }
            }
            unset($rows);
        }
    }

    /**
     * Reads a blob column value that the driver returns as a stream or as a string.
     */
    private function readBulkDownloadBlob($value): string
    {
        if (is_resource($value)) {
            $content = '';
            while (!feof($value)) {
                $content .= fread($value, 8192);
            }
            fclose($value);

            return $content;
        }

        return (string)$value;
    }

    /**
     * Sends a zip file to the browser under $downloadName.
     */
    private function sendBulkDownloadZip(string $zipPath, string $downloadName): void
    {
        header("Pragma: public", true);
        header("Expires: 0"); // set expiration time
        header("Cache-Control: must-revalidate, post-check=0, pre-check=0");
        header("Content-Type: application/force-download");
        header("Content-Type: application/zip");
        header("Content-Length: " . filesize($zipPath));
        header("Content-Disposition: attachment; filename=" . $downloadName);
        readfile($zipPath);
    }

    /**
     * Releases the PHP session lock before a long download, so the user's other
     * tabs are not blocked while the file is built. The session is reopened by
     * CakePHP if anything writes to it later (e.g. a flash message).
     */
    private function releaseSessionLockForDownload(): void
    {
        try {
            $this->request->getSession()->close();
        } catch (\Throwable $e) {
            Log::warning('Could not release session lock for report card download: ' . $e->getMessage());
        }
    }
}

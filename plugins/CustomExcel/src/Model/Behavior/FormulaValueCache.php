<?php
declare(strict_types=1);

namespace CustomExcel\Model\Behavior;

use Cake\Cache\Cache;
use Cake\Log\Log;
use PhpOffice\PhpSpreadsheet\Calculation\Calculation;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * POCOR-9966: reuse the values of slow formulas between students of the same report card.
 *
 * Some report card templates (e.g. GY "Class And Level") carry a sheet of thousands of SUMIF(OFFSET()) formulas
 * that rank every student of the school. Their inputs are the same for every student of the school, yet the
 * sheet was calculated again for each student: 6-20 CPU minutes per student in big schools.
 *
 * Here, before the PDF is made, each formula's inputs are found by reading the formula: the (sheet, column)
 * pairs it reads, directly or through other formulas. Formulas with the same inputs form a group, and the group's
 * key is a hash of the template text and every value in those columns. A group that took long to calculate is
 * stored under that key; a later student whose group has the same key gets the stored values written into the
 * PDF copy as plain values, so nothing is calculated again. If any input differs (another school, a changed
 * mark, the student's own data), the key differs and the formulas are calculated as before.
 *
 * Only the copy of the workbook used for the PDF is changed; the xlsx users download keeps its formulas.
 * Any formula whose inputs cannot be read with certainty (defined names, INDIRECT, volatile functions, OFFSET
 * with a computed width, row references...) is never cached. On any error the PDF is made as before.
 */
class FormulaValueCache
{
    public const CACHE_CONFIG = 'report_card_formula_values';

    /**
     * Any of these makes the result depend on more than the values of the cells the formula names: the time, chance,
     * other cells, hidden rows (SUBTOTAL, AGGREGATE), or formulas and sheets themselves (FORMULATEXT, ISFORMULA,
     * SHEET, SHEETS).
     */
    private const UNCACHEABLE_FUNCTIONS = [
        'INDIRECT', 'NOW', 'TODAY', 'RAND', 'RANDBETWEEN', 'RANDARRAY', 'CELL', 'INFO', 'HYPERLINK', 'WEBSERVICE',
        'SUBTOTAL', 'AGGREGATE', 'FORMULATEXT', 'ISFORMULA', 'SHEET', 'SHEETS',
    ];

    /** Expired entries are removed at most this often (seconds), by the first render after that. */
    private const CLEANUP_INTERVAL = 3600;

    /** Marks a formula whose inputs are unknown. */
    private const ANY = '*';

    private Spreadsheet $spreadsheet;
    private Calculation $calc;

    /** @var array<string, array<string, true>|null> direct inputs per formula cell "sheet!coord"; null = unknown */
    private array $directDeps = [];
    /** @var array<string, array<string, true>> per "sheet|col": the inputs of the formulas in that column */
    private array $columnDeps = [];
    /** @var array<string, array<string, true>|null> memo of closures per "sheet|col" */
    private array $columnClosure = [];
    /** @var array<string, string> memo of content hashes per "sheet|col" */
    private array $columnHash = [];
    /** @var array<string, array<int, array{int, string}>> per "sheet|col": [row, content] of every cell */
    private array $columnCells = [];
    /** POCOR-9966: readWorkbook() done (sheetsReadBy) */
    private bool $workbookRead = false;

    public function __construct(Spreadsheet $spreadsheet)
    {
        $this->spreadsheet = $spreadsheet;
        $this->calc = Calculation::getInstance($spreadsheet);
    }

    /**
     * @param int $printedSheets The first sheets printed to the PDF (as savePDF prints them).
     * @param string $namespace Kept apart in the cache, e.g. the report card id.
     * @param float $minSeconds A group is stored only if calculating it took at least this long.
     * @return array{hits:int, stored:int, cells:int} for logging
     */
    public function apply(int $printedSheets, string $namespace, float $minSeconds = 1.0): array
    {
        $stats = ['hits' => 0, 'stored' => 0, 'cells' => 0];
        $this->ensureCacheConfig();
        self::removeExpiredEntries();
        $this->readWorkbook();

        // Only formulas the printed sheets need: those on the printed sheets and in the columns they read.
        $needed = [];
        $sheetCount = $this->spreadsheet->getSheetCount();
        for ($i = 0; $i < min(max(1, $printedSheets), $sheetCount); $i++) {
            $title = $this->spreadsheet->getSheet($i)->getTitle();
            foreach ($this->directDeps as $cellKey => $_) {
                if (strpos($cellKey, $title . '!') !== 0) {
                    continue;
                }
                $closure = $this->cellClosure($cellKey);
                if ($closure === null) {
                    continue;
                }
                $needed += $closure;
            }
        }
        if (empty($needed)) {
            return $stats;
        }

        // Group the needed formula cells by the inputs they read.
        $groups = [];
        foreach ($this->directDeps as $cellKey => $_) {
            [$title, $coord] = explode('!', $cellKey, 2);
            $col = preg_replace('/\d+/', '', $coord);
            if (!isset($needed[$title . '|' . $col])) {
                continue;
            }
            $closure = $this->cellClosure($cellKey);
            if ($closure === null) {
                continue;
            }
            ksort($closure);
            $closureId = $title . '>' . implode(',', array_keys($closure));
            $groups[$closureId]['closure'] = $closure;
            $groups[$closureId]['cells'][] = $cellKey;
        }

        // Keys are computed from the untouched workbook, before any value is written.
        foreach ($groups as $closureId => &$group) {
            $parts = [];
            foreach (array_keys($group['closure']) as $colKey) {
                $parts[] = $colKey . '=' . $this->columnHash($colKey);
            }
            $cellsText = [];
            foreach ($group['cells'] as $cellKey) {
                $cellsText[] = $cellKey . '=' . $this->cellContent($cellKey);
            }
            $group['key'] = 'v1_' . md5($namespace) . '_' . md5($closureId . '|' . implode('|', $parts) . '|'
                    . implode('|', $cellsText));
        }
        unset($group);

        // A group whose inputs are a subset of another's is handled first.
        uasort($groups, fn($a, $b) => count($a['closure']) <=> count($b['closure']));

        $misses = [];
        foreach ($groups as $closureId => $group) {
            $values = Cache::read($group['key'], self::CACHE_CONFIG);
            if (is_array($values) && count($values) === count($group['cells'])) {
                foreach ($values as $cellKey => $value) {
                    $this->setValue($cellKey, $value);
                }
                $stats['hits']++;
                $stats['cells'] += count($values);
            } else {
                $misses[$closureId] = $group;
            }
        }

        foreach ($misses as $group) {
            $start = microtime(true);
            $values = [];
            foreach ($group['cells'] as $cellKey) {
                [$title, $coord] = explode('!', $cellKey, 2);
                $values[$cellKey] = $this->spreadsheet->getSheetByName($title)->getCell($coord)->getCalculatedValue();
            }
            $seconds = microtime(true) - $start;
            $scalar = true;
            foreach ($values as $value) {
                if (!($value === null || is_scalar($value))) {
                    $scalar = false; // e.g. array results: leave them to the normal calculation
                    break;
                }
            }
            if (!$scalar) {
                continue;
            }
            // Keep the results as values in the PDF copy, so making the PDF does not calculate them again
            foreach ($values as $cellKey => $value) {
                $this->setValue($cellKey, $value);
            }
            if ($seconds >= $minSeconds) {
                Cache::write($group['key'], $values, self::CACHE_CONFIG);
                $stats['stored']++;
            }
        }

        return $stats;
    }

    private function ensureCacheConfig(): void
    {
        if (Cache::getConfig(self::CACHE_CONFIG) === null) {
            Cache::setConfig(self::CACHE_CONFIG, [
                'className' => 'File',
                'path' => CACHE . self::CACHE_CONFIG . DS,
                'prefix' => 'rcfv_',
                'duration' => '+1 day',
                'serialize' => true,
            ]);
        }
    }

    /**
     * CakePHP's File cache deletes an expired entry only when that same key is read again, and a group that reads
     * the student's own data gets a new key for each student, never read again. Without this the folder would keep
     * growing. Runs at most once per CLEANUP_INTERVAL per cache folder; deletes only entries whose expiry has passed.
     *
     * @param int|null $now For tests: the time to compare expiries with.
     * @return int Number of entries deleted.
     */
    public static function removeExpiredEntries(?int $now = null): int
    {
        $config = Cache::getConfig(self::CACHE_CONFIG);
        $className = $config['className'] ?? '';
        if (!is_array($config) || !in_array($className, ['File', 'Cake\Cache\Engine\FileEngine'], true)
            || empty($config['path']) || !is_dir($config['path'])) {
            return 0; // other engines (Redis, Memcached...) expire entries themselves
        }
        $now = $now ?? time();
        $path = rtrim($config['path'], '/\\') . DS;
        $marker = $path . '.last_cleanup';
        if (is_file($marker) && filemtime($marker) > $now - self::CLEANUP_INTERVAL) {
            return 0;
        }
        @touch($marker, $now);

        $removed = 0;
        $prefix = $config['prefix'] ?? 'cake_';
        foreach (glob($path . $prefix . '*', GLOB_NOSORT) ?: [] as $file) {
            $handle = @fopen($file, 'r');
            if ($handle === false) {
                continue;
            }
            $expires = fgets($handle); // the File engine writes the expiry time on the first line
            fclose($handle);
            if ($expires !== false && ctype_digit(trim($expires)) && (int)trim($expires) < $now && @unlink($file)) {
                $removed++;
            }
        }

        return $removed;
    }

    private function readWorkbook(?array $onlySheets = null): void
    {
        foreach ($this->spreadsheet->getWorksheetIterator() as $sheet) {
            $title = $sheet->getTitle();
            if ($onlySheets !== null && !isset($onlySheets[$title])) {
                continue; // POCOR-9966: see sheetsReadBy()
            }
            $collection = $sheet->getCellCollection();
            foreach ($collection->getCoordinates() as $coord) {
                $cell = $collection->get($coord);
                if ($cell === null) {
                    continue;
                }
                [$col, $row] = Coordinate::coordinateFromString($coord);
                $content = $this->contentOf($cell->getValue(), $cell->getDataType());
                $this->columnCells[$title . '|' . $col][] = [(int)$row, $content];
                if ($cell->getDataType() === DataType::TYPE_FORMULA) {
                    $deps = $this->formulaInputs((string)$cell->getValue(), $sheet);
                    $this->directDeps[$title . '!' . $coord] = $deps;
                    $colKey = $title . '|' . $col;
                    $this->columnDeps[$colKey] = $this->columnDeps[$colKey] ?? [];
                    $this->columnDeps[$colKey] += $deps ?? [self::ANY => true];
                }
            }
        }
    }

    /**
     * The (sheet|column) pairs a formula reads directly, or null when that cannot be known for certain.
     *
     * @return array<string, true>|null
     */
    private function formulaInputs(string $formula, Worksheet $sheet): ?array
    {
        $upper = strtoupper($formula);
        foreach (self::UNCACHEABLE_FUNCTIONS as $fn) {
            if (preg_match('/\b' . $fn . '\s*\(/', $upper)) {
                return null;
            }
        }
        if (strpos($formula, '[') !== false) {
            return null; // external workbook or structured reference
        }

        // OFFSET(ref, rows, cols, height, width) reads columns [ref + cols, ref + cols + width - 1]. Only a plain
        // reference with whole-number literal cols and width can be read with certainty; rows and height only move
        // the range within those columns (cells they reference are found below like any other reference).
        $extra = [];
        $offsetCount = preg_match_all('/\bOFFSET\s*\(/', $upper);
        if ($offsetCount > 0) {
            $pattern = '/\bOFFSET\s*\(\s*((?:\'(?:[^\']|\'\')+\'|[A-Za-z0-9_\.]+)!)?\$?([A-Z]{1,3})\$?\d+\s*,'
                . '[^,()]*,\s*(-?\d+)\s*,[^,()]*,\s*(\d+)\s*\)/i';
            if (preg_match_all($pattern, $formula, $matches, PREG_SET_ORDER) !== $offsetCount) {
                return null;
            }
            foreach ($matches as $m) {
                $title = $m[1] !== '' ? $this->sheetTitle(rtrim($m[1], '!')) : $sheet->getTitle();
                if ($title === null) {
                    return null;
                }
                $first = Coordinate::columnIndexFromString(strtoupper($m[2])) + (int)$m[3];
                $width = (int)$m[4];
                if ($first < 1 || $width < 1) {
                    return null;
                }
                for ($c = $first; $c < $first + $width; $c++) {
                    $extra[$title . '|' . Coordinate::stringFromColumnIndex($c)] = true;
                }
            }
        }

        try {
            $tokens = $this->calc->parseFormula($formula);
        } catch (\Throwable $e) {
            return null;
        }
        if (!is_array($tokens)) {
            return null;
        }

        $deps = $extra;
        $refs = []; // [token index, title, column index]
        foreach (array_values($tokens) as $i => $token) {
            $type = $token['type'] ?? '';
            if ($type === 'Cell Reference' || $type === 'Column Reference') {
                $ref = $this->parseReference((string)$token['value'], $sheet);
                if ($ref === null) {
                    return null;
                }
                $refs[] = [$i, $ref[0], $ref[1]];
            } elseif ($type === 'Binary Operator' && $token['value'] === ':') {
                $b = array_pop($refs);
                $a = array_pop($refs);
                // the two operands of ':' are the two tokens just before it, and must both be references
                if ($a === null || $b === null || $a[0] !== $i - 2 || $b[0] !== $i - 1 || $a[1] !== $b[1]) {
                    return null;
                }
                for ($c = min($a[2], $b[2]); $c <= max($a[2], $b[2]); $c++) {
                    $deps[$a[1] . '|' . Coordinate::stringFromColumnIndex($c)] = true;
                }
            } elseif (in_array($type, ['Value', 'Function', 'Binary Operator', 'Unary Operator', 'Empty Argument'], true)
                || strpos($type, 'Operand Count for Function') === 0) {
                continue;
            } else {
                return null; // defined names, row references and anything not known
            }
        }
        foreach ($refs as [$_, $title, $colIndex]) {
            $deps[$title . '|' . Coordinate::stringFromColumnIndex($colIndex)] = true;
        }

        return $deps;
    }

    /** @return array{string, int}|null [sheet title, column index] */
    private function parseReference(string $ref, Worksheet $sheet): ?array
    {
        if (!preg_match('/^(?:(.+)!)?\$?([A-Za-z]{1,3})\$?\d*$/', $ref, $m)) {
            return null;
        }
        $title = ($m[1] ?? '') !== '' ? $this->sheetTitle($m[1]) : $sheet->getTitle();
        if ($title === null) {
            return null;
        }

        return [$title, Coordinate::columnIndexFromString(strtoupper($m[2]))];
    }

    private function sheetTitle(string $quoted): ?string
    {
        $title = trim($quoted);
        if (strlen($title) > 1 && $title[0] === "'" && substr($title, -1) === "'") {
            $title = str_replace("''", "'", substr($title, 1, -1));
        }
        $sheet = $this->spreadsheet->getSheetByName($title);

        return $sheet === null ? null : $sheet->getTitle();
    }

    /**
     * POCOR-9966: the titles of the sheets a formula cell's value depends on, through other formulas too
     * (used by PrintedSheetsXlsxWriter::printedResults). Null when that is unknown or the cell is not a formula.
     *
     * Only the formulas of $followSheets are read (all sheets when null): a reference into another sheet is still
     * reported, but not followed further, which is enough to tell whether a cell reads any sheet outside them.
     *
     * @param string $cellKey "sheet title!coordinate"
     * @param array<string, true>|null $followSheets titles of the sheets whose formulas are followed
     * @return array<string, true>|null
     */
    public function sheetsReadBy(string $cellKey, ?array $followSheets = null): ?array
    {
        if (!$this->workbookRead) {
            $this->readWorkbook($followSheets);
            $this->workbookRead = true;
        }
        $closure = $this->cellClosure($cellKey);
        if ($closure === null) {
            return null;
        }
        $sheets = [];
        foreach (array_keys($closure) as $colKey) {
            $sheets[substr($colKey, 0, (int)strrpos($colKey, '|'))] = true; // "sheet|col"; the title may hold '|'
        }

        return $sheets;
    }

    /**
     * Every (sheet|column) the cell's value depends on, through other formulas too; null when unknown.
     *
     * @return array<string, true>|null
     */
    private function cellClosure(string $cellKey): ?array
    {
        $direct = $this->directDeps[$cellKey] ?? null;
        if ($direct === null) {
            return null;
        }
        $closure = [];
        foreach (array_keys($direct) as $colKey) {
            $sub = $this->columnClosure($colKey);
            if ($sub === null) {
                return null;
            }
            $closure += $sub;
        }

        return $closure;
    }

    /** @return array<string, true>|null the column itself plus everything its formulas read */
    private function columnClosure(string $start): ?array
    {
        if (array_key_exists($start, $this->columnClosure)) {
            return $this->columnClosure[$start];
        }
        $seen = [$start => true];
        $todo = [$start];
        while ($todo) {
            $colKey = array_pop($todo);
            foreach (array_keys($this->columnDeps[$colKey] ?? []) as $dep) {
                if ($dep === self::ANY) {
                    return $this->columnClosure[$start] = null;
                }
                if (!isset($seen[$dep])) {
                    $seen[$dep] = true;
                    $todo[] = $dep;
                }
            }
        }

        return $this->columnClosure[$start] = $seen;
    }

    private function columnHash(string $colKey): string
    {
        if (!isset($this->columnHash[$colKey])) {
            $cells = $this->columnCells[$colKey] ?? [];
            usort($cells, fn($a, $b) => $a[0] <=> $b[0]);
            $ctx = hash_init('md5');
            foreach ($cells as [$row, $content]) {
                hash_update($ctx, $row . "\x1f" . $content . "\x1e");
            }
            $this->columnHash[$colKey] = hash_final($ctx);
        }

        return $this->columnHash[$colKey];
    }

    private function cellContent(string $cellKey): string
    {
        [$title, $coord] = explode('!', $cellKey, 2);
        $cell = $this->spreadsheet->getSheetByName($title)->getCell($coord);

        return $this->contentOf($cell->getValue(), $cell->getDataType());
    }

    private function contentOf($value, string $dataType): string
    {
        if (is_object($value)) {
            $value = method_exists($value, '__toString') ? (string)$value : serialize($value);
        }

        return $dataType . ':' . var_export($value, true);
    }

    private function setValue(string $cellKey, $value): void
    {
        [$title, $coord] = explode('!', $cellKey, 2);
        $cell = $this->spreadsheet->getSheetByName($title)->getCell($coord);
        if ($value === null) {
            $cell->setValueExplicit(null, DataType::TYPE_NULL);
        } elseif (is_bool($value)) {
            $cell->setValueExplicit($value, DataType::TYPE_BOOL);
        } elseif (is_int($value) || is_float($value)) {
            $cell->setValueExplicit($value, DataType::TYPE_NUMERIC);
        } elseif (is_string($value) && isset(DataType::getErrorCodes()[$value])) {
            $cell->setValueExplicit($value, DataType::TYPE_ERROR);
        } else {
            $cell->setValueExplicit((string)$value, DataType::TYPE_STRING);
        }
    }
}

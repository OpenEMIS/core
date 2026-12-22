<?php
declare(strict_types=1);

namespace CustomExcel\Model\Behavior;

use PhpOffice\PhpSpreadsheet\Calculation\Calculation;
use PhpOffice\PhpSpreadsheet\Calculation\Functions;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet as SpreadsheetWorksheet;
use PhpOffice\PhpSpreadsheet\Writer\Exception as WriterException;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use ZipArchive;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx\Worksheet as WorksheetPart;

/**
 * POCOR-9966: writes the report card xlsx that users download.
 *
 * Excel's Protected View (every downloaded file opens in it) shows only the results stored in the file and does not
 * calculate formulas. A file saved without any stored results therefore showed blank Total, Grade, etc. until
 * "Enable Editing" was clicked. Calculating every formula on save is what made report cards slow (a large, unprinted
 * ranking sheet), so this writer stores calculated results for the printed sheets only, the ones the PDF shows:
 *  - printed sheets (index < $printedSheetCount): formulas are calculated and their results stored;
 *  - other sheets: formulas are written without a stored result, and are calculated when the file is opened for
 *    editing (the workbook is marked to recalculate in full on load).
 */
class PrintedSheetsXlsxWriter extends Xlsx
{
    private int $printedSheetCount;

    /** null: not writing a sheet; true/false: the sheet being written is / is not printed */
    private ?bool $sheetIsPrinted = null;

    private WorksheetPart $printedSheetsPart;

    /** @var array<int, array<string, true>> per printed sheet index: formula cells saved without a result */
    private array $withoutResult = [];

    /**
     * @param int|null $printedSheetCount the first this many sheets are printed; null: all sheets (optional only
     *  because IWriter fixes the constructor's signature)
     */
    public function __construct(Spreadsheet $spreadsheet, ?int $printedSheetCount = null)
    {
        parent::__construct($spreadsheet);
        $this->printedSheetCount = $printedSheetCount ?? $spreadsheet->getSheetCount();
        // the workbook itself is saved without pre-calculation: this sets fullCalcOnLoad, so Excel and LibreOffice
        // recalculate every formula (unprinted sheets too) once the file is opened for editing
        $this->setPreCalculateFormulas(false);
        $this->printedSheetsPart = new class($this) extends WorksheetPart {
            public function writeWorksheet(SpreadsheetWorksheet $worksheet, $stringTable = [], $includeCharts = false)
            {
                /** @var PrintedSheetsXlsxWriter $writer */
                $writer = $this->getParentWriter();
                $writer->beginSheet($worksheet);
                try {
                    return parent::writeWorksheet($worksheet, $stringTable, $includeCharts);
                } finally {
                    $writer->endSheet();
                }
            }
        };
    }

    /**
     * Results of the printed sheets' formula cells of $target, read from $calculated: the workbook the PDF printer
     * just calculated (the PDF copy, or a new workbook holding only the printed sheets). Keyed "Sheet title!A1".
     * Nothing is calculated here: a result is taken only when
     *  - the printer calculated it (it is in $calculated's calculation cache; Mpdf skips hidden sheets, for one), or
     *  - FormulaValueCache put this student's result in the cell's place (calculated on the whole workbook);
     * and it is left out when
     *  - the formula differs in the copy, or the result is not a single value, or
     *  - $calculated lacks sheets and the cell may depend on one of them (its value there would be wrong).
     * Cells left out are saved without a stored result, as before (see usePrintedResults()).
     */
    public static function printedResults(Spreadsheet $target, Spreadsheet $calculated, int $printedSheetCount): array
    {
        $calculation = Calculation::getInstance($calculated);
        $calculatedTitles = array_fill_keys($calculated->getSheetNames(), true);
        $missingSheets = array_diff_key(array_fill_keys($target->getSheetNames(), true), $calculatedTitles);
        $dependencies = empty($missingSheets) ? null : new FormulaValueCache($target);

        $results = [];
        for ($i = 0; $i < min($printedSheetCount, $target->getSheetCount()); $i++) {
            $sheet = $target->getSheet($i);
            $source = $calculated->getSheetByName($sheet->getTitle());
            if ($source === null) {
                continue;
            }
            foreach ($sheet->getCoordinates(false) as $coordinate) {
                $cell = $sheet->getCell($coordinate);
                if ($cell->getDataType() !== DataType::TYPE_FORMULA || !$source->cellExists($coordinate)) {
                    continue;
                }
                $cellReference = $sheet->getTitle() . '!' . $coordinate;
                $sourceCell = $source->getCell($coordinate);
                if ($sourceCell->getDataType() !== DataType::TYPE_FORMULA) {
                    $value = $sourceCell->getValue(); // FormulaValueCache put this student's result in its place
                } else {
                    if ($sourceCell->getValue() !== $cell->getValue()
                        || !$calculation->getValueFromCache($cellReference, $raw)) {
                        continue;
                    }
                    if ($dependencies !== null) {
                        $reads = $dependencies->sheetsReadBy($cellReference, $calculatedTitles);
                        if ($reads === null || array_diff_key($reads, $calculatedTitles)) {
                            continue;
                        }
                    }
                    // as Calculation::calculateCellValue() finishes a result: a one-value array is that value
                    $value = Calculation::unwrapResult($raw);
                    if (is_array($value)) {
                        $flat = Functions::flattenArray($value);
                        if (count($flat) !== 1) {
                            continue;
                        }
                        $value = reset($flat);
                    }
                    if ($value === null && $sheet->getSheetView()->getShowZeros()) {
                        $value = 0;
                    }
                }
                if (is_scalar($value)) {
                    $results[$cellReference] = $value;
                }
            }
        }
        return $results;
    }

    /**
     * Use results calculated elsewhere (see printedResults()) for the printed sheets instead of calculating them
     * again. They go into this workbook's calculation cache, which the writer reads first. A printed formula cell
     * without a result is saved without a stored result, as before (calculated when the file is opened for
     * editing), so saving never calculates.
     */
    public function usePrintedResults(array $results): void
    {
        $spreadsheet = $this->getSpreadsheet();
        $calculation = Calculation::getInstance($spreadsheet);
        $this->withoutResult = [];
        for ($i = 0; $i < min($this->printedSheetCount, $spreadsheet->getSheetCount()); $i++) {
            $sheet = $spreadsheet->getSheet($i);
            foreach ($sheet->getCoordinates(false) as $coordinate) {
                if ($sheet->getCell($coordinate)->getDataType() !== DataType::TYPE_FORMULA) {
                    continue;
                }
                $cellReference = $sheet->getTitle() . '!' . $coordinate;
                if (array_key_exists($cellReference, $results)) {
                    $calculation->saveValueToCache($cellReference, Calculation::wrapResult($results[$cellReference]));
                } else {
                    // a placeholder so the writer does not calculate it; its stored result is removed after saving
                    $calculation->saveValueToCache($cellReference, Calculation::wrapResult(''));
                    $this->withoutResult[$i][$coordinate] = true;
                }
            }
        }
    }

    public function save($filename, int $flags = 0): void
    {
        parent::save($filename, $flags);
        if (!empty($this->withoutResult)) {
            $this->removeStoredResults((string)$filename);
        }
    }

    /**
     * Remove the stored (placeholder) result of the cells usePrintedResults() had no result for, so the file has
     * none for them, exactly as when the workbook is saved without pre-calculation.
     */
    private function removeStoredResults(string $filename): void
    {
        $zip = new ZipArchive();
        if ($zip->open($filename) !== true) {
            throw new WriterException('Could not reopen ' . $filename . ' to remove placeholder results');
        }
        try {
            foreach ($this->withoutResult as $sheetIndex => $coordinates) {
                $part = 'xl/worksheets/sheet' . ($sheetIndex + 1) . '.xml'; // as Xlsx::save() names the sheets
                $xml = $zip->getFromName($part);
                if ($xml === false) {
                    throw new WriterException('Missing ' . $part);
                }
                $xml = preg_replace_callback(
                    '/(<c r="([A-Z]+[0-9]+)"[^>]*>)(<f[^>]*>[^<]*<\/f>|<f[^>]*\/>)(<v><\/v>|<v\/>)(<\/c>)/',
                    function (array $m) use ($coordinates) {
                        return isset($coordinates[$m[2]]) ? $m[1] . $m[3] . $m[5] : $m[0];
                    },
                    $xml
                );
                if ($xml === null) {
                    throw new WriterException('Could not update ' . $part);
                }
                $zip->addFromString($part, $xml);
            }
        } finally {
            $zip->close();
        }
    }

    public function getWriterPartWorksheet(): WorksheetPart
    {
        return $this->printedSheetsPart;
    }

    /** @internal called by the worksheet part before writing a sheet */
    public function beginSheet(SpreadsheetWorksheet $worksheet): void
    {
        $index = $worksheet->getParentOrThrow()->getIndex($worksheet);
        $this->sheetIsPrinted = $index < $this->printedSheetCount;
    }

    /** @internal called by the worksheet part after writing a sheet */
    public function endSheet(): void
    {
        $this->sheetIsPrinted = null;
    }

    /** Read per formula cell by the worksheet part: calculate only on printed sheets. */
    public function getPreCalculateFormulas()
    {
        return $this->sheetIsPrinted ?? parent::getPreCalculateFormulas();
    }

    /**
     * Read per formula cell (and once for the workbook's view settings). On unprinted sheets it leaves out the stored
     * result: otherwise the writer stores 0, which LibreOffice shows as is. Everywhere else the normal output is kept.
     */
    public function getOffice2003Compatibility()
    {
        return $this->sheetIsPrinted === false ? true : parent::getOffice2003Compatibility();
    }
}

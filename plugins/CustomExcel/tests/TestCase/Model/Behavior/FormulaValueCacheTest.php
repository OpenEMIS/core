<?php
declare(strict_types=1);

namespace CustomExcel\Test\TestCase\Model\Behavior;

use Cake\Cache\Cache;
use CustomExcel\Model\Behavior\FormulaValueCache;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\NamedRange;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PHPUnit\Framework\TestCase;

/**
 * POCOR-9966: FormulaValueCache reuses slow formula results between students without changing any result.
 *
 * The workbook built here has the structure and the exact formulas of the GY report card templates
 * (e.g. report card 95, "Class And Level" sheet), on a small number of rows.
 */
class FormulaValueCacheTest extends TestCase
{
    private const ROWS = 40; // formula rows in the ranking sheet (the GY template has 2,499)

    /**
     * 6 students x 3 subjects; two classes. Averages and rank in class:
     * Grade 9-A: S003 97 (1st), S001 80 (2nd), S002 65 (3rd); Grade 9-B: S005 80 (1st), S006 71 (2nd), S004 48.3 (3rd).
     */
    private const MARKS = [
        'S001' => ['Grade 9-A', [90, 80, 70]],
        'S002' => ['Grade 9-A', [60, 65, 70]],
        'S003' => ['Grade 9-A', [99, 95, 97]],
        'S004' => ['Grade 9-B', [50, 55, 40]],
        'S005' => ['Grade 9-B', [75, 85, 80]],
        'S006' => ['Grade 9-B', [70, 71, 72]],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        if (Cache::getConfig(FormulaValueCache::CACHE_CONFIG) === null) {
            Cache::setConfig(FormulaValueCache::CACHE_CONFIG, [
                'className' => 'File',
                'path' => CACHE . FormulaValueCache::CACHE_CONFIG . DS,
                'duration' => '+1 hour',
                'serialize' => true,
            ]);
        }
        Cache::clear(FormulaValueCache::CACHE_CONFIG);
    }

    /**
     * The GY template's ranking sheet: data in A-L, per-row formulas in M-O, the student's rank in P1,
     * the student in Q1 and the row count in R1. The printed sheet shows the rank like cell C33 of the template.
     */
    private function workbook(string $student, array $marks = self::MARKS, bool $roundTrip = true): Spreadsheet
    {
        $ss = new Spreadsheet();
        $report = $ss->getActiveSheet()->setTitle('Report Card');
        $ranking = $ss->createSheet()->setTitle('Class And Level');

        $ranking->fromArray(['Academic Period', 'Institution Name', 'Institution Code', 'Education Grade', 'Class Name',
            'Student OpenEMIS No', 'First Name', 'Last Name', 'Subject', 'Total Mark', 'Class Rank', 'Level Rank'], null, 'A1');
        $row = 2;
        foreach ($marks as $openemisNo => [$class, $subjectMarks]) {
            foreach ($subjectMarks as $i => $mark) {
                $ranking->fromArray(['2026-2027', 'School', 'S1', 'Grade 9', $class, $openemisNo, 'F', 'L',
                    'Subject ' . ($i + 1), $mark, '', ''], null, 'A' . $row++);
            }
        }
        $last = self::ROWS + 1;
        for ($r = 2; $r <= $last; $r++) {
            $ranking->setCellValue("M$r", "=IF(\$O$r=1,ROUND(SUMIF(OFFSET(\$F\$2,0,0,\$R\$1,1),\$F$r,OFFSET(\$J\$2,0,0,\$R\$1,1))/SUMIF(OFFSET(\$F\$2,0,0,\$R\$1,1),\$F$r,OFFSET(\$O\$2,0,0,\$R\$1,1)),8),\"\")");
            $ranking->setCellValue("N$r", "=IF(\$O$r=1,1/SUMIF(OFFSET(\$F\$2,0,0,\$R\$1,1),\$F$r,OFFSET(\$O\$2,0,0,\$R\$1,1)),0)");
            $ranking->setCellValue("O$r", "=IF(ISNUMBER(\$J$r),1,0)");
        }
        $ranking->setCellValue('P1', '=IF(SUMIF(OFFSET($F$2,0,0,$R$1,1),$Q$1,OFFSET($O$2,0,0,$R$1,1))=0,"",IF($R$1>' . self::ROWS
            . ',"",IF(SUM($O$2:$O$' . $last . ')<>COUNT($M$2:$M$' . $last . '),"",ROUND(1+SUMIFS(OFFSET($N$2,0,0,$R$1,1),'
            . 'OFFSET($M$2,0,0,$R$1,1),">"&ROUND(SUMIF(OFFSET($F$2,0,0,$R$1,1),$Q$1,OFFSET($J$2,0,0,$R$1,1))/SUMIF(OFFSET($F$2,0,0,$R$1,1),'
            . '$Q$1,OFFSET($O$2,0,0,$R$1,1)),8),OFFSET($E$2,0,0,$R$1,1),INDEX(OFFSET($E$2,0,0,$R$1,1),MATCH($Q$1,OFFSET($F$2,0,0,$R$1,1),0))),6))))');
        $ranking->setCellValue('Q1', $student);
        $ranking->setCellValue('R1', '=COUNTA($F$2:$F$500)');

        $report->setCellValue('A1', 'Rank');
        $report->setCellValue('C33', "=IF('Class And Level'!\$P\$1=\"\",\"\",'Class And Level'!\$P\$1&\"th\")");
        $report->setCellValue('C34', "=COUNT('Class And Level'!\$M\$2:\$M\$$last)");

        return $roundTrip ? $this->roundTrip($ss) : $ss;
    }

    /** Like ExcelReportBehavior::saveFile(): saved without pre-calculation, then loaded as the PDF copy. */
    private function roundTrip(Spreadsheet $ss): Spreadsheet
    {
        $file = tempnam(sys_get_temp_dir(), 'fvc') . '.xlsx';
        $writer = IOFactory::createWriter($ss, 'Xlsx');
        $writer->setPreCalculateFormulas(false);
        $writer->save($file);
        $copy = IOFactory::load($file);
        unlink($file);

        return $copy;
    }

    /** What the PDF shows, plus every ranking column, by full calculation. */
    private function results(Spreadsheet $ss): array
    {
        $out = [
            'C33' => $ss->getSheet(0)->getCell('C33')->getCalculatedValue(),
            'C34' => $ss->getSheet(0)->getCell('C34')->getCalculatedValue(),
            'P1' => $ss->getSheet(1)->getCell('P1')->getCalculatedValue(),
        ];
        for ($r = 2; $r <= self::ROWS + 1; $r++) {
            foreach (['M', 'N', 'O'] as $col) {
                $out["$col$r"] = $ss->getSheet(1)->getCell("$col$r")->getCalculatedValue();
            }
        }

        return $out;
    }

    private function applyCache(Spreadsheet $ss, string $namespace = 'report_card_95', float $minSeconds = 0.0): array
    {
        return (new FormulaValueCache($ss))->apply(1, $namespace, $minSeconds);
    }

    public function testFirstStudentCalculatesAndStoresWithSameResults(): void
    {
        $expected = $this->results($this->workbook('S002'));

        $pdf = $this->workbook('S002');
        $stats = $this->applyCache($pdf);

        $this->assertSame(0, $stats['hits']);
        $this->assertGreaterThan(0, $stats['stored']);
        $this->assertSame('3th', $expected['C33'], 'S002 is 3rd of 3 in Grade 9-A by average'); // this test's C33 appends "th"
        $this->assertEquals($expected, $this->results($pdf));
    }

    public function testNextStudentsReuseValuesAndGetTheirOwnRank(): void
    {
        $this->applyCache($this->workbook('S001')); // first student of the school: stores

        foreach (['S002' => 3.0, 'S003' => 1.0, 'S004' => 3.0, 'S005' => 1.0, 'S006' => 2.0] as $student => $rank) {
            $expected = $this->results($this->workbook($student));
            $this->assertEquals($rank, $expected['P1'], "full calculation rank of $student");

            $pdf = $this->workbook($student);
            $stats = $this->applyCache($pdf);

            $this->assertGreaterThan(0, $stats['hits'], "$student reuses the ranking columns");
            $this->assertGreaterThanOrEqual(2 * self::ROWS, $stats['cells'], "$student reuses columns M and N");
            $this->assertEquals($expected, $this->results($pdf), "$student: same results as a full calculation");
            // reused cells are plain values in the PDF copy: nothing left to calculate
            $this->assertSame(DataType::TYPE_NUMERIC, $pdf->getSheet(1)->getCell('M2')->getDataType());
        }
    }

    public function testRankCellIsNeverTakenFromAnotherStudent(): void
    {
        $this->applyCache($this->workbook('S003')); // rank 1 in Grade 9-A

        $pdf = $this->workbook('S001'); // rank 2 in Grade 9-A
        $this->applyCache($pdf);

        $this->assertEquals(2.0, $pdf->getSheet(1)->getCell('P1')->getCalculatedValue());
        $this->assertSame('2th', $pdf->getSheet(0)->getCell('C33')->getCalculatedValue());
    }

    public function testChangedMarkIsCalculatedAgain(): void
    {
        $this->applyCache($this->workbook('S002'));

        $marks = self::MARKS;
        $marks['S002'][1] = [100, 100, 100]; // a teacher corrects S002's marks during the run: now 1st
        $expected = $this->results($this->workbook('S002', $marks));

        $pdf = $this->workbook('S002', $marks);
        $stats = $this->applyCache($pdf);

        // R1 (COUNTA of student numbers) does not read marks and may be reused; M and N read them and must not be
        $this->assertLessThan(self::ROWS, $stats['cells'], 'columns M and N, which read the marks, are not reused');
        $this->assertEquals(1.0, $expected['P1']);
        $this->assertEquals($expected, $this->results($pdf));
    }

    public function testChangedClassIsCalculatedAgain(): void
    {
        $this->applyCache($this->workbook('S002'));

        $marks = self::MARKS;
        $marks['S004'][0] = 'Grade 9-A'; // S004 moves class
        $expected = $this->results($this->workbook('S004', $marks));

        $pdf = $this->workbook('S004', $marks);
        $this->applyCache($pdf);

        $this->assertEquals(4.0, $expected['P1'], 'S004 is now last of 4 in Grade 9-A');
        $this->assertEquals($expected, $this->results($pdf));
    }

    public function testOtherReportCardDoesNotReuse(): void
    {
        $this->applyCache($this->workbook('S001'), 'report_card_95');

        $stats = $this->applyCache($this->workbook('S002'), 'report_card_96');

        $this->assertSame(0, $stats['hits']);
    }

    public function testFastGroupsAreNotStoredButResultsStayCorrect(): void
    {
        $expected = $this->results($this->workbook('S005'));

        $pdf = $this->workbook('S005');
        $stats = $this->applyCache($pdf, 'report_card_95', 3600.0);
        $this->assertSame(0, $stats['stored'], 'nothing takes an hour here, so nothing is stored');
        $this->assertEquals($expected, $this->results($pdf));

        $stats = $this->applyCache($this->workbook('S006'), 'report_card_95', 3600.0);
        $this->assertSame(0, $stats['hits']);
    }

    public function testWorksOnAWorkbookThatWasNotSavedFirst(): void
    {
        $this->applyCache($this->workbook('S001', self::MARKS, false));
        $expected = $this->results($this->workbook('S006', self::MARKS, false));

        $pdf = $this->workbook('S006', self::MARKS, false);
        $stats = $this->applyCache($pdf);

        $this->assertGreaterThan(0, $stats['hits']);
        $this->assertEquals($expected, $this->results($pdf));
    }

    /**
     * Formulas whose inputs cannot be known for certain are never reused or replaced by values.
     *
     * @dataProvider uncertainFormulas
     */
    public function testFormulasWithUnknownInputsAreNeverReused(string $formula): void
    {
        $make = function (string $student) use ($formula): Spreadsheet {
            $ss = $this->workbook($student, self::MARKS, false);
            $ss->addNamedRange(new NamedRange('Marks', $ss->getSheet(1), '$J$2:$J$19'));
            $ss->getSheet(1)->setCellValue('S2', '=Q1'); // so INDIRECT("S2") would follow the student
            $ss->getSheet(1)->setCellValue('T2', $formula);
            $ss->getSheet(0)->setCellValue('C40', "='Class And Level'!T2"); // printed, so T2 is needed

            return $ss;
        };
        $this->applyCache($make('S001'));

        $pdf = $make('S002');
        $this->applyCache($pdf);

        $cell = $pdf->getSheet(1)->getCell('T2');
        $this->assertSame(DataType::TYPE_FORMULA, $cell->getDataType(), "$formula stays a formula");
        $this->assertSame($formula, $cell->getValue());
    }

    public static function uncertainFormulas(): array
    {
        return [
            'INDIRECT' => ['=INDIRECT("S2")'],
            'NOW' => ['=IF(NOW()>0,1,0)'],
            'TODAY' => ['=TODAY()'],
            'RAND' => ['=RAND()'],
            'defined name' => ['=SUM(Marks)'],
            'OFFSET with a calculated width' => ['=SUM(OFFSET($J$2,0,0,$R$1,$R$1))'],
            'OFFSET with a calculated column' => ['=SUM(OFFSET($J$2,0,$R$1,1,1))'],
            'OFFSET with a reference as base range end' => ['=SUM(OFFSET(INDEX($J$2:$J$9,1),0,0,1,1))'],
            'external workbook' => ['=[Book2.xlsx]Sheet1!A1'],
            'row reference' => ['=SUM(2:3)'],
            // POCOR-9966 review: results that depend on hidden rows or on formulas/sheets, not only cell values
            'SUBTOTAL' => ['=SUBTOTAL(109,$J$2:$J$19)'],
            'AGGREGATE' => ['=AGGREGATE(9,5,$J$2:$J$19)'],
            'FORMULATEXT' => ['=LEN(FORMULATEXT($M$2))'],
            'ISFORMULA' => ['=IF(ISFORMULA($M$2),1,0)'],
            'SHEET' => ['=SHEET()'],
            'SHEETS' => ['=SHEETS()'],
            'lower case' => ['=subtotal(109,$J$2:$J$19)'],
        ];
    }

    public function testSubtotalOverRowsHiddenForOneStudentIsNotReused(): void
    {
        // SUBTOTAL(109) skips hidden rows: same cell values, different hidden rows, different result
        $make = function (string $student, array $hiddenRows): Spreadsheet {
            $ss = $this->workbook($student, self::MARKS, false);
            foreach ($hiddenRows as $row) {
                $ss->getSheet(1)->getRowDimension($row)->setVisible(false);
            }
            $ss->createSheet()->setTitle('Helper')->setCellValue('A1', "=SUBTOTAL(109,'Class And Level'!\$J\$2:\$J\$4)");
            $ss->getSheet(0)->setCellValue('C45', '=Helper!A1');

            return $ss;
        };
        $this->applyCache($make('S001', [])); // 90 + 80 + 70

        $expected = $make('S002', [2])->getSheet(0)->getCell('C45')->getCalculatedValue(); // full calculation
        $pdf = $make('S002', [2]); // row 2 (90) hidden for this student
        $this->applyCache($pdf);

        // never replaced by a stored value: whatever the PDF shows comes from this student's own workbook
        $this->assertSame(DataType::TYPE_FORMULA, $pdf->getSheetByName('Helper')->getCell('A1')->getDataType());
        $this->assertEquals($expected, $pdf->getSheet(0)->getCell('C45')->getCalculatedValue());
    }

    private function cacheDir(): string
    {
        return rtrim(Cache::getConfig(FormulaValueCache::CACHE_CONFIG)['path'], '/\\') . DS;
    }

    public function testExpiredEntriesAreRemoved(): void
    {
        $now = time();
        Cache::write('fresh', ['a' => 1], FormulaValueCache::CACHE_CONFIG);
        Cache::write('old', ['a' => 2], FormulaValueCache::CACHE_CONFIG);
        $dir = $this->cacheDir();
        $prefix = Cache::getConfig(FormulaValueCache::CACHE_CONFIG)['prefix'] ?? 'cake_';
        $oldFile = $dir . $prefix . 'old';
        $this->assertFileExists($oldFile);
        // make 'old' expired: the File engine keeps the expiry time on the first line
        $lines = explode(PHP_EOL, (string)file_get_contents($oldFile), 2);
        file_put_contents($oldFile, ($now - 10) . PHP_EOL . $lines[1]);
        @unlink($dir . '.last_cleanup');

        $removed = FormulaValueCache::removeExpiredEntries($now);

        $this->assertSame(1, $removed);
        $this->assertFileDoesNotExist($oldFile);
        $this->assertSame(['a' => 1], Cache::read('fresh', FormulaValueCache::CACHE_CONFIG));
    }

    public function testCleanupRunsAtMostOncePerHour(): void
    {
        $now = time();
        @unlink($this->cacheDir() . '.last_cleanup');
        Cache::write('x', 1, FormulaValueCache::CACHE_CONFIG);
        FormulaValueCache::removeExpiredEntries($now); // runs, stamps the marker

        $prefix = Cache::getConfig(FormulaValueCache::CACHE_CONFIG)['prefix'] ?? 'cake_';
        $file = $this->cacheDir() . $prefix . 'x';
        $lines = explode(PHP_EOL, (string)file_get_contents($file), 2);
        file_put_contents($file, ($now - 10) . PHP_EOL . $lines[1]);

        $this->assertSame(0, FormulaValueCache::removeExpiredEntries($now + 60), 'within the hour: skipped');
        $this->assertFileExists($file);
        $this->assertSame(1, FormulaValueCache::removeExpiredEntries($now + 3601), 'an hour later: runs again');
        $this->assertFileDoesNotExist($file);
    }

    public function testCleanupLeavesOtherFilesAlone(): void
    {
        $dir = $this->cacheDir();
        @unlink($dir . '.last_cleanup');
        file_put_contents($dir . 'not_a_cache_entry.txt', "1\nkeep me");

        FormulaValueCache::removeExpiredEntries(time());

        $this->assertFileExists($dir . 'not_a_cache_entry.txt');
        unlink($dir . 'not_a_cache_entry.txt');
    }

    public function testFormulaReadingAnUnknownFormulaIsNotReused(): void
    {
        $make = function (string $student): Spreadsheet {
            $ss = $this->workbook($student, self::MARKS, false);
            $ss->getSheet(1)->setCellValue('S2', '=Q1');
            $ss->getSheet(1)->setCellValue('T2', '=INDIRECT("S2")'); // follows the student
            $ss->getSheet(1)->setCellValue('U2', '=T2&"!"'); // reads it: unknown too
            $ss->getSheet(0)->setCellValue('C40', "='Class And Level'!U2");

            return $ss;
        };
        $this->applyCache($make('S001'));

        $pdf = $make('S002');
        $this->applyCache($pdf);

        $this->assertSame(DataType::TYPE_FORMULA, $pdf->getSheet(1)->getCell('U2')->getDataType());
        $this->assertSame('S002!', $pdf->getSheet(0)->getCell('C40')->getCalculatedValue());
    }

    public function testSheetsThePdfDoesNotNeedAreLeftAlone(): void
    {
        $make = function (string $student): Spreadsheet {
            $ss = $this->workbook($student, self::MARKS, false);
            $notes = $ss->createSheet()->setTitle('Notes');
            $notes->setCellValue('A1', 5);
            $notes->setCellValue('B1', '=A1*2');

            return $ss;
        };
        $this->applyCache($make('S001'));

        $pdf = $make('S002');
        $this->applyCache($pdf);

        $this->assertSame(DataType::TYPE_FORMULA, $pdf->getSheetByName('Notes')->getCell('B1')->getDataType());
    }

    public function testAllPrintedSheetsAreConsidered(): void
    {
        $ss = $this->workbook('S001', self::MARKS, false);
        (new FormulaValueCache($ss))->apply(2, 'report_card_95', 0.0); // both sheets printed

        $pdf = $this->workbook('S002', self::MARKS, false);
        $expected = $this->results($this->workbook('S002', self::MARKS, false));
        $stats = (new FormulaValueCache($pdf))->apply(2, 'report_card_95', 0.0);

        $this->assertGreaterThan(0, $stats['hits']);
        $this->assertEquals($expected, $this->results($pdf));
    }

    /**
     * A workbook whose printed sheet shows Helper!A1, a formula of a non-printed sheet (only those are cached),
     * reading the Data sheet where B2, C2, D2 = 1, $middle, 3.
     */
    private function helperWorkbook(string $student, int $middle, string $helperFormula): Spreadsheet
    {
        $ss = $this->workbook($student, self::MARKS, false);
        $ss->createSheet()->setTitle('Data')->fromArray([1, $middle, 3], null, 'B2');
        $ss->createSheet()->setTitle('Helper')->setCellValue('A1', $helperFormula);
        $ss->getSheet(0)->setCellValue('C41', '=Helper!A1');

        return $ss;
    }

    public function testHelperFormulaIsReusedWhenItsInputsAreUnchanged(): void
    {
        $this->applyCache($this->helperWorkbook('S001', 2, '=SUM(Data!B2:D2)'));

        $pdf = $this->helperWorkbook('S002', 2, '=SUM(Data!B2:D2)');
        $stats = $this->applyCache($pdf);

        $this->assertGreaterThan(0, $stats['hits']);
        $this->assertSame(DataType::TYPE_NUMERIC, $pdf->getSheetByName('Helper')->getCell('A1')->getDataType());
        $this->assertEquals(6, $pdf->getSheet(0)->getCell('C41')->getCalculatedValue());
    }

    public function testColumnsInsideARangeAreInputs(): void
    {
        $this->applyCache($this->helperWorkbook('S001', 2, '=SUM(Data!B2:D2)'));

        $pdf = $this->helperWorkbook('S002', 20, '=SUM(Data!B2:D2)'); // only the middle column C changes
        $this->applyCache($pdf);

        $this->assertEquals(24, $pdf->getSheet(0)->getCell('C41')->getCalculatedValue());
    }

    public function testColumnsAnOffsetMovesToAreInputs(): void
    {
        // OFFSET(B2, 0, 1, 1, 1) reads C2 although the formula names only column B
        $this->applyCache($this->helperWorkbook('S001', 2, '=SUM(OFFSET(Data!$B$2,0,1,1,1))'));

        $pdf = $this->helperWorkbook('S002', 20, '=SUM(OFFSET(Data!$B$2,0,1,1,1))');
        $this->applyCache($pdf);

        $this->assertEquals(20, $pdf->getSheet(0)->getCell('C41')->getCalculatedValue());
    }

    public function testColumnsAWideOffsetCoversAreInputs(): void
    {
        // OFFSET(B2, 0, 0, 1, 3) reads B2:D2
        $this->applyCache($this->helperWorkbook('S001', 2, '=SUM(OFFSET(Data!$B$2,0,0,1,3))'));

        $pdf = $this->helperWorkbook('S002', 20, '=SUM(OFFSET(Data!$B$2,0,0,1,3))');
        $this->applyCache($pdf);

        $this->assertEquals(24, $pdf->getSheet(0)->getCell('C41')->getCalculatedValue());
    }

    public function testQuotedSheetNamesAreRead(): void
    {
        $make = function (string $student, int $value): Spreadsheet {
            $ss = $this->workbook($student, self::MARKS, false);
            $ss->createSheet()->setTitle("Teacher's Data")->setCellValue('A1', $value);
            $ss->createSheet()->setTitle('Helper')->setCellValue('A1', "='Teacher''s Data'!A1*2");
            $ss->getSheet(0)->setCellValue('C43', '=Helper!A1');

            return $ss;
        };
        $this->applyCache($make('S001', 5));

        $same = $make('S002', 5);
        $this->applyCache($same);
        $this->assertSame(DataType::TYPE_NUMERIC, $same->getSheetByName('Helper')->getCell('A1')->getDataType(),
            "'Teacher''s Data' is read, so Helper!A1 is reused");
        $this->assertEquals(10, $same->getSheet(0)->getCell('C43')->getCalculatedValue());

        $pdf = $make('S002', 7);
        $this->applyCache($pdf);

        $this->assertEquals(14, $pdf->getSheet(0)->getCell('C43')->getCalculatedValue());
    }

    public function testOffsetOnAQuotedSheetNameIsRead(): void
    {
        $make = function (string $student, int $value): Spreadsheet {
            $ss = $this->workbook($student, self::MARKS, false);
            $ss->createSheet()->setTitle("Teacher's Data")->fromArray([1, $value], null, 'A1');
            $ss->createSheet()->setTitle('Helper')->setCellValue('A1', "=SUM(OFFSET('Teacher''s Data'!\$A\$1,0,1,1,1))");
            $ss->getSheet(0)->setCellValue('C43', '=Helper!A1');

            return $ss;
        };
        $this->applyCache($make('S001', 5));

        $same = $make('S002', 5);
        $this->applyCache($same);
        $this->assertSame(DataType::TYPE_NUMERIC, $same->getSheetByName('Helper')->getCell('A1')->getDataType());
        $this->assertEquals(5, $same->getSheet(0)->getCell('C43')->getCalculatedValue());

        $changed = $make('S002', 7); // B1, the column OFFSET moves to, changes
        $this->applyCache($changed);
        $this->assertEquals(7, $changed->getSheet(0)->getCell('C43')->getCalculatedValue());
    }

    public function testEditedTemplateFormulaIsNotReused(): void
    {
        // same inputs, but the template's formula was changed between runs
        $this->applyCache($this->helperWorkbook('S001', 2, '=SUM(Data!B2:D2)'));

        $pdf = $this->helperWorkbook('S002', 2, '=SUM(Data!B2:D2)*10');
        $this->applyCache($pdf);

        $this->assertEquals(60, $pdf->getSheet(0)->getCell('C41')->getCalculatedValue());
    }

    public function testErrorValuesAreReusedAsErrors(): void
    {
        $make = function (string $student): Spreadsheet {
            $ss = $this->workbook($student, self::MARKS, false);
            $ss->getSheet(1)->setCellValue('S2', '=1/0');
            $ss->getSheet(1)->setCellValue('S3', '=IFERROR(S2,"none")');
            $ss->getSheet(0)->setCellValue('C44', "='Class And Level'!S3");

            return $ss;
        };
        $this->applyCache($make('S001'));

        $pdf = $make('S002');
        $stats = $this->applyCache($pdf);

        $this->assertGreaterThan(0, $stats['hits']);
        $this->assertSame(DataType::TYPE_ERROR, $pdf->getSheet(1)->getCell('S2')->getDataType());
        $this->assertSame('#DIV/0!', $pdf->getSheet(1)->getCell('S2')->getValue());
        $this->assertSame('none', $pdf->getSheet(0)->getCell('C44')->getCalculatedValue());
    }

    public function testEmptyTextResultsStayText(): void
    {
        // M rows without a mark are "" (text), not empty: COUNT() and ISNUMBER() must still see them the same way
        $this->applyCache($this->workbook('S001'));

        $pdf = $this->workbook('S002');
        $this->applyCache($pdf);

        $emptyRow = count(self::MARKS) * 3 + 2;
        $this->assertSame('', $pdf->getSheet(1)->getCell("M$emptyRow")->getValue());
        $this->assertSame(DataType::TYPE_STRING, $pdf->getSheet(1)->getCell("M$emptyRow")->getDataType());
        $this->assertEquals(18, $pdf->getSheet(0)->getCell('C34')->getCalculatedValue(), 'COUNT of M: 18 numbers');
    }

    public function testWorkbookWithoutFormulasIsUnchanged(): void
    {
        $ss = new Spreadsheet();
        $ss->getActiveSheet()->setCellValue('A1', 'text');

        $stats = (new FormulaValueCache($ss))->apply(1, 'report_card_1', 0.0);

        $this->assertSame(['hits' => 0, 'stored' => 0, 'cells' => 0], $stats);
        $this->assertSame('text', $ss->getActiveSheet()->getCell('A1')->getValue());
    }
}

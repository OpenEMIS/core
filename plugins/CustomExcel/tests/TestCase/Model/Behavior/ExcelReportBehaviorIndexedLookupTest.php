<?php
declare(strict_types=1);

namespace CustomExcel\Test\TestCase\Model\Behavior;

use Cake\Utility\Hash;
use CustomExcel\Model\Behavior\ExcelReportBehavior;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

/**
 * POCOR-9965/9966: the indexed "match" lookup (ExcelReportBehavior::extractVarSafe with 'indexedMatchLookup')
 * must give exactly what Hash::extract() gives on all rows.
 */
class ExcelReportBehaviorIndexedLookupTest extends TestCase
{
    private ExcelReportBehavior $behavior;
    private ReflectionClass $class;

    protected function setUp(): void
    {
        parent::setUp();
        $this->class = new ReflectionClass(ExcelReportBehavior::class);
        $this->behavior = $this->class->newInstanceWithoutConstructor(); // no table needed for these methods
        $this->setProperty('_config', ['indexedMatchLookup' => true]);
    }

    private function setProperty(string $name, $value): void
    {
        $property = $this->class->getProperty($name);
        $property->setAccessible(true);
        $property->setValue($this->behavior, $value);
    }

    private function extract(array $vars, string $path)
    {
        $this->setProperty('extractIndex', []); // as at the start of each render (generateExcel)
        $method = $this->class->getMethod('extractVarSafe');
        $method->setAccessible(true);

        return $method->invoke($this->behavior, $vars, $path);
    }

    private function candidates(array $vars, string $path): ?array
    {
        $method = $this->class->getMethod('extractCandidates');
        $method->setAccessible(true);

        return $method->invoke($this->behavior, $vars, $path);
    }

    /** What extractVarSafe() returned before the index: Hash::extract on all rows, [] when nothing matches. */
    private function expected(array $vars, string $path)
    {
        $result = Hash::extract($vars, $path);

        return !empty($result) ? $result : [];
    }

    public function testRankingRowsAreFoundById(): void
    {
        $rows = [];
        for ($i = 0; $i < 500; $i++) {
            $rows[] = ['id' => $i, 'student_openemis_no' => 'S' . $i, 'total_mark' => $i % 101];
        }
        $vars = ['ClassAndLevelRanking' => $rows];

        foreach ([0, 1, 250, 499, 500] as $id) {
            $path = "ClassAndLevelRanking.{n}[id=$id].total_mark";
            $this->assertSame($this->expected($vars, $path), $this->extract($vars, $path), $path);
        }
        $this->assertSame([], $this->extract($vars, 'ClassAndLevelRanking.{n}[id=500].total_mark'));
        $this->assertSame([7], $this->extract($vars, 'ClassAndLevelRanking.{n}[id=7].total_mark'));
    }

    /**
     * Values PHP's loose == treats as equal, as Hash::extract does.
     *
     * @dataProvider looseValues
     */
    public function testSameResultAsHashExtract(array $ids, string $wanted): void
    {
        $rows = [];
        foreach ($ids as $i => $id) {
            $rows[] = ['id' => $id, 'v' => $i, 'big' => $i > 2];
        }
        $rows[] = ['v' => 'no id'];
        $vars = ['R' => $rows, 'Other' => [['id' => $wanted, 'v' => 'other']]];

        foreach (["R.{n}[id=$wanted].v", "R.{n}[id=$wanted][big=1].v", "R.{n}[id=$wanted]"] as $path) {
            $this->assertSame($this->expected($vars, $path), $this->extract($vars, $path), $path);
        }
    }

    public static function looseValues(): array
    {
        $ids = [1, '1', '01', '1.0', 1.0, 2, '2', 'abc', 'ABC', '', null, ' 1', '1 ', '1e0', 10, 0, '0'];

        return [
            'int' => [$ids, '1'],
            'leading zero' => [$ids, '01'],
            'decimal' => [$ids, '1.0'],
            'exponent' => [$ids, '1e0'],
            'zero' => [$ids, '0'],
            'text' => [$ids, 'abc'],
            'text case' => [$ids, 'ABC'],
            'ten' => [$ids, '10'],
            'not there' => [$ids, '99'],
        ];
    }

    public function testRandomRowsGiveTheSameResult(): void
    {
        mt_srand(9966);
        $values = [1, 2, '2', '02', '2.0', 2.0, 'abc', '', null, ' 2', '2 ', '1e1', 10, 'ABC', 0, '0', 7.5, '7.50'];
        for ($t = 0; $t < 200; $t++) {
            $rows = [];
            for ($i = 0; $i < 25; $i++) {
                $row = ['name' => "n$i", 'total' => mt_rand(0, 100)];
                if (mt_rand(0, 9) > 0) {
                    $row['id'] = $values[array_rand($values)];
                }
                $rows[] = $row;
            }
            if ($t % 5 === 0) {
                $rows['text-key'] = ['id' => 2, 'total' => 999]; // {n} skips non-numeric keys
            }
            $vars = ['R' => $rows];
            foreach (['1', '2', '02', '2.0', 'abc', 'ABC', '0', '1e1', '10', '7.5', ' 2'] as $q) {
                foreach (["R.{n}[id=$q].total", "R.{n}[id=$q][total>50].name"] as $path) {
                    $this->assertSame($this->expected($vars, $path), $this->extract($vars, $path), "round $t: $path");
                }
            }
        }
    }

    public function testBooleanValuesFallBackToFullSearch(): void
    {
        $vars = ['R' => [['id' => true, 'v' => 'a'], ['id' => 1, 'v' => 'b'], ['id' => false, 'v' => 'c']]];

        $this->assertNull($this->candidates($vars, 'R.{n}[id=1].v'));
        $this->assertSame($this->expected($vars, 'R.{n}[id=1].v'), $this->extract($vars, 'R.{n}[id=1].v'));
    }

    /** @dataProvider pathsNotIndexed */
    public function testOtherPathsUseTheFullSearch(string $path): void
    {
        $vars = ['R' => [['id' => 1, 'v' => 'a', 'name' => 'x y'], ['id' => 2, 'v' => 'b', 'name' => 'z']]];

        $this->assertNull($this->candidates($vars, $path));
        $this->assertSame($this->expected($vars, $path), $this->extract($vars, $path));
    }

    public static function pathsNotIndexed(): array
    {
        return [
            'not equal' => ['R.{n}[id!=1].v'],
            'greater' => ['R.{n}[id>1].v'],
            'greater or equal' => ['R.{n}[id>=1].v'],
            'regex' => ['R.{n}[name=/^x/].v'],
            'presence' => ['R.{n}[id].v'],
            'plain path' => ['R.0.v'],
            'no {n}' => ['R.{s}[id=1].v'],
            'unknown prefix' => ['Missing.{n}[id=1].v'],
        ];
    }

    public function testIndexIsRebuiltWhenTheRowsChange(): void
    {
        $method = $this->class->getMethod('extractVarSafe');
        $method->setAccessible(true);
        $this->setProperty('extractIndex', []);

        $first = ['R' => [['id' => 1, 'v' => 'a']]];
        $this->assertSame(['a'], $method->invoke($this->behavior, $first, 'R.{n}[id=1].v'));

        // same render, more rows (count is part of the index key)
        $second = ['R' => [['id' => 1, 'v' => 'a'], ['id' => 1, 'v' => 'b']]];
        $this->assertSame(['a', 'b'], $method->invoke($this->behavior, $second, 'R.{n}[id=1].v'));
    }

    public function testSwitchedOffUsesTheFullSearch(): void
    {
        $this->setProperty('_config', ['indexedMatchLookup' => false]);
        $vars = ['R' => [['id' => 1, 'v' => 'a'], ['id' => '1', 'v' => 'b']]];

        $this->assertSame(['a', 'b'], $this->extract($vars, 'R.{n}[id=1].v'));
    }
}

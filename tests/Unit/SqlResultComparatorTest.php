<?php

namespace Tests\Unit;

use App\DTO\SandboxExecutionResult;
use App\Services\Sql\SqlResultComparator;
use PHPUnit\Framework\TestCase;

class SqlResultComparatorTest extends TestCase
{
    private SqlResultComparator $comparator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->comparator = new SqlResultComparator;
    }

    public function test_numeric_normalization_matches_int_float_and_decimal_strings(): void
    {
        $expected = $this->makeResult(['name', 'total', 'avg_rating'], [
            ['Andi', 150000, 4.5],
            ['Budi', 0, -12.3456],
        ]);
        $actual = $this->makeResult(['name', 'total', 'avg_rating'], [
            ['Andi', '150000.00', '4.5000'],
            ['Budi', '0.00', '-12.34564'],
        ]);

        $comparison = $this->comparator->compare($expected, $actual);

        $this->assertTrue($comparison->passed);
        $this->assertSame('passed', $comparison->feedbackCode);
    }

    public function test_numeric_mismatch_outside_tolerance_fails(): void
    {
        $expected = $this->makeResult(['avg_rating'], [[4.5]]);
        $actual = $this->makeResult(['avg_rating'], [[4.51]]);

        $comparison = $this->comparator->compare($expected, $actual);

        $this->assertFalse($comparison->passed);
        $this->assertSame('row_values', $comparison->feedbackCode);
    }

    public function test_strings_are_compared_strictly(): void
    {
        $expected = $this->makeResult(['city'], [['JAKARTA']]);
        $actual = $this->makeResult(['city'], [['jakarta']]);

        $comparison = $this->comparator->compare($expected, $actual);

        $this->assertFalse($comparison->passed);
        $this->assertSame('row_values', $comparison->feedbackCode);
    }

    public function test_null_handling_distinguishes_null_from_empty_string_and_zero(): void
    {
        $expected = $this->makeResult(['name', 'city'], [
            ['Nadia', null],
            ['Andi', 'Jakarta'],
        ]);
        $actualMatching = $this->makeResult(['name', 'city'], [
            ['Andi', 'Jakarta'],
            ['Nadia', null],
        ]);
        $actualEmptyString = $this->makeResult(['name', 'city'], [
            ['Nadia', ''],
            ['Andi', 'Jakarta'],
        ]);
        $actualZero = $this->makeResult(['name', 'city'], [
            ['Nadia', 0],
            ['Andi', 'Jakarta'],
        ]);

        $this->assertTrue($this->comparator->compare($expected, $actualMatching, orderSensitive: false)->passed);
        $this->assertSame('row_values', $this->comparator->compare($expected, $actualEmptyString)->feedbackCode);
        $this->assertSame('row_values', $this->comparator->compare($expected, $actualZero)->feedbackCode);
    }

    public function test_order_sensitive_false_ignores_row_order(): void
    {
        $expected = $this->makeResult(['id', 'name'], [
            [1, 'Andi'],
            [2, 'Budi'],
            [3, 'Citra'],
        ]);
        $actual = $this->makeResult(['id', 'name'], [
            [3, 'Citra'],
            [1, 'Andi'],
            [2, 'Budi'],
        ]);

        $comparison = $this->comparator->compare($expected, $actual, orderSensitive: false);

        $this->assertTrue($comparison->passed);
    }

    public function test_order_sensitive_true_returns_row_order_when_values_match_in_wrong_order(): void
    {
        $expected = $this->makeResult(['name', 'price'], [
            ['A', 100],
            ['B', 200],
        ]);
        $actual = $this->makeResult(['name', 'price'], [
            ['B', 200],
            ['A', 100],
        ]);

        $comparison = $this->comparator->compare($expected, $actual, orderSensitive: true);

        $this->assertFalse($comparison->passed);
        $this->assertSame('row_order', $comparison->feedbackCode);
    }

    public function test_order_sensitive_true_returns_row_values_when_values_differ(): void
    {
        $expected = $this->makeResult(['name', 'price'], [
            ['A', 100],
            ['B', 200],
        ]);
        $actual = $this->makeResult(['name', 'price'], [
            ['A', 100],
            ['C', 300],
        ]);

        $comparison = $this->comparator->compare($expected, $actual, orderSensitive: true);

        $this->assertFalse($comparison->passed);
        $this->assertSame('row_values', $comparison->feedbackCode);
    }

    public function test_column_names_strict_checks_aliases_case_insensitively(): void
    {
        $expected = $this->makeResult(['nama_produk', 'harga'], [['Mouse', 320000]]);
        $actualSameCaseInsensitive = $this->makeResult(['NAMA_PRODUK', 'Harga'], [['Mouse', 320000]]);
        $actualDifferentAlias = $this->makeResult(['name', 'price'], [['Mouse', 320000]]);

        $this->assertTrue($this->comparator->compare($expected, $actualSameCaseInsensitive, columnNamesStrict: true)->passed);
        $this->assertTrue($this->comparator->compare($expected, $actualDifferentAlias, columnNamesStrict: false)->passed);

        $strictFailure = $this->comparator->compare($expected, $actualDifferentAlias, columnNamesStrict: true);
        $this->assertFalse($strictFailure->passed);
        $this->assertSame('column_names', $strictFailure->feedbackCode);
    }

    public function test_column_count_and_row_count_mismatch_codes(): void
    {
        $expected = $this->makeResult(['id', 'name'], [[1, 'Andi'], [2, 'Budi']]);
        $wrongColCount = $this->makeResult(['id'], [[1], [2]]);
        $wrongRowCount = $this->makeResult(['id', 'name'], [[1, 'Andi']]);

        $this->assertSame('column_count', $this->comparator->compare($expected, $wrongColCount)->feedbackCode);
        $this->assertSame('row_count', $this->comparator->compare($expected, $wrongRowCount)->feedbackCode);
    }

    /**
     * @param  list<string>  $columns
     * @param  list<list<mixed>>  $rows
     */
    private function makeResult(array $columns, array $rows): SandboxExecutionResult
    {
        return new SandboxExecutionResult(
            ok: true,
            mode: 'read',
            columns: $columns,
            rows: $rows,
            rowCount: count($rows),
        );
    }
}

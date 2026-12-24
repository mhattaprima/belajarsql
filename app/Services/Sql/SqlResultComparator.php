<?php

namespace App\Services\Sql;

use App\Contracts\ResultComparatorInterface;
use App\DTO\ComparisonResult;
use App\DTO\SandboxExecutionResult;

class SqlResultComparator implements ResultComparatorInterface
{
    private const FLOAT_TOLERANCE = 1e-4;

    public function compare(
        SandboxExecutionResult $expected,
        SandboxExecutionResult $actual,
        bool $orderSensitive = false,
        bool $columnNamesStrict = false,
    ): ComparisonResult {
        $expectedColCount = count($expected->columns);
        $actualColCount = count($actual->columns);

        if ($expectedColCount !== $actualColCount) {
            return ComparisonResult::fail(
                'column_count',
                "Jumlah kolom belum sesuai: diharapkan {$expectedColCount} kolom, tetapi query kamu menghasilkan {$actualColCount} kolom."
            );
        }

        if ($columnNamesStrict) {
            $expectedCols = array_map(static fn (string $col): string => strtolower(trim($col)), $expected->columns);
            $actualCols = array_map(static fn (string $col): string => strtolower(trim($col)), $actual->columns);

            if ($expectedCols !== $actualCols) {
                $expList = implode(', ', $expected->columns);
                $actList = implode(', ', $actual->columns);

                return ComparisonResult::fail(
                    'column_names',
                    "Nama kolom belum sesuai. Diharapkan: [{$expList}], hasil kamu: [{$actList}]. Gunakan alias AS yang sesuai."
                );
            }
        }

        $expectedRowCount = count($expected->rows);
        $actualRowCount = count($actual->rows);

        if ($expectedRowCount !== $actualRowCount) {
            return ComparisonResult::fail(
                'row_count',
                "Jumlah baris belum sesuai: diharapkan {$expectedRowCount} baris, tetapi query kamu menghasilkan {$actualRowCount} baris."
            );
        }

        $expectedNormalized = array_map(fn (array $row): array => $this->normalizeRow($row), $expected->rows);
        $actualNormalized = array_map(fn (array $row): array => $this->normalizeRow($row), $actual->rows);

        if ($orderSensitive) {
            if ($this->rowsMatchInOrder($expectedNormalized, $actualNormalized)) {
                return ComparisonResult::pass();
            }

            $expectedSorted = $this->sortRowsCanonically($expectedNormalized);
            $actualSorted = $this->sortRowsCanonically($actualNormalized);

            if ($this->rowsMatchInOrder($expectedSorted, $actualSorted)) {
                return ComparisonResult::fail(
                    'row_order',
                    'Data baris sudah benar, tetapi urutan baris belum sesuai. Periksa klausa ORDER BY kamu.'
                );
            }

            return ComparisonResult::fail(
                'row_values',
                'Isi data belum sesuai dengan hasil yang diharapkan. Periksa kondisi WHERE, JOIN, atau ekspresi kolom kamu.'
            );
        }

        $expectedSorted = $this->sortRowsCanonically($expectedNormalized);
        $actualSorted = $this->sortRowsCanonically($actualNormalized);

        if ($this->rowsMatchInOrder($expectedSorted, $actualSorted)) {
            return ComparisonResult::pass();
        }

        return ComparisonResult::fail(
            'row_values',
            'Isi data belum sesuai dengan hasil yang diharapkan. Periksa kondisi WHERE, JOIN, atau ekspresi kolom kamu.'
        );
    }

    /**
     * @param  list<mixed>  $row
     * @return list<array{type: string, value: mixed}>
     */
    private function normalizeRow(array $row): array
    {
        return array_map(fn (mixed $cell): array => $this->normalizeCell($cell), $row);
    }

    /**
     * @return array{type: string, value: mixed}
     */
    private function normalizeCell(mixed $value): array
    {
        if ($value === null) {
            return ['type' => 'null', 'value' => null];
        }

        if (is_int($value) || is_float($value)) {
            return ['type' => 'number', 'value' => (float) $value];
        }

        if (is_bool($value)) {
            return ['type' => 'number', 'value' => $value ? 1.0 : 0.0];
        }

        $stringValue = (string) $value;
        $trimmed = trim($stringValue);

        if ($trimmed === $stringValue && preg_match('/^-?(?:0|[1-9]\d*)(?:\.\d+)?$/', $trimmed) === 1) {
            return ['type' => 'number', 'value' => (float) $trimmed];
        }

        return ['type' => 'string', 'value' => $stringValue];
    }

    /**
     * @param  list<list<array{type: string, value: mixed}>>  $expected
     * @param  list<list<array{type: string, value: mixed}>>  $actual
     */
    private function rowsMatchInOrder(array $expected, array $actual): bool
    {
        $rowCount = count($expected);
        for ($r = 0; $r < $rowCount; $r++) {
            $colCount = count($expected[$r]);
            for ($c = 0; $c < $colCount; $c++) {
                if (! $this->cellsEqual($expected[$r][$c], $actual[$r][$c])) {
                    return false;
                }
            }
        }

        return true;
    }

    /**
     * @param  array{type: string, value: mixed}  $a
     * @param  array{type: string, value: mixed}  $b
     */
    private function cellsEqual(array $a, array $b): bool
    {
        if ($a['type'] !== $b['type']) {
            return false;
        }

        return match ($a['type']) {
            'null' => true,
            'number' => abs((float) $a['value'] - (float) $b['value']) <= self::FLOAT_TOLERANCE,
            default => (string) $a['value'] === (string) $b['value'],
        };
    }

    /**
     * @param  list<list<array{type: string, value: mixed}>>  $rows
     * @return list<list<array{type: string, value: mixed}>>
     */
    private function sortRowsCanonically(array $rows): array
    {
        usort($rows, function (array $rowA, array $rowB): int {
            $colCount = min(count($rowA), count($rowB));

            for ($i = 0; $i < $colCount; $i++) {
                $cmp = $this->compareCellsForSort($rowA[$i], $rowB[$i]);
                if ($cmp !== 0) {
                    return $cmp;
                }
            }

            return count($rowA) <=> count($rowB);
        });

        return $rows;
    }

    /**
     * @param  array{type: string, value: mixed}  $a
     * @param  array{type: string, value: mixed}  $b
     */
    private function compareCellsForSort(array $a, array $b): int
    {
        $typeOrder = ['null' => 0, 'number' => 1, 'string' => 2];

        if ($a['type'] !== $b['type']) {
            return ($typeOrder[$a['type']] ?? 9) <=> ($typeOrder[$b['type']] ?? 9);
        }

        return match ($a['type']) {
            'null' => 0,
            'number' => round((float) $a['value'], 4) <=> round((float) $b['value'], 4),
            default => strcmp((string) $a['value'], (string) $b['value']),
        };
    }
}

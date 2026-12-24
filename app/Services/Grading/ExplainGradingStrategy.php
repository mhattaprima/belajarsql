<?php

namespace App\Services\Grading;

use App\Contracts\GradingStrategyInterface;
use App\Contracts\ResultComparatorInterface;
use App\Contracts\SandboxExecutorInterface;
use App\Contracts\SqlGuardInterface;
use App\DTO\GradingResult;
use App\DTO\SandboxExecutionResult;
use App\Models\Exercise;
use App\Services\Sql\MarkdownRendererService;

class ExplainGradingStrategy implements GradingStrategyInterface
{
    public function __construct(
        private readonly SqlGuardInterface $guard,
        private readonly SandboxExecutorInterface $executor,
        private readonly ResultComparatorInterface $comparator,
        private readonly MarkdownRendererService $markdown,
    ) {}

    public function supports(string $type): bool
    {
        return $type === 'explain';
    }

    public function grade(Exercise $exercise, ?string $submittedSql, ?string $selectedOption = null): GradingResult
    {
        $guardResult = $this->guard->inspect((string) ($submittedSql ?? ''), 'explain');

        if (! $guardResult->valid || $guardResult->normalizedSql === null) {
            $message = $guardResult->errorMessage ?? 'Query tidak lolos pemeriksaan keamanan.';

            return new GradingResult(
                passed: false,
                feedbackCode: 'guard',
                message: $message,
                execution: SandboxExecutionResult::failed('explain', 'guard', $message),
            );
        }

        $actual = $this->executor->executeExplain($guardResult->normalizedSql);
        if (! $actual->ok) {
            return new GradingResult(
                passed: false,
                feedbackCode: $actual->errorType ?? 'runtime',
                message: $actual->errorMessage ?? 'Query gagal dijalankan.',
                execution: $actual,
            );
        }

        $expected = $this->executor->executeRead((string) $exercise->solution_sql);
        if (! $expected->ok) {
            return new GradingResult(
                passed: false,
                feedbackCode: 'grader_error',
                message: 'Terjadi kendala internal saat memverifikasi kunci jawaban.',
                execution: $actual,
            );
        }

        $comparison = $this->comparator->compare(
            expected: $expected,
            actual: $actual,
            orderSensitive: $exercise->order_sensitive,
            columnNamesStrict: $exercise->column_names_strict,
        );

        if (! $comparison->passed) {
            return new GradingResult(
                passed: false,
                feedbackCode: $comparison->feedbackCode,
                message: $comparison->message,
                execution: $actual,
            );
        }

        $explainFailure = $this->evaluateExplainRules(
            explainRows: $actual->explainRows ?? [],
            rules: is_array($exercise->grading_rules_json) ? $exercise->grading_rules_json : [],
        );

        if ($explainFailure !== null) {
            return new GradingResult(
                passed: false,
                feedbackCode: 'explain_plan',
                message: $explainFailure,
                execution: $actual,
            );
        }

        return new GradingResult(
            passed: true,
            feedbackCode: 'passed',
            message: 'Luar biasa! Hasil query tepat dan rencana eksekusi EXPLAIN berhasil memanfaatkan index secara optimal.',
            execution: $actual,
            explanationHtml: $this->markdown->render($exercise->explanation_markdown),
            solutionSql: $exercise->solution_sql,
        );
    }

    /**
     * @param  list<array<string, mixed>>  $explainRows
     * @param  array<string, mixed>  $rules
     */
    private function evaluateExplainRules(array $explainRows, array $rules): ?string
    {
        if ($explainRows === []) {
            return 'Rencana eksekusi EXPLAIN tidak tersedia untuk query ini.';
        }

        $rowsToCheck = $explainRows;
        $targetTable = isset($rules['target_table']) && is_string($rules['target_table'])
            ? strtolower(trim($rules['target_table']))
            : null;

        if ($targetTable !== null && $targetTable !== '') {
            $filtered = array_values(array_filter(
                $explainRows,
                static fn (array $row): bool => strtolower((string) ($row['table'] ?? '')) === $targetTable,
            ));

            if ($filtered === []) {
                return "Query harus mengakses tabel '{$targetTable}' agar rencana eksekusi dapat diverifikasi.";
            }

            $rowsToCheck = $filtered;
        }

        $forbiddenTypes = isset($rules['forbidden_types']) && is_array($rules['forbidden_types'])
            ? array_map(static fn (mixed $t): string => strtoupper((string) $t), $rules['forbidden_types'])
            : [];

        if ($forbiddenTypes !== []) {
            foreach ($rowsToCheck as $row) {
                $type = strtoupper((string) ($row['type'] ?? ''));
                if ($type !== '' && in_array($type, $forbiddenTypes, true)) {
                    return "Hasil data sudah benar, tetapi rencana eksekusi EXPLAIN masih menggunakan tipe akses '{$type}' (full table scan). Optimalkan klausa WHERE agar MySQL memanfaatkan index.";
                }
            }
        }

        $requiredKey = isset($rules['required_key']) && is_string($rules['required_key'])
            ? trim($rules['required_key'])
            : null;

        if ($requiredKey !== null && $requiredKey !== '') {
            $usedKeys = [];
            $matchedKey = false;

            foreach ($rowsToCheck as $row) {
                $key = isset($row['key']) ? trim((string) $row['key']) : '';
                if ($key !== '') {
                    $usedKeys[] = $key;
                }
                if (strtolower($key) === strtolower($requiredKey)) {
                    $matchedKey = true;
                }
            }

            if (! $matchedKey) {
                $usedLabel = $usedKeys === [] ? 'NULL (tanpa index)' : implode(', ', array_unique($usedKeys));

                return "Hasil data sudah benar, tetapi MySQL belum menggunakan index '{$requiredKey}' (key saat ini: {$usedLabel}). Hindari membungkus kolom ber-index dengan fungsi pada klausa WHERE.";
            }
        }

        $allowedTypes = isset($rules['allowed_types']) && is_array($rules['allowed_types'])
            ? array_map(static fn (mixed $t): string => strtoupper((string) $t), $rules['allowed_types'])
            : [];

        if ($allowedTypes !== []) {
            $matchedAllowed = false;
            foreach ($rowsToCheck as $row) {
                $type = strtoupper((string) ($row['type'] ?? ''));
                if ($type !== '' && in_array($type, $allowedTypes, true)) {
                    $matchedAllowed = true;
                    break;
                }
            }

            if (! $matchedAllowed) {
                return 'Hasil data sudah benar, tetapi tipe akses EXPLAIN belum memenuhi kriteria optimasi index.';
            }
        }

        return null;
    }
}

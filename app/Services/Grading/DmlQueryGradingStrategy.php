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

class DmlQueryGradingStrategy implements GradingStrategyInterface
{
    public function __construct(
        private readonly SqlGuardInterface $guard,
        private readonly SandboxExecutorInterface $executor,
        private readonly ResultComparatorInterface $comparator,
        private readonly MarkdownRendererService $markdown,
    ) {}

    public function supports(string $type): bool
    {
        return $type === 'dml';
    }

    public function grade(Exercise $exercise, ?string $submittedSql, ?string $selectedOption = null): GradingResult
    {
        $guardResult = $this->guard->inspect((string) ($submittedSql ?? ''), 'dml');

        if (! $guardResult->valid || $guardResult->normalizedSql === null) {
            $message = $guardResult->errorMessage ?? 'Perintah DML tidak lolos pemeriksaan keamanan.';

            return new GradingResult(
                passed: false,
                feedbackCode: 'guard',
                message: $message,
                execution: SandboxExecutionResult::failed('dml', 'guard', $message),
            );
        }

        $actual = $this->executor->executeDml(
            dmlSql: $guardResult->normalizedSql,
            verificationSql: $exercise->verification_sql,
        );

        if (! $actual->ok) {
            return new GradingResult(
                passed: false,
                feedbackCode: $actual->errorType ?? 'runtime',
                message: $actual->errorMessage ?? 'Perintah DML gagal dijalankan.',
                execution: $actual,
            );
        }

        $expected = $this->executor->executeDml(
            dmlSql: (string) $exercise->solution_sql,
            verificationSql: $exercise->verification_sql,
        );

        if (! $expected->ok) {
            return new GradingResult(
                passed: false,
                feedbackCode: 'grader_error',
                message: 'Terjadi kendala internal saat memverifikasi kunci jawaban DML.',
                execution: $actual,
            );
        }

        if ($expected->affectedRows !== $actual->affectedRows) {
            return new GradingResult(
                passed: false,
                feedbackCode: 'affected_rows',
                message: "Jumlah baris yang berubah belum sesuai: diharapkan {$expected->affectedRows} baris terpengaruh, tetapi query kamu mempengaruhi {$actual->affectedRows} baris.",
                execution: $actual,
            );
        }

        if ($exercise->verification_sql !== null && trim($exercise->verification_sql) !== '') {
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
        }

        return new GradingResult(
            passed: true,
            feedbackCode: 'passed',
            message: 'Tepat! Perubahan data berhasil diverifikasi dengan aman di dalam transaksi sandbox (otomatis di-rollback).',
            execution: $actual,
            explanationHtml: $this->markdown->render($exercise->explanation_markdown),
            solutionSql: $exercise->solution_sql,
        );
    }
}

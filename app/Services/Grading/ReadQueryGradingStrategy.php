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

class ReadQueryGradingStrategy implements GradingStrategyInterface
{
    public function __construct(
        private readonly SqlGuardInterface $guard,
        private readonly SandboxExecutorInterface $executor,
        private readonly ResultComparatorInterface $comparator,
        private readonly MarkdownRendererService $markdown,
    ) {}

    public function supports(string $type): bool
    {
        return $type === 'read';
    }

    public function grade(Exercise $exercise, ?string $submittedSql, ?string $selectedOption = null): GradingResult
    {
        $guardResult = $this->guard->inspect((string) ($submittedSql ?? ''), 'read');

        if (! $guardResult->valid || $guardResult->normalizedSql === null) {
            $message = $guardResult->errorMessage ?? 'Query tidak lolos pemeriksaan keamanan.';

            return new GradingResult(
                passed: false,
                feedbackCode: 'guard',
                message: $message,
                execution: SandboxExecutionResult::failed('read', 'guard', $message),
            );
        }

        $actual = $this->executor->executeRead($guardResult->normalizedSql);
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

        return new GradingResult(
            passed: $comparison->passed,
            feedbackCode: $comparison->feedbackCode,
            message: $comparison->message,
            execution: $actual,
            explanationHtml: $comparison->passed ? $this->markdown->render($exercise->explanation_markdown) : null,
            solutionSql: $comparison->passed ? $exercise->solution_sql : null,
        );
    }
}

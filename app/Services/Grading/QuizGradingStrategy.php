<?php

namespace App\Services\Grading;

use App\Contracts\GradingStrategyInterface;
use App\DTO\GradingResult;
use App\Models\Exercise;
use App\Services\Sql\MarkdownRendererService;

class QuizGradingStrategy implements GradingStrategyInterface
{
    public function __construct(
        private readonly MarkdownRendererService $markdown,
    ) {}

    public function supports(string $type): bool
    {
        return $type === 'quiz';
    }

    public function grade(Exercise $exercise, ?string $submittedSql, ?string $selectedOption = null): GradingResult
    {
        $selected = trim((string) ($selectedOption ?? ''));

        if ($selected === '') {
            return new GradingResult(
                passed: false,
                feedbackCode: 'empty_option',
                message: 'Pilih salah satu opsi jawaban terlebih dahulu.',
            );
        }

        $expected = trim((string) ($exercise->correct_option ?? ''));
        $passed = $expected !== '' && strtolower($selected) === strtolower($expected);

        if ($passed) {
            return new GradingResult(
                passed: true,
                feedbackCode: 'passed',
                message: 'Jawaban benar! Analisis dan pemahaman kamu sudah tepat.',
                explanationHtml: $this->markdown->render($exercise->explanation_markdown),
                solutionSql: null,
            );
        }

        return new GradingResult(
            passed: false,
            feedbackCode: 'wrong_option',
            message: 'Jawaban belum tepat. Coba tinjau kembali materi atau buka petunjuk untuk membantu analisis.',
        );
    }
}

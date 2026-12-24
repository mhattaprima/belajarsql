<?php

namespace App\Services\Grading;

use App\Contracts\ProgressRepositoryInterface;
use App\DTO\GradingResult;
use App\Models\Exercise;
use App\Models\User;

class ExerciseGradingService
{
    public function __construct(
        private readonly GradingStrategyRegistry $registry,
        private readonly ProgressRepositoryInterface $progressRepository,
    ) {}

    /**
     * @return array{result: GradingResult, completed_exercise_ids: list<int>}
     */
    public function submit(
        Exercise $exercise,
        ?User $user,
        ?string $submittedSql,
        ?string $selectedOption = null,
    ): array {
        $strategy = $this->registry->resolve($exercise->type);
        $result = $strategy->grade($exercise, $submittedSql, $selectedOption);

        $recordedPayload = $exercise->type === 'quiz'
            ? (string) ($selectedOption ?? '')
            : (string) ($submittedSql ?? '');

        $this->progressRepository->recordSubmission(
            userId: $user?->id,
            exerciseId: $exercise->id,
            submittedSql: $recordedPayload,
            passed: $result->passed,
            feedbackCode: $result->feedbackCode,
            executionMs: $result->execution?->executionMs,
        );

        $completedExerciseIds = [];
        if ($user !== null) {
            $this->progressRepository->recordExerciseAttempt(
                userId: $user->id,
                exerciseId: $exercise->id,
                submittedSql: $recordedPayload,
                passed: $result->passed,
            );

            $completedExerciseIds = $this->progressRepository->getCompletedExerciseIds($user->id);
        }

        return [
            'result' => $result,
            'completed_exercise_ids' => $completedExerciseIds,
        ];
    }
}

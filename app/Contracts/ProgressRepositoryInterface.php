<?php

namespace App\Contracts;

use App\Models\ExerciseProgress;
use App\Models\QuerySubmission;

interface ProgressRepositoryInterface
{
    /**
     * @return list<int>
     */
    public function getCompletedExerciseIds(int $userId): array;

    public function hasCompleted(int $userId, int $exerciseId): bool;

    public function recordSubmission(
        ?int $userId,
        int $exerciseId,
        string $submittedSql,
        bool $passed,
        ?string $feedbackCode,
        ?int $executionMs,
    ): QuerySubmission;

    public function recordExerciseAttempt(
        int $userId,
        int $exerciseId,
        string $submittedSql,
        bool $passed,
    ): ExerciseProgress;

    /**
     * @param  list<int>  $exerciseIds
     * @return list<int>
     */
    public function syncCompletedExercises(int $userId, array $exerciseIds): array;
}

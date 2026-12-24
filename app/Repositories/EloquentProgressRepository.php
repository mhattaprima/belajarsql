<?php

namespace App\Repositories;

use App\Contracts\ProgressRepositoryInterface;
use App\Models\Exercise;
use App\Models\ExerciseProgress;
use App\Models\QuerySubmission;

class EloquentProgressRepository implements ProgressRepositoryInterface
{
    public function getCompletedExerciseIds(int $userId): array
    {
        return ExerciseProgress::query()
            ->where('user_id', $userId)
            ->where('status', 'completed')
            ->orderBy('exercise_id')
            ->pluck('exercise_id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->values()
            ->all();
    }

    public function hasCompleted(int $userId, int $exerciseId): bool
    {
        return ExerciseProgress::query()
            ->where('user_id', $userId)
            ->where('exercise_id', $exerciseId)
            ->where('status', 'completed')
            ->exists();
    }

    public function recordSubmission(
        ?int $userId,
        int $exerciseId,
        string $submittedSql,
        bool $passed,
        ?string $feedbackCode,
        ?int $executionMs,
    ): QuerySubmission {
        return QuerySubmission::query()->create([
            'user_id' => $userId,
            'exercise_id' => $exerciseId,
            'submitted_sql' => $submittedSql,
            'passed' => $passed,
            'feedback_code' => $feedbackCode,
            'execution_ms' => $executionMs,
        ]);
    }

    public function recordExerciseAttempt(
        int $userId,
        int $exerciseId,
        string $submittedSql,
        bool $passed,
    ): ExerciseProgress {
        $existing = ExerciseProgress::query()
            ->where('user_id', $userId)
            ->where('exercise_id', $exerciseId)
            ->first();

        if ($existing === null) {
            return ExerciseProgress::query()->create([
                'user_id' => $userId,
                'exercise_id' => $exerciseId,
                'status' => $passed ? 'completed' : 'in_progress',
                'best_sql' => $passed ? $submittedSql : null,
                'attempts' => 1,
                'completed_at' => $passed ? now() : null,
            ]);
        }

        $existing->attempts = $existing->attempts + 1;

        if ($passed) {
            $existing->status = 'completed';
            $existing->best_sql = $submittedSql;
            if ($existing->completed_at === null) {
                $existing->completed_at = now();
            }
        }

        $existing->save();

        return $existing;
    }

    public function syncCompletedExercises(int $userId, array $exerciseIds): array
    {
        $cleanIds = array_values(array_unique(array_filter(
            array_map(static fn (mixed $id): int => (int) $id, $exerciseIds),
            static fn (int $id): bool => $id > 0,
        )));

        if ($cleanIds !== []) {
            $validIds = Exercise::query()
                ->whereIn('id', $cleanIds)
                ->pluck('id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->all();

            $existingByExercise = ExerciseProgress::query()
                ->where('user_id', $userId)
                ->whereIn('exercise_id', $validIds)
                ->get()
                ->keyBy('exercise_id');

            foreach ($validIds as $exerciseId) {
                $existing = $existingByExercise->get($exerciseId);

                if ($existing === null) {
                    ExerciseProgress::query()->create([
                        'user_id' => $userId,
                        'exercise_id' => $exerciseId,
                        'status' => 'completed',
                        'best_sql' => null,
                        'attempts' => 1,
                        'completed_at' => now(),
                    ]);
                } elseif ($existing->status !== 'completed') {
                    $existing->status = 'completed';
                    $existing->completed_at = now();
                    $existing->save();
                }
            }
        }

        return $this->getCompletedExerciseIds($userId);
    }
}

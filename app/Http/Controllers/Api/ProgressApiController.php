<?php

namespace App\Http\Controllers\Api;

use App\Contracts\ProgressRepositoryInterface;
use App\Http\Controllers\Controller;
use App\Http\Requests\SyncProgressRequest;
use Illuminate\Http\JsonResponse;

class ProgressApiController extends Controller
{
    public function __construct(
        private readonly ProgressRepositoryInterface $progress,
    ) {}

    public function sync(SyncProgressRequest $request): JsonResponse
    {
        $user = $request->user();
        abort_if($user === null, 401);

        /** @var list<int> $exerciseIds */
        $exerciseIds = array_map(
            static fn (mixed $id): int => (int) $id,
            $request->input('exercise_ids', []),
        );

        $completedIds = $this->progress->syncCompletedExercises($user->id, $exerciseIds);

        return response()->json([
            'ok' => true,
            'completed_exercise_ids' => $completedIds,
        ]);
    }
}

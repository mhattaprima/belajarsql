<?php

namespace App\Http\Controllers\Api;

use App\Contracts\ProgressRepositoryInterface;
use App\Contracts\SandboxExecutorInterface;
use App\Contracts\SqlGuardInterface;
use App\Http\Controllers\Controller;
use App\Http\Requests\RevealSolutionRequest;
use App\Http\Requests\RunSqlRequest;
use App\Http\Requests\SubmitExerciseRequest;
use App\Models\Exercise;
use App\Services\Grading\ExerciseGradingService;
use App\Services\Sql\MarkdownRendererService;
use Illuminate\Http\JsonResponse;

class ExerciseApiController extends Controller
{
    public function __construct(
        private readonly SqlGuardInterface $guard,
        private readonly SandboxExecutorInterface $executor,
        private readonly ExerciseGradingService $gradingService,
        private readonly ProgressRepositoryInterface $progress,
        private readonly MarkdownRendererService $markdown,
    ) {}

    public function run(Exercise $exercise, RunSqlRequest $request): JsonResponse
    {
        if ($exercise->type === 'quiz') {
            return response()->json([
                'ok' => false,
                'error_type' => 'guard',
                'message' => 'Latihan pilihan ganda tidak menggunakan eksekutor SQL.',
            ], 422);
        }

        $guardResult = $this->guard->inspect($request->string('sql')->toString(), $exercise->type);

        if (! $guardResult->valid || $guardResult->normalizedSql === null) {
            return response()->json([
                'ok' => false,
                'error_type' => 'guard',
                'message' => $guardResult->errorMessage ?? 'Query tidak lolos pemeriksaan keamanan.',
            ], 422);
        }

        $execution = match ($exercise->type) {
            'dml' => $this->executor->executeDml($guardResult->normalizedSql, $exercise->verification_sql),
            'explain' => $this->executor->executeExplain($guardResult->normalizedSql),
            default => $this->executor->executeRead($guardResult->normalizedSql),
        };

        return response()->json(
            $execution->toExerciseRunArray(),
            $execution->ok ? 200 : 422,
        );
    }

    public function submit(Exercise $exercise, SubmitExerciseRequest $request): JsonResponse
    {
        $graded = $this->gradingService->submit(
            exercise: $exercise,
            user: $request->user(),
            submittedSql: $request->input('sql'),
            selectedOption: $request->input('selected_option'),
        );

        $result = $graded['result'];

        return response()->json([
            'ok' => true,
            'passed' => $result->passed,
            'feedback_code' => $result->feedbackCode,
            'message' => $result->message,
            'execution' => $result->execution?->toExerciseRunArray(),
            'explanation_html' => $result->passed ? $result->explanationHtml : null,
            'solution_sql' => $result->passed ? $result->solutionSql : null,
            'completed_exercise_ids' => $graded['completed_exercise_ids'],
        ]);
    }

    public function reveal(Exercise $exercise, RevealSolutionRequest $request): JsonResponse
    {
        $attempts = $request->integer('attempts');
        $hintsOpened = $request->integer('hints_opened');
        $totalHints = count($exercise->hints_json ?? []);
        $user = $request->user();

        $hasCompleted = $user !== null && $this->progress->hasCompleted($user->id, $exercise->id);
        $allHintsOpened = $totalHints > 0 && $hintsOpened >= $totalHints;

        if (! ($attempts >= 2 || $allHintsOpened || $hasCompleted)) {
            return response()->json([
                'ok' => false,
                'message' => 'Coba minimal 2 kali atau buka semua petunjuk dulu sebelum melihat kunci jawaban.',
            ], 403);
        }

        return response()->json([
            'ok' => true,
            'solution_sql' => $exercise->solution_sql,
            'correct_option' => $exercise->correct_option,
            'explanation_html' => $this->markdown->render($exercise->explanation_markdown),
        ]);
    }
}

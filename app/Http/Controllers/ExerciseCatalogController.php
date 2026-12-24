<?php

namespace App\Http\Controllers;

use App\Contracts\CurriculumRepositoryInterface;
use App\Contracts\ProgressRepositoryInterface;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class ExerciseCatalogController extends Controller
{
    public function __construct(
        private readonly CurriculumRepositoryInterface $curriculum,
        private readonly ProgressRepositoryInterface $progress,
    ) {}

    public function __invoke(Request $request): View
    {
        $filters = [
            'module' => trim((string) $request->query('module', '')),
            'difficulty' => trim((string) $request->query('difficulty', '')),
            'status' => trim((string) $request->query('status', '')),
        ];

        $user = $request->user();
        $completedExerciseIds = $user !== null
            ? $this->progress->getCompletedExerciseIds($user->id)
            : [];

        $modules = $this->curriculum->getAllModulesWithLessonsAndExercises();
        $exercises = $this->curriculum->getFilteredExercises($filters, $completedExerciseIds);

        return view('exercises.index', compact(
            'modules',
            'exercises',
            'completedExerciseIds',
            'filters',
        ));
    }
}

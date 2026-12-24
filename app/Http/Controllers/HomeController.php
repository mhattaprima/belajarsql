<?php

namespace App\Http\Controllers;

use App\Contracts\CurriculumRepositoryInterface;
use App\Contracts\ProgressRepositoryInterface;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function __construct(
        private readonly CurriculumRepositoryInterface $curriculum,
        private readonly ProgressRepositoryInterface $progress,
    ) {}

    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $completedExerciseIds = $user !== null
            ? $this->progress->getCompletedExerciseIds($user->id)
            : [];

        $modules = $this->curriculum->getAllModulesWithLessonsAndExercises();
        $stats = $this->curriculum->getCurriculumStats($completedExerciseIds);

        $nextLesson = $this->curriculum->getNextLesson($completedExerciseIds);
        $nextLessonUrl = ($nextLesson !== null && $nextLesson->module !== null)
            ? route('learn.show', ['module' => $nextLesson->module, 'lesson' => $nextLesson])
            : null;

        return view('home', compact(
            'modules',
            'stats',
            'completedExerciseIds',
            'nextLessonUrl',
        ));
    }
}

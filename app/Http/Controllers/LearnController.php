<?php

namespace App\Http\Controllers;

use App\Contracts\CurriculumRepositoryInterface;
use App\Contracts\ProgressRepositoryInterface;
use App\Models\Lesson;
use App\Models\Module;
use App\Services\Sql\MarkdownRendererService;
use App\Services\Sql\SchemaInspectorService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class LearnController extends Controller
{
    public function __construct(
        private readonly CurriculumRepositoryInterface $curriculum,
        private readonly ProgressRepositoryInterface $progress,
        private readonly MarkdownRendererService $markdown,
        private readonly SchemaInspectorService $schemaInspector,
    ) {}

    public function show(Module $module, Lesson $lesson, Request $request): View
    {
        abort_if($lesson->module_id !== $module->id, 404);

        $modules = $this->curriculum->getAllModulesWithLessonsAndExercises();
        $lessonHtml = $this->markdown->render($lesson->content_markdown);
        $exercises = $lesson->exercises()->orderBy('order_index')->get();

        $requestedSlug = trim((string) $request->query('latihan', ''));
        $activeExercise = $requestedSlug !== ''
            ? ($exercises->firstWhere('slug', $requestedSlug) ?? $exercises->first())
            : $exercises->first();

        $activeExercisePromptHtml = $activeExercise !== null
            ? $this->markdown->render($activeExercise->prompt_markdown)
            : '';

        ['prev' => $prevLesson, 'next' => $nextLesson] = $this->curriculum->getAdjacentLessons($lesson);

        $user = $request->user();
        $completedExerciseIds = $user !== null
            ? $this->progress->getCompletedExerciseIds($user->id)
            : [];

        $schemaTables = $this->schemaInspector->inspect();

        return view('learn.show', compact(
            'modules',
            'module',
            'lesson',
            'lessonHtml',
            'exercises',
            'activeExercise',
            'activeExercisePromptHtml',
            'prevLesson',
            'nextLesson',
            'completedExerciseIds',
            'schemaTables',
        ));
    }
}

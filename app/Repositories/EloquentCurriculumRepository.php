<?php

namespace App\Repositories;

use App\Contracts\CurriculumRepositoryInterface;
use App\Models\Exercise;
use App\Models\Lesson;
use App\Models\Module;
use Illuminate\Support\Collection;

class EloquentCurriculumRepository implements CurriculumRepositoryInterface
{
    public function getAllModulesWithLessonsAndExercises(): Collection
    {
        return Module::query()
            ->with([
                'lessons' => static fn ($query) => $query
                    ->orderBy('order_index')
                    ->with([
                        'exercises' => static fn ($exQuery) => $exQuery->orderBy('order_index'),
                    ]),
            ])
            ->orderBy('order_index')
            ->get();
    }

    public function findModuleBySlug(string $slug): ?Module
    {
        return Module::query()
            ->where('slug', $slug)
            ->first();
    }

    public function findLessonBySlugs(string $moduleSlug, string $lessonSlug): ?Lesson
    {
        return Lesson::query()
            ->with(['module', 'exercises' => static fn ($q) => $q->orderBy('order_index')])
            ->where('slug', $lessonSlug)
            ->whereHas('module', static fn ($q) => $q->where('slug', $moduleSlug))
            ->first();
    }

    public function getAdjacentLessons(Lesson $lesson): array
    {
        $orderedLessons = Lesson::query()
            ->with('module')
            ->join('modules', 'modules.id', '=', 'lessons.module_id')
            ->orderBy('modules.order_index')
            ->orderBy('lessons.order_index')
            ->select('lessons.*')
            ->get();

        $currentIndex = $orderedLessons->search(static fn (Lesson $item): bool => $item->id === $lesson->id);

        if ($currentIndex === false) {
            return ['prev' => null, 'next' => null];
        }

        return [
            'prev' => $currentIndex > 0 ? $orderedLessons->get($currentIndex - 1) : null,
            'next' => $orderedLessons->get($currentIndex + 1),
        ];
    }

    public function getFilteredExercises(array $filters, array $completedExerciseIds = []): Collection
    {
        $query = Exercise::query()
            ->with(['lesson.module'])
            ->join('lessons', 'lessons.id', '=', 'exercises.lesson_id')
            ->join('modules', 'modules.id', '=', 'lessons.module_id')
            ->orderBy('modules.order_index')
            ->orderBy('lessons.order_index')
            ->orderBy('exercises.order_index')
            ->select('exercises.*');

        $moduleFilter = trim((string) ($filters['module'] ?? ''));
        if ($moduleFilter !== '') {
            $query->where('modules.slug', $moduleFilter);
        }

        $difficultyFilter = trim((string) ($filters['difficulty'] ?? ''));
        if (in_array($difficultyFilter, ['mudah', 'sedang', 'sulit'], true)) {
            $query->where('exercises.difficulty', $difficultyFilter);
        }

        $statusFilter = trim((string) ($filters['status'] ?? ''));
        if (in_array($statusFilter, ['selesai', 'completed'], true)) {
            if ($completedExerciseIds === []) {
                $query->whereRaw('1 = 0');
            } else {
                $query->whereIn('exercises.id', $completedExerciseIds);
            }
        } elseif (in_array($statusFilter, ['belum', 'incomplete'], true)) {
            if ($completedExerciseIds !== []) {
                $query->whereNotIn('exercises.id', $completedExerciseIds);
            }
        }

        return $query->get();
    }

    public function getCurriculumStats(array $completedExerciseIds = []): array
    {
        $totalModules = Module::query()->count();
        $totalLessons = Lesson::query()->count();
        $totalExercises = Exercise::query()->count();

        $completedCount = $completedExerciseIds === []
            ? 0
            : Exercise::query()->whereIn('id', $completedExerciseIds)->count();

        return [
            'totalModules' => $totalModules,
            'totalLessons' => $totalLessons,
            'totalExercises' => $totalExercises,
            'completedExercises' => $completedCount,
        ];
    }

    public function getNextLesson(array $completedExerciseIds = []): ?Lesson
    {
        $completedLookup = array_flip($completedExerciseIds);
        $modules = $this->getAllModulesWithLessonsAndExercises();
        $firstLesson = null;

        foreach ($modules as $module) {
            foreach ($module->lessons as $lesson) {
                $lesson->setRelation('module', $module);
                if ($firstLesson === null) {
                    $firstLesson = $lesson;
                }

                foreach ($lesson->exercises as $exercise) {
                    if (! array_key_exists($exercise->id, $completedLookup)) {
                        return $lesson;
                    }
                }
            }
        }

        return $firstLesson;
    }
}

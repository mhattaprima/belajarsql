<?php

namespace App\Contracts;

use App\Models\Exercise;
use App\Models\Lesson;
use App\Models\Module;
use Illuminate\Support\Collection;

interface CurriculumRepositoryInterface
{
    /**
     * @return Collection<int, Module>
     */
    public function getAllModulesWithLessonsAndExercises(): Collection;

    public function findModuleBySlug(string $slug): ?Module;

    public function findLessonBySlugs(string $moduleSlug, string $lessonSlug): ?Lesson;

    /**
     * @return array{prev: ?Lesson, next: ?Lesson}
     */
    public function getAdjacentLessons(Lesson $lesson): array;

    /**
     * @param  array{module: ?string, difficulty: ?string, status: ?string}  $filters
     * @param  list<int>  $completedExerciseIds
     * @return Collection<int, Exercise>
     */
    public function getFilteredExercises(array $filters, array $completedExerciseIds = []): Collection;

    /**
     * @param  list<int>  $completedExerciseIds
     * @return array{totalModules: int, totalLessons: int, totalExercises: int, completedExercises: int}
     */
    public function getCurriculumStats(array $completedExerciseIds = []): array;

    /**
     * @param  list<int>  $completedExerciseIds
     */
    public function getNextLesson(array $completedExerciseIds = []): ?Lesson;
}

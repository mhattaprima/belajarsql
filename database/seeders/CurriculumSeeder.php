<?php

namespace Database\Seeders;

use App\Models\Exercise;
use App\Models\Lesson;
use App\Models\Module;
use Illuminate\Database\Seeder;
use RuntimeException;

class CurriculumSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('data/curriculum.json');

        if (! file_exists($path)) {
            throw new RuntimeException("Curriculum data file not found at {$path}");
        }

        $decoded = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);

        foreach ($decoded['modules'] as $moduleData) {
            $module = Module::query()->updateOrCreate(
                ['slug' => $moduleData['slug']],
                [
                    'title' => $moduleData['title'],
                    'description' => $moduleData['description'],
                    'order_index' => $moduleData['order_index'],
                    'level' => $moduleData['level'],
                ]
            );

            foreach ($moduleData['lessons'] as $lessonData) {
                $lesson = Lesson::query()->updateOrCreate(
                    ['slug' => $lessonData['slug']],
                    [
                        'module_id' => $module->id,
                        'title' => $lessonData['title'],
                        'summary' => $lessonData['summary'],
                        'content_markdown' => $lessonData['content_markdown'],
                        'example_sql' => $lessonData['example_sql'],
                        'order_index' => $lessonData['order_index'],
                    ]
                );

                foreach ($lessonData['exercises'] as $exerciseData) {
                    Exercise::query()->updateOrCreate(
                        ['slug' => $exerciseData['slug']],
                        [
                            'lesson_id' => $lesson->id,
                            'title' => $exerciseData['title'],
                            'prompt_markdown' => $exerciseData['prompt_markdown'],
                            'type' => $exerciseData['type'],
                            'difficulty' => $exerciseData['difficulty'],
                            'starter_sql' => $exerciseData['starter_sql'],
                            'solution_sql' => $exerciseData['solution_sql'],
                            'verification_sql' => $exerciseData['verification_sql'],
                            'grading_rules_json' => $exerciseData['grading_rules_json'],
                            'hints_json' => $exerciseData['hints_json'],
                            'quiz_options_json' => $exerciseData['quiz_options_json'],
                            'correct_option' => $exerciseData['correct_option'],
                            'explanation_markdown' => $exerciseData['explanation_markdown'],
                            'order_sensitive' => $exerciseData['order_sensitive'],
                            'column_names_strict' => $exerciseData['column_names_strict'],
                            'order_index' => $exerciseData['order_index'],
                        ]
                    );
                }
            }
        }
    }
}

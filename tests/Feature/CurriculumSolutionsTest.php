<?php

namespace Tests\Feature;

use App\Models\Exercise;
use App\Models\Lesson;
use App\Models\Module;
use App\Services\Sandbox\TokoKitaSandboxSeeder;
use Database\Seeders\CurriculumSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CurriculumSolutionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CurriculumSeeder::class);
        app(TokoKitaSandboxSeeder::class)->seed('mysql_sandbox');
    }

    public function test_curriculum_seeder_is_idempotent_with_exact_counts(): void
    {
        $this->seed(CurriculumSeeder::class);

        $this->assertSame(7, Module::query()->count());
        $this->assertSame(21, Lesson::query()->count());
        $this->assertSame(25, Exercise::query()->count());

        $this->assertSame(19, Exercise::query()->where('type', 'read')->count());
        $this->assertSame(3, Exercise::query()->where('type', 'dml')->count());
        $this->assertSame(2, Exercise::query()->where('type', 'quiz')->count());
        $this->assertSame(1, Exercise::query()->where('type', 'explain')->count());

        $expectedPerModule = [4, 4, 4, 4, 3, 3, 3];
        $modules = Module::query()->with('lessons.exercises')->orderBy('order_index')->get();

        foreach ($modules as $index => $module) {
            $this->assertCount(3, $module->lessons, "Module {$module->slug} must have 3 lessons.");
            $exerciseCount = $module->lessons->sum(fn (Lesson $lesson): int => $lesson->exercises->count());
            $this->assertSame($expectedPerModule[$index], $exerciseCount, "Module {$module->slug} exercise count mismatch.");
        }
    }

    public function test_curriculum_copy_contains_no_em_dashes(): void
    {
        $raw = (string) file_get_contents(database_path('data/curriculum.json'));

        $this->assertStringNotContainsString("\u{2014}", $raw, 'Curriculum JSON must not contain em dashes.');
        $this->assertStringNotContainsString("\u{2013}", $raw, 'Curriculum JSON must not contain en dashes.');
    }

    public function test_all_lesson_example_queries_execute_cleanly_on_tokokita_sandbox(): void
    {
        $lessons = Lesson::query()->with('module')->orderBy('id')->get();
        $sandbox = DB::connection('mysql_sandbox');

        $this->assertCount(21, $lessons);

        foreach ($lessons as $lesson) {
            $sql = trim((string) $lesson->example_sql);
            $this->assertNotSame('', $sql, "Lesson {$lesson->slug} must have example_sql.");

            $sandbox->beginTransaction();

            try {
                if (preg_match('/^(INSERT|UPDATE|DELETE)\b/i', $sql) === 1) {
                    $affected = $sandbox->affectingStatement($sql);
                    $this->assertGreaterThan(
                        0,
                        $affected,
                        "DML example_sql in lesson {$lesson->slug} affected 0 rows."
                    );
                } else {
                    $rows = $sandbox->select($sql);
                    $this->assertNotEmpty(
                        $rows,
                        "Read example_sql in lesson {$lesson->slug} returned 0 rows."
                    );
                }
            } finally {
                $sandbox->rollBack();
            }
        }
    }

    public function test_all_read_exercise_solutions_return_non_empty_results(): void
    {
        $exercises = Exercise::query()->where('type', 'read')->orderBy('id')->get();
        $sandbox = DB::connection('mysql_sandbox');

        $this->assertCount(19, $exercises);

        foreach ($exercises as $exercise) {
            $this->assertNotEmpty($exercise->starter_sql, "Exercise {$exercise->slug} missing starter_sql.");
            $this->assertNotEmpty($exercise->solution_sql, "Exercise {$exercise->slug} missing solution_sql.");
            $this->assertGreaterThanOrEqual(2, count($exercise->hints_json ?? []));

            $sandbox->beginTransaction();

            try {
                $rows = $sandbox->select((string) $exercise->solution_sql);
                $this->assertNotEmpty(
                    $rows,
                    "Read solution for exercise {$exercise->slug} returned 0 rows."
                );
            } finally {
                $sandbox->rollBack();
            }
        }

        // Spot-check key edge-case exercises against TokoKita seed invariants
        $noOrderCustomers = $sandbox->select(
            (string) Exercise::query()->where('slug', 'pelanggan-belum-pernah-memesan')->value('solution_sql')
        );
        $this->assertCount(2, $noOrderCustomers);

        $havingCategories = $sandbox->select(
            (string) Exercise::query()->where('slug', 'kategori-minimal-empat-produk')->value('solution_sql')
        );
        $this->assertCount(3, $havingCategories);

        $nullOrMainCity = $sandbox->select(
            (string) Exercise::query()->where('slug', 'pelanggan-kota-kosong-atau-jakarta-bandung')->value('solution_sql')
        );
        $this->assertCount(5, $nullOrMainCity);
    }

    public function test_all_dml_exercise_solutions_modify_state_and_rollback_cleanly(): void
    {
        $exercises = Exercise::query()->where('type', 'dml')->orderBy('id')->get();
        $sandbox = DB::connection('mysql_sandbox');

        $this->assertCount(3, $exercises);

        $initialCounts = [
            'categories' => $sandbox->table('categories')->count(),
            'products' => $sandbox->table('products')->count(),
            'reviews' => $sandbox->table('reviews')->count(),
        ];

        foreach ($exercises as $exercise) {
            $this->assertNotEmpty($exercise->starter_sql, "DML exercise {$exercise->slug} missing starter_sql.");
            $this->assertNotEmpty($exercise->solution_sql, "DML exercise {$exercise->slug} missing solution_sql.");
            $this->assertNotEmpty($exercise->verification_sql, "DML exercise {$exercise->slug} missing verification_sql.");

            $baseline = $sandbox->select((string) $exercise->verification_sql);

            $sandbox->beginTransaction();

            try {
                $affected = $sandbox->affectingStatement((string) $exercise->solution_sql);
                $this->assertGreaterThan(
                    0,
                    $affected,
                    "DML solution for {$exercise->slug} affected 0 rows."
                );

                $after = $sandbox->select((string) $exercise->verification_sql);
                $this->assertNotEquals(
                    $baseline,
                    $after,
                    "DML verification_sql for {$exercise->slug} did not detect state change."
                );
            } finally {
                $sandbox->rollBack();
            }
        }

        $this->assertSame($initialCounts['categories'], $sandbox->table('categories')->count());
        $this->assertSame($initialCounts['products'], $sandbox->table('products')->count());
        $this->assertSame($initialCounts['reviews'], $sandbox->table('reviews')->count());
    }

    public function test_explain_exercise_solution_uses_index_and_matches_starter_result(): void
    {
        $exercises = Exercise::query()->where('type', 'explain')->get();
        $sandbox = DB::connection('mysql_sandbox');

        $this->assertCount(1, $exercises);
        $exercise = $exercises->first();

        $rules = $exercise->grading_rules_json;
        $this->assertSame('idx_orders_order_date', $rules['required_key'] ?? null);
        $this->assertSame(['ALL'], $rules['forbidden_types'] ?? null);

        $starterRows = $sandbox->select((string) $exercise->starter_sql);
        $solutionRows = $sandbox->select((string) $exercise->solution_sql);

        $this->assertCount(4, $solutionRows);
        $this->assertEquals($starterRows, $solutionRows, 'Optimized EXPLAIN solution must return identical rows to starter SQL.');

        $starterPlan = $sandbox->select('EXPLAIN '.$exercise->starter_sql);
        $this->assertNotEmpty($starterPlan);
        $this->assertSame('ALL', $starterPlan[0]->type, 'Starter SQL should trigger full table scan (ALL).');

        $solutionPlan = $sandbox->select('EXPLAIN '.$exercise->solution_sql);
        $this->assertNotEmpty($solutionPlan);
        $this->assertSame($rules['required_key'], $solutionPlan[0]->key);
        $this->assertNotContains($solutionPlan[0]->type, $rules['forbidden_types']);
    }

    public function test_all_quiz_exercises_have_valid_options_and_correct_option(): void
    {
        $quizzes = Exercise::query()->where('type', 'quiz')->orderBy('id')->get();

        $this->assertCount(2, $quizzes);

        foreach ($quizzes as $quiz) {
            $options = $quiz->quiz_options_json;
            $this->assertIsArray($options);
            $this->assertCount(4, $options, "Quiz {$quiz->slug} must have 4 options.");

            $keys = array_column($options, 'key');
            $this->assertSame(['A', 'B', 'C', 'D'], $keys, "Quiz {$quiz->slug} options must be keyed A-D.");
            $this->assertContains($quiz->correct_option, $keys, "Quiz {$quiz->slug} correct_option must match an option key.");

            foreach ($options as $option) {
                $this->assertNotEmpty(trim((string) ($option['label'] ?? '')));
            }

            $this->assertNotEmpty(trim((string) $quiz->explanation_markdown));
        }
    }
}

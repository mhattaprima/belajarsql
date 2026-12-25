<?php

namespace Tests\Feature;

use App\Models\Exercise;
use App\Models\Lesson;
use App\Models\Module;
use App\Models\User;
use App\Services\Sandbox\TokoKitaSandboxSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ExerciseApiTest extends TestCase
{
    use RefreshDatabase;

    private static bool $sandboxSeeded = false;

    private Lesson $lesson;

    protected function setUp(): void
    {
        parent::setUp();

        if (! self::$sandboxSeeded) {
            app(TokoKitaSandboxSeeder::class)->seed('mysql_sandbox');
            self::$sandboxSeeded = true;
        }

        $module = Module::query()->create([
            'slug' => 'modul-test',
            'title' => 'Modul Pengujian',
            'description' => 'Deskripsi modul pengujian.',
            'order_index' => 1,
            'level' => 'dasar',
        ]);

        $this->lesson = Lesson::query()->create([
            'module_id' => $module->id,
            'slug' => 'materi-test',
            'title' => 'Materi Pengujian',
            'summary' => 'Ringkasan materi pengujian.',
            'content_markdown' => '# Materi Pengujian',
            'example_sql' => 'SELECT * FROM categories;',
            'order_index' => 1,
        ]);
    }

    public function test_schema_endpoint_returns_six_tokokita_tables_and_counts(): void
    {
        $response = $this->getJson('/api/v1/schema');

        $response->assertOk()
            ->assertJsonCount(6, 'tables')
            ->assertJsonStructure([
                'tables' => [
                    '*' => [
                        'name',
                        'row_count',
                        'columns' => [
                            '*' => ['name', 'type', 'nullable', 'key', 'references'],
                        ],
                    ],
                ],
            ]);

        $tablesByName = collect($response->json('tables'))->keyBy('name');
        $this->assertSame(5, $tablesByName['categories']['row_count']);
        $this->assertSame(12, $tablesByName['customers']['row_count']);
        $this->assertSame(18, $tablesByName['products']['row_count']);
        $this->assertSame(30, $tablesByName['orders']['row_count']);
        $this->assertSame(58, $tablesByName['order_items']['row_count']);
        $this->assertSame(15, $tablesByName['reviews']['row_count']);

        $productColumns = collect($tablesByName['products']['columns'])->keyBy('name');
        $this->assertSame('categories.id', $productColumns['category_id']['references']);

        $orderColumns = collect($tablesByName['orders']['columns'])->keyBy('name');
        $this->assertSame('MUL', $orderColumns['order_date']['key']);
        $this->assertNull($orderColumns['order_date']['references']);
    }

    public function test_playground_page_accepts_optional_initial_sql_query(): void
    {
        $this->get('/playground?q=SELECT%201')
            ->assertOk()
            ->assertViewHas('initialSql', 'SELECT 1');

        $this->get('/playground')
            ->assertOk()
            ->assertViewHas('initialSql', null);
    }

    public function test_playground_run_executes_valid_sql_and_blocks_unsafe_sql(): void
    {
        $this->postJson('/api/v1/playground/run', [
            'sql' => 'SELECT id, name FROM categories ORDER BY id ASC;',
        ])
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'columns' => ['id', 'name'],
                'row_count' => 5,
                'truncated' => false,
            ]);

        $this->postJson('/api/v1/playground/run', [
            'sql' => 'DROP TABLE products;',
        ])
            ->assertStatus(422)
            ->assertJson([
                'ok' => false,
                'error_type' => 'guard',
            ]);

        $this->postJson('/api/v1/playground/run', [
            'sql' => 'SELECT * FORM products',
        ])
            ->assertStatus(422)
            ->assertJson([
                'ok' => false,
                'error_type' => 'syntax',
            ]);
    }

    public function test_read_exercise_run_and_submit_without_leaking_solution_before_pass(): void
    {
        $exercise = Exercise::query()->create([
            'lesson_id' => $this->lesson->id,
            'slug' => 'latihan-read-1',
            'title' => 'Tampilkan Kategori',
            'prompt_markdown' => 'Tampilkan `name` dari tabel `categories` urut abjad.',
            'type' => 'read',
            'difficulty' => 'mudah',
            'starter_sql' => 'SELECT ',
            'solution_sql' => 'SELECT name FROM categories ORDER BY name ASC',
            'hints_json' => ['Gunakan tabel categories.', 'Tambahkan ORDER BY name ASC.'],
            'explanation_markdown' => 'Query mengambil kolom `name` dan mengurutkannya naik.',
            'order_sensitive' => true,
            'column_names_strict' => true,
            'order_index' => 1,
        ]);

        // Model JSON serialization must never leak secrets
        $serialized = $exercise->toArray();
        $this->assertArrayNotHasKey('solution_sql', $serialized);
        $this->assertArrayNotHasKey('correct_option', $serialized);
        $this->assertArrayNotHasKey('verification_sql', $serialized);

        // Dry run
        $this->postJson("/api/v1/exercises/{$exercise->id}/run", [
            'sql' => 'SELECT name FROM categories ORDER BY name DESC',
        ])
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'mode' => 'read',
                'columns' => ['name'],
                'row_count' => 5,
                'affected_rows' => null,
            ]);

        // Failed submit (wrong order) must NOT leak solution_sql or explanation_html
        $this->postJson("/api/v1/exercises/{$exercise->id}/submit", [
            'sql' => 'SELECT name FROM categories ORDER BY name DESC',
        ])
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'passed' => false,
                'feedback_code' => 'row_order',
                'solution_sql' => null,
                'explanation_html' => null,
            ]);

        // Passing submit as authenticated user records progress & returns solution + explanation
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson("/api/v1/exercises/{$exercise->id}/submit", [
                'sql' => 'SELECT name FROM categories ORDER BY name ASC;',
            ])
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'passed' => true,
                'feedback_code' => 'passed',
                'solution_sql' => 'SELECT name FROM categories ORDER BY name ASC',
                'completed_exercise_ids' => [$exercise->id],
            ])
            ->assertJsonPath('explanation_html', fn ($html) => is_string($html) && str_contains($html, 'name'));

        $this->assertDatabaseCount('query_submissions', 2);
        $this->assertDatabaseHas('exercise_progress', [
            'user_id' => $user->id,
            'exercise_id' => $exercise->id,
            'status' => 'completed',
        ]);
    }

    public function test_dml_exercise_grading_verifies_transaction_and_rolls_back_sandbox(): void
    {
        $exercise = Exercise::query()->create([
            'lesson_id' => $this->lesson->id,
            'slug' => 'latihan-dml-1',
            'title' => 'Naikkan Harga Produk #16',
            'prompt_markdown' => 'Ubah stok produk id 16 menjadi 20.',
            'type' => 'dml',
            'difficulty' => 'sedang',
            'starter_sql' => 'UPDATE products SET ',
            'solution_sql' => 'UPDATE products SET stock = 20 WHERE id = 16',
            'verification_sql' => 'SELECT id, stock FROM products WHERE id = 16',
            'hints_json' => ['Gunakan UPDATE products SET stock = 20.', 'Jangan lupa klausa WHERE id = 16.'],
            'explanation_markdown' => 'Klausa `WHERE id = 16` memastikan hanya satu produk yang diperbarui.',
            'order_sensitive' => false,
            'column_names_strict' => true,
            'order_index' => 2,
        ]);

        // Wrong affected rows (forgot WHERE)
        $this->postJson("/api/v1/exercises/{$exercise->id}/submit", [
            'sql' => 'UPDATE products SET stock = 20',
        ])
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'passed' => false,
                'feedback_code' => 'affected_rows',
                'solution_sql' => null,
            ]);

        // Correct DML
        $this->postJson("/api/v1/exercises/{$exercise->id}/submit", [
            'sql' => 'UPDATE products SET stock = 20 WHERE id = 16',
        ])
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'passed' => true,
                'feedback_code' => 'passed',
                'solution_sql' => 'UPDATE products SET stock = 20 WHERE id = 16',
            ])
            ->assertJsonPath('execution.affected_rows', 1);

        // Verify sandbox data was rolled back (product #16 still has stock = 0)
        $stockAfter = DB::connection('mysql_sandbox')->table('products')->where('id', 16)->value('stock');
        $this->assertSame(0, (int) $stockAfter);
    }

    public function test_explain_exercise_rejects_full_table_scan_and_passes_index_range(): void
    {
        $exercise = Exercise::query()->create([
            'lesson_id' => $this->lesson->id,
            'slug' => 'latihan-explain-1',
            'title' => 'Optimasi Filter Tahun Pesanan',
            'prompt_markdown' => 'Ambil `id`, `customer_id`, `order_date`, dan `total_amount` pesanan tahun 2026 memakai index `idx_orders_order_date`.',
            'type' => 'explain',
            'difficulty' => 'sulit',
            'starter_sql' => 'SELECT id, customer_id, order_date, total_amount FROM orders WHERE YEAR(order_date) = 2026',
            'solution_sql' => "SELECT id, customer_id, order_date, total_amount FROM orders WHERE order_date >= '2026-01-01' AND order_date < '2027-01-01'",
            'grading_rules_json' => [
                'target_table' => 'orders',
                'required_key' => 'idx_orders_order_date',
                'forbidden_types' => ['ALL', 'index'],
            ],
            'hints_json' => ['Hindari YEAR(order_date).', 'Gunakan rentang >= 2026-01-01 AND < 2027-01-01.'],
            'explanation_markdown' => 'Rentang tanggal memungkinkan MySQL memanfaatkan `idx_orders_order_date`.',
            'order_sensitive' => false,
            'column_names_strict' => true,
            'order_index' => 3,
        ]);

        // Unoptimized query returns exact same rows, but fails EXPLAIN rules
        $this->postJson("/api/v1/exercises/{$exercise->id}/submit", [
            'sql' => 'SELECT id, customer_id, order_date, total_amount FROM orders WHERE YEAR(order_date) = 2026',
        ])
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'passed' => false,
                'feedback_code' => 'explain_plan',
                'solution_sql' => null,
            ]);

        // Optimized query passes both result-set and EXPLAIN rules
        $this->postJson("/api/v1/exercises/{$exercise->id}/submit", [
            'sql' => "SELECT id, customer_id, order_date, total_amount FROM orders WHERE order_date >= '2026-01-01' AND order_date < '2027-01-01'",
        ])
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'passed' => true,
                'feedback_code' => 'passed',
            ])
            ->assertJsonPath('execution.explain_rows.0.key', 'idx_orders_order_date');
    }

    public function test_quiz_exercise_grading_and_run_guard(): void
    {
        $exercise = Exercise::query()->create([
            'lesson_id' => $this->lesson->id,
            'slug' => 'latihan-quiz-1',
            'title' => 'Pilih Constraint Email Unik',
            'prompt_markdown' => 'Constraint apa yang mencegah email pelanggan duplikat?',
            'type' => 'quiz',
            'difficulty' => 'mudah',
            'hints_json' => ['Constraint ini menjaga nilai tetap unik.', 'Bukan FOREIGN KEY.'],
            'quiz_options_json' => [
                ['key' => 'a', 'label' => 'NOT NULL'],
                ['key' => 'b', 'label' => 'UNIQUE'],
                ['key' => 'c', 'label' => 'DEFAULT'],
            ],
            'correct_option' => 'b',
            'explanation_markdown' => '`UNIQUE` memastikan tidak ada dua baris dengan nilai email sama.',
            'order_index' => 4,
        ]);

        $this->postJson("/api/v1/exercises/{$exercise->id}/run", [
            'sql' => 'SELECT 1',
        ])
            ->assertStatus(422)
            ->assertJson(['ok' => false, 'error_type' => 'guard']);

        $this->postJson("/api/v1/exercises/{$exercise->id}/submit", [
            'selected_option' => 'a',
        ])
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'passed' => false,
                'feedback_code' => 'wrong_option',
                'explanation_html' => null,
            ]);

        $this->postJson("/api/v1/exercises/{$exercise->id}/submit", [
            'selected_option' => 'b',
        ])
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'passed' => true,
                'feedback_code' => 'passed',
            ])
            ->assertJsonPath('explanation_html', fn ($html) => is_string($html) && str_contains($html, 'UNIQUE'));
    }

    public function test_reveal_endpoint_enforces_attempts_hints_or_completed_policy(): void
    {
        $exercise = Exercise::query()->create([
            'lesson_id' => $this->lesson->id,
            'slug' => 'latihan-reveal-1',
            'title' => 'Latihan Reveal',
            'prompt_markdown' => 'Ambil semua kategori.',
            'type' => 'read',
            'difficulty' => 'mudah',
            'solution_sql' => 'SELECT * FROM categories',
            'hints_json' => ['Hint 1', 'Hint 2'],
            'explanation_markdown' => 'Penjelasan **kunci jawaban**.',
            'order_index' => 5,
        ]);

        // Denied when < 2 attempts and not all hints opened
        $this->postJson("/api/v1/exercises/{$exercise->id}/reveal", [
            'attempts' => 0,
            'hints_opened' => 0,
        ])
            ->assertForbidden()
            ->assertJson([
                'ok' => false,
                'message' => 'Coba minimal 2 kali atau buka semua petunjuk dulu sebelum melihat kunci jawaban.',
            ]);

        $this->postJson("/api/v1/exercises/{$exercise->id}/reveal", [
            'attempts' => 1,
            'hints_opened' => 1,
        ])->assertForbidden();

        // Allowed when attempts >= 2
        $this->postJson("/api/v1/exercises/{$exercise->id}/reveal", [
            'attempts' => 2,
            'hints_opened' => 0,
        ])
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'solution_sql' => 'SELECT * FROM categories',
                'correct_option' => null,
            ])
            ->assertJsonPath('explanation_html', fn ($html) => str_contains((string) $html, '<strong>kunci jawaban</strong>'));

        // Allowed when all hints opened
        $this->postJson("/api/v1/exercises/{$exercise->id}/reveal", [
            'attempts' => 0,
            'hints_opened' => 2,
        ])->assertOk();

        // Allowed when authenticated user already completed the exercise
        $user = User::factory()->create();
        $this->actingAs($user)->postJson("/api/v1/exercises/{$exercise->id}/submit", [
            'sql' => 'SELECT * FROM categories',
        ])->assertOk();

        $this->actingAs($user)->postJson("/api/v1/exercises/{$exercise->id}/reveal", [
            'attempts' => 0,
            'hints_opened' => 0,
        ])->assertOk();
    }
}

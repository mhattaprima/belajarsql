<?php

namespace Tests\Feature;

use App\Models\Exercise;
use App\Models\ExerciseProgress;
use App\Models\Lesson;
use App\Models\Module;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthAndProgressSyncTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register_logout_and_login(): void
    {
        $registerResponse = $this->post('/register', [
            'name' => 'Budi Pelajar',
            'email' => 'budi@example.id',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ]);

        $registerResponse->assertRedirect(route('home'));
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'budi@example.id']);

        $logoutResponse = $this->post('/logout');
        $logoutResponse->assertRedirect(route('home'));
        $this->assertGuest();

        // Wrong password fails
        $this->post('/login', [
            'email' => 'budi@example.id',
            'password' => 'salah-password',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        // Correct password succeeds
        $this->post('/login', [
            'email' => 'budi@example.id',
            'password' => 'rahasia123',
        ])->assertRedirect(route('home'));
        $this->assertAuthenticated();
    }

    public function test_progress_sync_requires_authentication(): void
    {
        $this->postJson('/api/v1/progress/sync', [
            'exercise_ids' => [1, 2],
        ])->assertUnauthorized();
    }

    public function test_progress_sync_merges_valid_guest_ids_and_preserves_existing_records(): void
    {
        $module = Module::query()->create([
            'slug' => 'modul-sync',
            'title' => 'Modul Sync',
            'description' => 'Deskripsi modul.',
            'order_index' => 1,
            'level' => 'dasar',
        ]);

        $lesson = Lesson::query()->create([
            'module_id' => $module->id,
            'slug' => 'materi-sync',
            'title' => 'Materi Sync',
            'summary' => 'Ringkasan.',
            'content_markdown' => '# Sync',
            'order_index' => 1,
        ]);

        $ex1 = Exercise::query()->create([
            'lesson_id' => $lesson->id,
            'slug' => 'sync-1',
            'title' => 'Latihan 1',
            'prompt_markdown' => 'Soal 1',
            'type' => 'read',
            'difficulty' => 'mudah',
            'solution_sql' => 'SELECT * FROM categories',
            'hints_json' => ['Hint 1'],
            'explanation_markdown' => 'Penjelasan 1',
            'order_index' => 1,
        ]);

        $ex2 = Exercise::query()->create([
            'lesson_id' => $lesson->id,
            'slug' => 'sync-2',
            'title' => 'Latihan 2',
            'prompt_markdown' => 'Soal 2',
            'type' => 'read',
            'difficulty' => 'mudah',
            'solution_sql' => 'SELECT * FROM customers',
            'hints_json' => ['Hint 2'],
            'explanation_markdown' => 'Penjelasan 2',
            'order_index' => 2,
        ]);

        $user = User::factory()->create();

        // Existing completed record for ex1 with best_sql
        ExerciseProgress::query()->create([
            'user_id' => $user->id,
            'exercise_id' => $ex1->id,
            'status' => 'completed',
            'best_sql' => 'SELECT id, name FROM categories',
            'attempts' => 3,
            'completed_at' => now()->subDay(),
        ]);

        // Sync includes ex1 (already completed), ex2 (new), duplicate ex2, and non-existent ID 99999
        $response = $this->actingAs($user)->postJson('/api/v1/progress/sync', [
            'exercise_ids' => [$ex1->id, $ex2->id, $ex2->id, 99999],
        ]);

        $response->assertOk()
            ->assertJson([
                'ok' => true,
                'completed_exercise_ids' => [$ex1->id, $ex2->id],
            ]);

        // Verify ex1's best_sql and attempts were preserved
        $this->assertDatabaseHas('exercise_progress', [
            'user_id' => $user->id,
            'exercise_id' => $ex1->id,
            'status' => 'completed',
            'best_sql' => 'SELECT id, name FROM categories',
            'attempts' => 3,
        ]);

        // Verify ex2 was added as completed
        $this->assertDatabaseHas('exercise_progress', [
            'user_id' => $user->id,
            'exercise_id' => $ex2->id,
            'status' => 'completed',
        ]);

        $this->assertDatabaseCount('exercise_progress', 2);
    }
}

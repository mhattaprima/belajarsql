<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exercises', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lesson_id')->constrained('lessons')->cascadeOnDelete();
            $table->string('slug')->unique();
            $table->string('title');
            $table->text('prompt_markdown');
            $table->enum('type', ['read', 'dml', 'explain', 'quiz'])->index();
            $table->enum('difficulty', ['mudah', 'sedang', 'sulit'])->index();
            $table->text('starter_sql')->nullable();
            $table->text('solution_sql')->nullable();
            $table->text('verification_sql')->nullable();
            $table->json('grading_rules_json')->nullable();
            $table->json('hints_json');
            $table->json('quiz_options_json')->nullable();
            $table->string('correct_option')->nullable();
            $table->text('explanation_markdown');
            $table->boolean('order_sensitive')->default(false);
            $table->boolean('column_names_strict')->default(false);
            $table->unsignedInteger('order_index')->default(0);
            $table->timestamps();

            $table->index(['lesson_id', 'order_index']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exercises');
    }
};

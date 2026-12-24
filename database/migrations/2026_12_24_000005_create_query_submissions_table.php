<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('query_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('exercise_id')->constrained('exercises')->cascadeOnDelete();
            $table->text('submitted_sql');
            $table->boolean('passed')->default(false);
            $table->string('feedback_code', 64)->nullable();
            $table->unsignedInteger('execution_ms')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['user_id', 'exercise_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('query_submissions');
    }
};

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Exercise extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'lesson_id',
        'slug',
        'title',
        'prompt_markdown',
        'type',
        'difficulty',
        'starter_sql',
        'solution_sql',
        'verification_sql',
        'grading_rules_json',
        'hints_json',
        'quiz_options_json',
        'correct_option',
        'explanation_markdown',
        'order_sensitive',
        'column_names_strict',
        'order_index',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'solution_sql',
        'verification_sql',
        'correct_option',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'lesson_id' => 'integer',
            'grading_rules_json' => 'array',
            'hints_json' => 'array',
            'quiz_options_json' => 'array',
            'order_sensitive' => 'boolean',
            'column_names_strict' => 'boolean',
            'order_index' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Lesson, $this>
     */
    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }

    /**
     * @return HasMany<ExerciseProgress, $this>
     */
    public function progress(): HasMany
    {
        return $this->hasMany(ExerciseProgress::class);
    }

    /**
     * @return HasMany<QuerySubmission, $this>
     */
    public function submissions(): HasMany
    {
        return $this->hasMany(QuerySubmission::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class QuizAttemptAnswer extends Model
{
    protected $fillable = [
        'attempt_id', 'question_id', 'selected_option_id', 'answer_text',
        'points_awarded', 'is_correct', 'graded_by', 'graded_at',
    ];

    protected function casts(): array
    {
        return [
            'points_awarded' => 'decimal:2',
            'is_correct' => 'boolean',
            'graded_at' => 'datetime',
        ];
    }

    public function attempt(): BelongsTo
    {
        return $this->belongsTo(QuizAttempt::class, 'attempt_id');
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(QuizQuestion::class, 'question_id');
    }

    public function selectedOption(): BelongsTo
    {
        return $this->belongsTo(QuizQuestionOption::class, 'selected_option_id');
    }

    /**
     * Multiple-answer and matching questions have more than one part —
     * stored here instead of the single selected_option_id column.
     */
    public function selections(): HasMany
    {
        return $this->hasMany(QuizAttemptAnswerSelection::class);
    }
}

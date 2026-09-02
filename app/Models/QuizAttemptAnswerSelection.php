<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuizAttemptAnswerSelection extends Model
{
    protected $fillable = [
        'quiz_attempt_answer_id', 'quiz_question_option_id', 'response_text', 'is_correct',
    ];

    protected function casts(): array
    {
        return [
            'is_correct' => 'boolean',
        ];
    }

    public function answer(): BelongsTo
    {
        return $this->belongsTo(QuizAttemptAnswer::class, 'quiz_attempt_answer_id');
    }

    public function option(): BelongsTo
    {
        return $this->belongsTo(QuizQuestionOption::class, 'quiz_question_option_id');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class QuizQuestion extends Model
{
    public const TYPES = ['multiple_choice', 'true_false', 'short_answer', 'essay'];
    public const OBJECTIVE_TYPES = ['multiple_choice', 'true_false'];

    protected $fillable = ['quiz_id', 'type', 'question_text', 'points', 'sort_order'];

    protected function casts(): array
    {
        return [
            'points' => 'decimal:2',
        ];
    }

    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class);
    }

    public function options(): HasMany
    {
        return $this->hasMany(QuizQuestionOption::class, 'question_id')->orderBy('sort_order');
    }

    public function isObjective(): bool
    {
        return in_array($this->type, self::OBJECTIVE_TYPES, true);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class QuizQuestion extends Model
{
    public const TYPES = [
        'multiple_choice', 'true_false', 'short_answer', 'essay',
        'multiple_answer', 'matching', 'fill_blank', 'numerical',
    ];

    /** Radio-style: exactly one correct QuizQuestionOption. */
    public const SINGLE_SELECT_TYPES = ['multiple_choice', 'true_false'];

    /** Checkbox-style: any number of correct QuizQuestionOption rows. */
    public const MULTI_SELECT_TYPES = ['multiple_answer'];

    /** Pair each option's prompt with the right match_text. */
    public const MATCHING_TYPES = ['matching'];

    public const FILL_BLANK_TYPES = ['fill_blank'];

    public const NUMERICAL_TYPES = ['numerical'];

    /** Free text, always graded by a human. */
    public const MANUAL_TYPES = ['short_answer', 'essay'];

    protected $fillable = [
        'course_id', 'type', 'question_text', 'points', 'correct_answer', 'tolerance', 'accepted_answers',
    ];

    protected function casts(): array
    {
        return [
            'points' => 'decimal:2',
            'tolerance' => 'decimal:2',
            'accepted_answers' => 'array',
        ];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function options(): HasMany
    {
        return $this->hasMany(QuizQuestionOption::class, 'question_id')->orderBy('sort_order');
    }

    public function quizzes(): BelongsToMany
    {
        return $this->belongsToMany(Quiz::class, 'quiz_question_assignments')
            ->withPivot(['sort_order', 'points_override'])
            ->withTimestamps();
    }

    public function isSingleSelect(): bool
    {
        return in_array($this->type, self::SINGLE_SELECT_TYPES, true);
    }

    public function isMultiSelect(): bool
    {
        return in_array($this->type, self::MULTI_SELECT_TYPES, true);
    }

    public function isMatching(): bool
    {
        return in_array($this->type, self::MATCHING_TYPES, true);
    }

    public function isFillBlank(): bool
    {
        return in_array($this->type, self::FILL_BLANK_TYPES, true);
    }

    public function isNumerical(): bool
    {
        return in_array($this->type, self::NUMERICAL_TYPES, true);
    }

    public function isManual(): bool
    {
        return in_array($this->type, self::MANUAL_TYPES, true);
    }

    public function isAutoGraded(): bool
    {
        return ! $this->isManual();
    }
}

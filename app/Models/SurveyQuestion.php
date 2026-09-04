<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SurveyQuestion extends Model
{
    public const TYPES = [
        'rating_scale' => 'Rating Scale (1-5)',
        'likert_scale' => 'Likert Scale',
        'multiple_choice' => 'Multiple Choice',
        'open_ended' => 'Open-ended',
    ];

    public const LIKERT_OPTIONS = ['Strongly Disagree', 'Disagree', 'Neutral', 'Agree', 'Strongly Agree'];

    protected $fillable = ['assignment_id', 'question_text', 'type', 'options', 'allow_multiple', 'required', 'sort_order'];

    protected function casts(): array
    {
        return [
            'options' => 'array',
            'allow_multiple' => 'boolean',
            'required' => 'boolean',
        ];
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class);
    }

    public function answers(): HasMany
    {
        return $this->hasMany(SurveyAnswer::class);
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }

    /** The fixed choice list this question offers, regardless of type. */
    public function choices(): array
    {
        return match ($this->type) {
            'likert_scale' => self::LIKERT_OPTIONS,
            'rating_scale' => ['1', '2', '3', '4', '5'],
            'multiple_choice' => $this->options ?? [],
            default => [],
        };
    }
}

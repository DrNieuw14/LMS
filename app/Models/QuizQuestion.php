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

    /**
     * Display order for grouping a quiz's questions into type sections
     * ("Part I: Multiple Choice", etc.) — objective/short types first,
     * longer-form response types last.
     */
    public const SECTION_ORDER = [
        'multiple_choice', 'true_false', 'multiple_answer', 'matching',
        'fill_blank', 'numerical', 'short_answer', 'essay',
    ];

    public const SECTION_INTRO = [
        'multiple_choice' => 'Multiple Choice: Choose the best answer.',
        'true_false' => 'True or False: Determine whether each statement is true or false.',
        'multiple_answer' => 'Multiple Answer: Select all answers that apply.',
        'matching' => 'Matching: Match each item to its correct pair.',
        'fill_blank' => 'Fill in the Blank: Complete each statement with the correct answer.',
        'numerical' => 'Numerical: Provide the numeric answer for each item.',
        'short_answer' => 'Identification: Provide a brief, specific answer for each item.',
        'essay' => 'Essay: Answer each question in complete sentences or paragraphs.',
    ];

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

    /**
     * Groups an already-ordered collection of questions into type sections
     * (canonical order, not alphabetical) for display — e.g. all Multiple
     * Choice together under one instruction line, then True/False, etc.
     * Each group keeps whatever relative order the input collection had
     * (so a per-student shuffle stays intact within its section).
     *
     * @param  \Illuminate\Support\Collection<int, self>  $questions
     * @return array<int, array{type: string, intro: ?string, questions: \Illuminate\Support\Collection}>
     */
    public static function groupedForDisplay($questions): array
    {
        $groups = $questions->groupBy('type');

        return collect(self::SECTION_ORDER)
            ->filter(fn ($type) => $groups->has($type))
            ->map(fn ($type) => [
                'type' => $type,
                'intro' => self::SECTION_INTRO[$type] ?? null,
                'questions' => $groups->get($type),
            ])
            ->values()
            ->all();
    }
}

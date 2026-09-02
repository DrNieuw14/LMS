<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class Quiz extends Model
{
    public const TYPES = ['quiz', 'exam'];

    public const TYPE_META = [
        'quiz' => ['icon' => '📝', 'label' => 'Quiz', 'description' => 'Short assessment', 'grading' => 'Mostly automatic'],
        'exam' => ['icon' => '📋', 'label' => 'Exam', 'description' => 'Major assessment', 'grading' => 'Automatic/Manual'],
    ];

    protected $fillable = [
        'course_id', 'course_module_id', 'type', 'title', 'description', 'time_limit_minutes',
        'available_from', 'available_until', 'max_attempts', 'shuffle_questions', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'available_from' => 'datetime',
            'available_until' => 'datetime',
            'shuffle_questions' => 'boolean',
        ];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function module(): BelongsTo
    {
        return $this->belongsTo(CourseModule::class, 'course_module_id');
    }

    /**
     * Questions are a course-level bank shared across quizzes — this is the
     * ordered set attached to THIS quiz, each carrying its own points here
     * (points_override on the pivot) even if the bank question is reused
     * elsewhere with a different point value.
     */
    public function questions(): BelongsToMany
    {
        return $this->belongsToMany(QuizQuestion::class, 'quiz_question_assignments')
            ->withPivot(['sort_order', 'points_override'])
            ->withTimestamps()
            ->orderBy('quiz_question_assignments.sort_order');
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(QuizAttempt::class);
    }

    public function totalPoints(): float
    {
        return $this->questions->sum(fn (QuizQuestion $q) => $this->pointsFor($q));
    }

    /**
     * The points this question is worth in THIS quiz specifically — the
     * pivot's points_override when set, otherwise the bank question's own
     * default points. Falls back to a direct pivot lookup when $question
     * wasn't loaded through $this->questions() (e.g. QuizAttemptAnswer's
     * plain belongsTo), so no pivot data is attached to it.
     */
    public function pointsFor(QuizQuestion $question): float
    {
        $override = $question->pivot?->points_override
            ?? DB::table('quiz_question_assignments')
                ->where('quiz_id', $this->id)
                ->where('quiz_question_id', $question->id)
                ->value('points_override');

        return (float) ($override ?? $question->points);
    }

    public function typeMeta(): array
    {
        return self::TYPE_META[$this->type] ?? self::TYPE_META['quiz'];
    }

    public function isAvailable(): bool
    {
        $now = now();

        if ($this->available_from && $now->isBefore($this->available_from)) {
            return false;
        }

        if ($this->available_until && $now->isAfter($this->available_until)) {
            return false;
        }

        return true;
    }
}

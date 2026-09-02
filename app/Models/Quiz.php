<?php

namespace App\Models;

use App\Support\AssessmentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class Quiz extends Model
{
    public const TYPES = ['quiz', 'exam'];

    /** Stored/manual states. Everything else in the lifecycle is computed — see lifecycleStatus(). */
    public const STATUSES = ['draft', 'active', 'archived'];

    public const TYPE_META = [
        'quiz' => ['icon' => '📝', 'label' => 'Quiz', 'description' => 'Short assessment', 'grading' => 'Mostly automatic', 'category' => 'assessment'],
        'exam' => ['icon' => '📋', 'label' => 'Exam', 'description' => 'Major assessment', 'grading' => 'Automatic/Manual', 'category' => 'assessment'],
    ];

    protected $fillable = [
        'course_id', 'course_module_id', 'type', 'status', 'title', 'description', 'time_limit_minutes',
        'available_from', 'available_until', 'max_attempts', 'shuffle_questions', 'shuffle_choices',
        'one_question_per_page', 'allow_backtracking', 'show_results', 'show_correct_answers', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'available_from' => 'datetime',
            'available_until' => 'datetime',
            'shuffle_questions' => 'boolean',
            'shuffle_choices' => 'boolean',
            'one_question_per_page' => 'boolean',
            'allow_backtracking' => 'boolean',
            'show_results' => 'boolean',
            'show_correct_answers' => 'boolean',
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
        if ($this->status !== 'active') {
            return false;
        }

        $now = now();

        if ($this->available_from && $now->isBefore($this->available_from)) {
            return false;
        }

        if ($this->available_until && $now->isAfter($this->available_until)) {
            return false;
        }

        return true;
    }

    /**
     * Draft/Archived are stored as-is. Otherwise the visible lifecycle stage
     * is computed from the availability window and how many attempts still
     * need manual grading.
     */
    public function lifecycleStatus(): string
    {
        if ($this->status === 'draft' || $this->status === 'archived') {
            return $this->status;
        }

        $now = now();

        if ($this->available_from && $now->isBefore($this->available_from)) {
            return 'scheduled';
        }

        if (! $this->available_until || $now->isBefore($this->available_until)) {
            return 'ongoing';
        }

        $attempts = $this->relationLoaded('attempts') ? $this->attempts : $this->attempts()->get();

        if ($attempts->isEmpty()) {
            return 'closed';
        }

        return $attempts->where('needs_manual_grading', true)->isNotEmpty() ? 'grading' : 'completed';
    }

    public function statusMeta(): array
    {
        return AssessmentStatus::meta($this->lifecycleStatus());
    }
}

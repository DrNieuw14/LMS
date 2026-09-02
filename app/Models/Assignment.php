<?php

namespace App\Models;

use App\Support\AssessmentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Assignment extends Model
{
    /**
     * Selectable now — same submission/grading pipeline, just labeled
     * differently. Exam lives on the Quiz model instead (question bank,
     * auto-grading, all question types) — see Quiz::TYPES.
     */
    public const ESSENTIAL_TYPES = ['assignment', 'practical', 'activity', 'project', 'discussion'];

    /** Shown greyed out as "coming soon" — not yet selectable. */
    public const ADVANCED_TYPES = ['performance_task', 'recitation', 'problem_set', 'case_study', 'survey'];

    /** Stored/manual states. Everything else in the lifecycle is computed — see lifecycleStatus(). */
    public const STATUSES = ['draft', 'active', 'archived'];

    /** Groups for the "+ Create" menu. */
    public const TYPE_META = [
        'assignment' => ['icon' => '📄', 'label' => 'Assignment', 'description' => 'Written/individual task', 'grading' => 'Automatic/Manual', 'category' => 'learning'],
        'practical' => ['icon' => '🧪', 'label' => 'Practical / Laboratory', 'description' => 'Hands-on performance', 'grading' => 'Manual', 'category' => 'learning'],
        'activity' => ['icon' => '📚', 'label' => 'Activity', 'description' => 'Classroom/learning task', 'grading' => 'Manual/Automatic', 'category' => 'learning'],
        'project' => ['icon' => '📁', 'label' => 'Project', 'description' => 'Major individual/group output', 'grading' => 'Manual', 'category' => 'learning'],
        'discussion' => ['icon' => '💬', 'label' => 'Discussion', 'description' => 'Forum/class discussion', 'grading' => 'Manual', 'category' => 'participation'],
        'performance_task' => ['icon' => '🎯', 'label' => 'Performance Task', 'description' => 'Demonstration of competency', 'grading' => 'Manual', 'category' => 'learning'],
        'recitation' => ['icon' => '🎤', 'label' => 'Recitation', 'description' => 'Oral participation', 'grading' => 'Manual', 'category' => 'participation'],
        'problem_set' => ['icon' => '🧩', 'label' => 'Problem Set', 'description' => 'Exercises/problem solving', 'grading' => 'Automatic/Manual', 'category' => 'learning'],
        'case_study' => ['icon' => '📑', 'label' => 'Case Study', 'description' => 'Analytical task', 'grading' => 'Manual', 'category' => 'other'],
        'survey' => ['icon' => '📊', 'label' => 'Survey', 'description' => 'Feedback/evaluation', 'grading' => 'Usually ungraded', 'category' => 'other'],
    ];

    protected $fillable = [
        'course_id', 'course_module_id', 'type', 'status', 'title', 'description', 'instructions', 'attachment_path',
        'available_from', 'due_at', 'max_score', 'allow_late', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'available_from' => 'datetime',
            'due_at' => 'datetime',
            'allow_late' => 'boolean',
            'max_score' => 'decimal:2',
        ];
    }

    /**
     * Null available_from means "posted immediately" — most assignments
     * don't need a scheduled post date, so this isn't a required field.
     * A draft is never "posted" regardless of its dates.
     */
    public function isPosted(): bool
    {
        return $this->status === 'active' && (! $this->available_from || now()->isAfter($this->available_from));
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function module(): BelongsTo
    {
        return $this->belongsTo(CourseModule::class, 'course_module_id');
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(AssignmentSubmission::class);
    }

    public function isPastDue(): bool
    {
        return now()->isAfter($this->due_at);
    }

    public function typeMeta(): array
    {
        return self::TYPE_META[$this->type] ?? self::TYPE_META['assignment'];
    }

    /**
     * Draft/Archived are stored as-is. Otherwise the visible lifecycle stage
     * is computed from dates and how much of the submitted work is graded,
     * so faculty never have to move it through the pipeline by hand.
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

        if ($now->isBefore($this->due_at)) {
            return 'ongoing';
        }

        $submissions = $this->relationLoaded('submissions') ? $this->submissions : $this->submissions()->get();

        if ($submissions->isEmpty()) {
            return 'closed';
        }

        return $submissions->whereNull('score')->isNotEmpty() ? 'grading' : 'completed';
    }

    public function statusMeta(): array
    {
        return AssessmentStatus::meta($this->lifecycleStatus());
    }
}

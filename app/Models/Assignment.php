<?php

namespace App\Models;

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

    public const TYPE_META = [
        'assignment' => ['icon' => '📄', 'label' => 'Assignment', 'description' => 'Written/individual task', 'grading' => 'Automatic/Manual'],
        'practical' => ['icon' => '🧪', 'label' => 'Practical / Laboratory', 'description' => 'Hands-on performance', 'grading' => 'Manual'],
        'activity' => ['icon' => '📚', 'label' => 'Activity', 'description' => 'Classroom/learning task', 'grading' => 'Manual/Automatic'],
        'project' => ['icon' => '📁', 'label' => 'Project', 'description' => 'Major individual/group output', 'grading' => 'Manual'],
        'discussion' => ['icon' => '💬', 'label' => 'Discussion', 'description' => 'Forum/class discussion', 'grading' => 'Manual'],
        'performance_task' => ['icon' => '🎯', 'label' => 'Performance Task', 'description' => 'Demonstration of competency', 'grading' => 'Manual'],
        'recitation' => ['icon' => '🎤', 'label' => 'Recitation', 'description' => 'Oral participation', 'grading' => 'Manual'],
        'problem_set' => ['icon' => '🧩', 'label' => 'Problem Set', 'description' => 'Exercises/problem solving', 'grading' => 'Automatic/Manual'],
        'case_study' => ['icon' => '📑', 'label' => 'Case Study', 'description' => 'Analytical task', 'grading' => 'Manual'],
        'survey' => ['icon' => '📊', 'label' => 'Survey', 'description' => 'Feedback/evaluation', 'grading' => 'Usually ungraded'],
    ];

    protected $fillable = [
        'course_id', 'course_module_id', 'type', 'title', 'description', 'instructions', 'attachment_path',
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
     */
    public function isPosted(): bool
    {
        return ! $this->available_from || now()->isAfter($this->available_from);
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
}

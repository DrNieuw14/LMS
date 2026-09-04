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
    public const ESSENTIAL_TYPES = ['assignment', 'practical', 'activity', 'project', 'discussion', 'performance_task', 'problem_set', 'recitation', 'case_study', 'survey'];

    /** Shown greyed out as "coming soon" — not yet selectable. */
    public const ADVANCED_TYPES = [];

    /**
     * Fixed participation scale used when recording recitation scores —
     * shown as the "Participation Legend" and stored per-student on
     * AssignmentSubmission::participation_level.
     */
    public const PARTICIPATION_LEVELS = [
        'answered_correctly' => ['label' => 'Answered Correctly', 'color' => 'green', 'description' => 'Full understanding and correct solution'],
        'explained_well' => ['label' => 'Explained Well', 'color' => 'blue', 'description' => 'Good reasoning with minor errors'],
        'answered' => ['label' => 'Answered', 'color' => 'amber', 'description' => 'Attempted to answer'],
        'participated_actively' => ['label' => 'Participated Actively', 'color' => 'purple', 'description' => 'Asked questions or contributed'],
        'did_not_answer' => ['label' => 'Did Not Answer', 'color' => 'red', 'description' => 'No participation'],
    ];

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
        'problem_set' => ['icon' => '🧩', 'label' => 'Problem Set', 'description' => 'Exercises/problem solving', 'grading' => 'Manual', 'category' => 'learning'],
        'case_study' => ['icon' => '📑', 'label' => 'Case Study', 'description' => 'Analytical task', 'grading' => 'Manual', 'category' => 'other'],
        'survey' => ['icon' => '📊', 'label' => 'Survey', 'description' => 'Feedback/evaluation', 'grading' => 'Usually ungraded', 'category' => 'other'],
    ];

    protected $fillable = [
        'course_id', 'course_module_id', 'type', 'status', 'title', 'description', 'instructions', 'attachment_path',
        'available_from', 'due_at', 'max_score', 'allow_late', 'created_by',
        'require_initial_post', 'min_replies', 'allow_attachments',
        'estimated_time', 'allow_file_submission', 'allow_url_submission',
        'recitation_type', 'participation_focus', 'grading_weight',
        'shuffle_questions', 'show_progress_bar', 'thank_you_message',
    ];

    protected function casts(): array
    {
        return [
            'available_from' => 'datetime',
            'due_at' => 'datetime',
            'allow_late' => 'boolean',
            'max_score' => 'decimal:2',
            'require_initial_post' => 'boolean',
            'allow_attachments' => 'boolean',
            'allow_file_submission' => 'boolean',
            'allow_url_submission' => 'boolean',
            'shuffle_questions' => 'boolean',
            'show_progress_bar' => 'boolean',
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

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(AssignmentSubmission::class);
    }

    public function discussionPosts(): HasMany
    {
        return $this->hasMany(DiscussionPost::class);
    }

    public function rubricCriteria(): HasMany
    {
        return $this->hasMany(RubricCriterion::class)->orderBy('sort_order');
    }

    public function problemSetItems(): HasMany
    {
        return $this->hasMany(ProblemSetItem::class)->orderBy('sort_order');
    }

    public function surveyQuestions(): HasMany
    {
        return $this->hasMany(SurveyQuestion::class)->orderBy('sort_order');
    }

    public function surveyResponses(): HasMany
    {
        return $this->hasMany(SurveyResponse::class);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(AssignmentAttachment::class);
    }

    public function hasRubric(): bool
    {
        return $this->relationLoaded('rubricCriteria')
            ? $this->rubricCriteria->isNotEmpty()
            : $this->rubricCriteria()->exists();
    }

    /**
     * Weighted score from a set of per-criterion levels achieved, e.g.
     * ['3' => 4, '7' => 2] (criterion id => level 1-4). Each criterion
     * contributes (level / 4) * (weight / 100) of max_score — if weights
     * don't sum to 100 the result scales proportionally to whatever was
     * actually weighted, rather than silently over/under-counting.
     */
    public function scoreFromRubricLevels(array $levelsByCriterionId): float
    {
        $criteria = $this->rubricCriteria;
        $totalWeight = (int) $criteria->sum('weight');

        if ($totalWeight === 0) {
            return 0.0;
        }

        $weightedFraction = 0.0;

        foreach ($criteria as $criterion) {
            $level = (int) ($levelsByCriterionId[$criterion->id] ?? 0);
            $weightedFraction += ($level / 4) * ($criterion->weight / $totalWeight);
        }

        return round($weightedFraction * (float) $this->max_score, 2);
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

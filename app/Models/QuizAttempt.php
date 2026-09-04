<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class QuizAttempt extends Model
{
    protected $fillable = [
        'quiz_id', 'student_id', 'attempt_number', 'started_at', 'submitted_at',
        'score', 'max_possible_score', 'needs_manual_grading', 'status', 'is_auto_submitted',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'submitted_at' => 'datetime',
            'score' => 'decimal:2',
            'max_possible_score' => 'decimal:2',
            'needs_manual_grading' => 'boolean',
            'is_auto_submitted' => 'boolean',
        ];
    }

    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function answers(): HasMany
    {
        return $this->hasMany(QuizAttemptAnswer::class, 'attempt_id');
    }

    /**
     * Recomputes score/status from current answers — called after both
     * auto-grading (submission time) and any manual grade save, so the two
     * paths can never drift out of sync with each other.
     */
    public function recalculate(): void
    {
        $answers = $this->answers()->get();

        $stillPending = $answers->contains(fn ($a) => is_null($a->points_awarded));

        $this->needs_manual_grading = $stillPending;
        $this->score = $stillPending ? null : $answers->sum('points_awarded');
        $this->status = $stillPending ? 'submitted' : 'graded';
        $this->save();
    }
}

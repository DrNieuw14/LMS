<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RubricCriterion extends Model
{
    /**
     * Fixed 4-point scale shared by every criterion in every rubric — the
     * mockup's rubric table has one level header row for the whole table,
     * not a per-criterion scale, so this stays a constant rather than
     * being configurable per rubric.
     */
    public const LEVELS = [
        4 => 'Excellent',
        3 => 'Good',
        2 => 'Satisfactory',
        1 => 'Needs Improvement',
    ];

    protected $fillable = [
        'assignment_id', 'title', 'weight', 'sort_order',
        'excellent_description', 'good_description', 'satisfactory_description', 'needs_improvement_description',
    ];

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class);
    }

    public function grades(): HasMany
    {
        return $this->hasMany(RubricGrade::class);
    }

    public function descriptionForLevel(int $level): ?string
    {
        return match ($level) {
            4 => $this->excellent_description,
            3 => $this->good_description,
            2 => $this->satisfactory_description,
            1 => $this->needs_improvement_description,
            default => null,
        };
    }
}

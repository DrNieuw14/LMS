<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProblemSetItem extends Model
{
    public const TYPES = [
        'short_answer' => 'Short Answer',
        'problem_solving' => 'Problem Solving',
        'computation' => 'Computation',
        'essay' => 'Essay',
    ];

    protected $fillable = ['assignment_id', 'title', 'description', 'type', 'points', 'sort_order'];

    protected function casts(): array
    {
        return [
            'points' => 'decimal:2',
        ];
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class);
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }
}

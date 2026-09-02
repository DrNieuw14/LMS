<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CalendarEvent extends Model
{
    public const TYPES = ['exam', 'event', 'personal'];

    protected $fillable = [
        'title', 'description', 'type', 'course_id', 'created_by', 'starts_at', 'ends_at', 'location',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Personal events are always private; course-less exam/event entries
     * (e.g. a faculty meeting) are also creator-only since there's no
     * enrolled audience to share them with. Anything tied to a course is
     * visible to that course's faculty and enrolled students.
     */
    public function isVisibleTo(User $user): bool
    {
        if ($this->created_by === $user->id) {
            return true;
        }

        if ($this->type === 'personal' || ! $this->course_id) {
            return false;
        }

        return $this->course && $this->course->isViewableBy($user);
    }

    public function isManageableBy(User $user): bool
    {
        return $this->created_by === $user->id;
    }
}

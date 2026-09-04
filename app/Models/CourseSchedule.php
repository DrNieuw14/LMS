<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CourseSchedule extends Model
{
    public const DAYS = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];

    public const SESSION_TYPES = ['Lecture', 'Laboratory'];

    protected $fillable = ['course_id', 'day_of_week', 'session_type', 'start_time', 'end_time', 'room'];

    protected $casts = [
        'start_time' => 'datetime:H:i',
        'end_time' => 'datetime:H:i',
    ];

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function timeRangeLabel(): string
    {
        if (! $this->start_time || ! $this->end_time) {
            return '';
        }

        return $this->start_time->format('g:i A').' – '.$this->end_time->format('g:i A');
    }
}

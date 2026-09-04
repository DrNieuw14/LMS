<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Course extends Model
{
    public const YEAR_LEVELS = ['1st Year', '2nd Year', '3rd Year', '4th Year', '5th Year'];

    public const SEMESTERS = ['1st Semester', '2nd Semester', 'Summer'];

    protected $fillable = [
        'faculty_id', 'code', 'title', 'description', 'program', 'year_level', 'section', 'units',
        'term', 'school_year', 'syllabus_path', 'status', 'join_code',
    ];

    protected static function booted(): void
    {
        static::creating(function (Course $course) {
            $course->join_code ??= self::generateUniqueJoinCode();
        });
    }

    /**
     * 6 chars, uppercase alphanumeric, excludes visually ambiguous
     * characters (0/O, 1/I/L) since this is meant to be read aloud or typed
     * by a student from a shared code, not just copy-pasted.
     */
    public static function generateUniqueJoinCode(): string
    {
        $alphabet = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

        do {
            $code = collect(range(1, 6))->map(fn () => $alphabet[random_int(0, strlen($alphabet) - 1)])->implode('');
        } while (self::where('join_code', $code)->exists());

        return $code;
    }

    public function regenerateJoinCode(): void
    {
        $this->update(['join_code' => self::generateUniqueJoinCode()]);
    }

    public function faculty(): BelongsTo
    {
        return $this->belongsTo(User::class, 'faculty_id');
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(CourseSchedule::class)->orderByRaw(
            "FIELD(day_of_week, 'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday')"
        )->orderBy('start_time');
    }

    public function materials(): HasMany
    {
        return $this->hasMany(CourseMaterial::class)->orderBy('sort_order')->orderBy('created_at');
    }

    public function modules(): HasMany
    {
        return $this->hasMany(CourseModule::class)->orderBy('sort_order')->orderBy('created_at');
    }

    public function announcements(): HasMany
    {
        return $this->hasMany(Announcement::class)->orderByDesc('is_pinned')->latest();
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(Assignment::class)->orderBy('due_at');
    }

    public function quizzes(): HasMany
    {
        return $this->hasMany(Quiz::class)->latest();
    }

    public function questionBank(): HasMany
    {
        return $this->hasMany(QuizQuestion::class)->latest();
    }

    public function students(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'enrollments', 'course_id', 'student_id')
            ->using(Enrollment::class)
            ->withPivot(['id', 'status', 'enrolled_at'])
            ->wherePivot('status', 'enrolled');
    }

    public function isOwnedBy(User $user): bool
    {
        return $this->faculty_id === $user->id;
    }

    public function isViewableBy(User $user): bool
    {
        if ($user->isAdmin() || ($user->isFaculty() && $this->isOwnedBy($user))) {
            return true;
        }

        if ($user->isStudent()) {
            return $this->students()->where('users.id', $user->id)->exists();
        }

        return false;
    }

    public function isManageableBy(User $user): bool
    {
        return $user->isAdmin() || ($user->isFaculty() && $this->isOwnedBy($user));
    }
}

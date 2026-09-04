<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'username',
        'password',
        'role_id',
        'student_number',
        'employee_number',
        'status',
        'photo_path',
        'contact_number',
        'office_location',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function getPhotoUrlAttribute(): ?string
    {
        return $this->photo_path ? asset('storage/'.$this->photo_path) : null;
    }

    public function getInitialsAttribute(): string
    {
        $parts = preg_split('/\s+/', trim($this->name));

        if (count($parts) < 2) {
            return strtoupper(substr($parts[0] ?? '', 0, 2));
        }

        return strtoupper(substr($parts[0], 0, 1).substr($parts[count($parts) - 1], 0, 1));
    }

    /**
     * Named to avoid colliding with Notifiable::notifications(), which
     * assumes Laravel's own morph-shaped notifications table — this app's
     * `notifications` table is a simpler custom shape, queried directly.
     */
    public function appNotifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }

    public function coursesTaught(): HasMany
    {
        return $this->hasMany(Course::class, 'faculty_id');
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class, 'student_id');
    }

    public function coursesEnrolled(): BelongsToMany
    {
        return $this->belongsToMany(Course::class, 'enrollments', 'student_id', 'course_id')
            ->using(Enrollment::class)
            ->withPivot(['status', 'enrolled_at'])
            ->wherePivot('status', 'enrolled');
    }

    public function conversations(): BelongsToMany
    {
        return $this->belongsToMany(Conversation::class, 'conversation_participants')
            ->withPivot(['is_starred', 'is_archived', 'last_read_at'])
            ->withTimestamps();
    }

    public function hasRole(string ...$roles): bool
    {
        $name = $this->role?->name;

        if (! $name) {
            return false;
        }

        foreach ($roles as $role) {
            if (strcasecmp($name, $role) === 0) {
                return true;
            }
        }

        return false;
    }

    public function isFaculty(): bool
    {
        return $this->hasRole('Faculty');
    }

    public function isStudent(): bool
    {
        return $this->hasRole('Student');
    }

    public function isAdmin(): bool
    {
        return $this->hasRole('Admin');
    }
}

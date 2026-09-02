<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Conversation extends Model
{
    protected $fillable = [
        'subject', 'course_id', 'started_by',
    ];

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function starter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'started_by');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class)->orderBy('created_at');
    }

    public function participants(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'conversation_participants')
            ->withPivot(['is_starred', 'is_archived', 'last_read_at'])
            ->withTimestamps();
    }

    public function otherParticipant(User $user): ?User
    {
        return $this->participants->first(fn (User $participant) => $participant->id !== $user->id);
    }

    public function isUnreadFor(User $user): bool
    {
        $pivot = $this->participants->firstWhere('id', $user->id)?->pivot;
        $lastMessage = $this->messages->last();

        if (! $pivot || ! $lastMessage) {
            return false;
        }

        if ($lastMessage->sender_id === $user->id) {
            return false;
        }

        return ! $pivot->last_read_at || $lastMessage->created_at->gt($pivot->last_read_at);
    }
}

<?php

namespace App\Models;

use App\Events\NotificationCreated;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Log;
use Throwable;

class Notification extends Model
{
    protected $fillable = ['user_id', 'type', 'title', 'message', 'url', 'is_read'];

    protected function casts(): array
    {
        return [
            'is_read' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::created(function (Notification $notification) {
            // Live-push is a nice-to-have (the bell dropdown still shows it
            // on next page load via the DB either way) — a broadcaster
            // that's down (e.g. Reverb not started) must never block the
            // action that triggered this notification, especially when
            // creating one per student in a loop.
            try {
                broadcast(new NotificationCreated($notification));
            } catch (Throwable $e) {
                Log::warning('Failed to broadcast notification.created: '.$e->getMessage());
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

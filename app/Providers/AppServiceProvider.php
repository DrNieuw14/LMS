<?php

namespace App\Providers;

use App\Models\Conversation;
use App\Models\Notification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::composer('*', function ($view) {
            $notifications = collect();
            $totalNotifCount = 0;
            $unreadMessagesCount = 0;

            if (Auth::check()) {
                $user = Auth::user();

                $notifications = Notification::where('user_id', $user->id)
                    ->latest()
                    ->limit(10)
                    ->get();

                $totalNotifCount = Notification::where('user_id', $user->id)
                    ->where('is_read', false)
                    ->count();

                // Same "diff conversations against each participant's own
                // last_read_at" check MessageController::index() already
                // uses for its own unread count — kept in sync with that
                // definition of "unread" rather than a second one.
                $unreadMessagesCount = $user->conversations()
                    ->wherePivot('is_archived', false)
                    ->with(['messages' => fn ($q) => $q->latest()->limit(1), 'participants'])
                    ->get()
                    ->filter(fn (Conversation $c) => $c->isUnreadFor($user))
                    ->count();
            }

            $view->with([
                'notifications' => $notifications,
                'totalNotifCount' => $totalNotifCount,
                'unreadMessagesCount' => $unreadMessagesCount,
            ]);
        });
    }
}

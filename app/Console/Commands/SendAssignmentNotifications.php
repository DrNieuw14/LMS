<?php

namespace App\Console\Commands;

use App\Models\Assignment;
use App\Services\AssignmentNotificationService;
use Illuminate\Console\Command;

class SendAssignmentNotifications extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:send-assignment-notifications';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Notify students when a scheduled assignment becomes posted, and remind them 24 hours before it\'s due.';

    public function handle(AssignmentNotificationService $notifier): void
    {
        // Assignments that just became visible (available_from in the past, or none set).
        $posted = Assignment::where(function ($q) {
            $q->whereNull('available_from')->orWhere('available_from', '<=', now());
        })->get();

        foreach ($posted as $assignment) {
            $notifier->notifyPosted($assignment);
        }

        // Assignments due within the next 24 hours.
        $dueSoon = Assignment::whereBetween('due_at', [now(), now()->addDay()])->get();

        foreach ($dueSoon as $assignment) {
            $notifier->notifyDueSoon($assignment);
        }

        $this->info("Checked {$posted->count()} posted and {$dueSoon->count()} due-soon assignments.");
    }
}

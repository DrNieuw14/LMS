<?php

namespace App\Services;

use App\Models\Assignment;
use App\Models\Notification;

class AssignmentNotificationService
{
    /**
     * Notify every enrolled student that an assignment is now visible to
     * them. Safe to call more than once for the same assignment — skips
     * students who already have this notification (matched by user + url +
     * type, since Notification has no direct assignment_id column).
     */
    public function notifyPosted(Assignment $assignment): void
    {
        $assignment->loadMissing('course.students');
        $url = route('assignments.show', [$assignment->course, $assignment]);
        $typeLabel = $assignment->typeMeta()['label'];

        $alreadyNotified = Notification::where('type', 'assignment_posted')
            ->where('url', $url)
            ->pluck('user_id');

        foreach ($assignment->course->students as $student) {
            if ($alreadyNotified->contains($student->id)) {
                continue;
            }

            Notification::create([
                'user_id' => $student->id,
                'type' => 'assignment_posted',
                'title' => "New {$typeLabel} posted",
                'message' => "\"{$assignment->title}\" was posted in {$assignment->course->code}. Due {$assignment->due_at->format('M d, Y g:i A')}.",
                'url' => $url,
            ]);
        }
    }

    /**
     * Notify students who haven't submitted yet that an assignment is due
     * within 24 hours. Safe to call repeatedly (e.g. from a scheduled
     * command) — each student gets this exactly once per assignment.
     */
    public function notifyDueSoon(Assignment $assignment): void
    {
        $assignment->loadMissing('course.students', 'submissions');
        $url = route('assignments.show', [$assignment->course, $assignment]);

        $alreadyNotified = Notification::where('type', 'assignment_due_soon')
            ->where('url', $url)
            ->pluck('user_id');

        $submittedStudentIds = $assignment->submissions->pluck('student_id');

        foreach ($assignment->course->students as $student) {
            if ($alreadyNotified->contains($student->id) || $submittedStudentIds->contains($student->id)) {
                continue;
            }

            Notification::create([
                'user_id' => $student->id,
                'type' => 'assignment_due_soon',
                'title' => 'Assignment due soon',
                'message' => "\"{$assignment->title}\" in {$assignment->course->code} is due {$assignment->due_at->diffForHumans()}.",
                'url' => $url,
            ]);
        }
    }
}

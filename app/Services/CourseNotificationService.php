<?php

namespace App\Services;

use App\Models\Course;
use App\Models\Notification;

/**
 * Fires a one-off notification to every student enrolled in a course.
 * Unlike AssignmentNotificationService, these events (material/quiz/module/
 * announcement created) don't have a "scheduled for later" concept, so
 * there's no dedup/replay concern — this only ever gets called once, right
 * when the thing is created.
 */
class CourseNotificationService
{
    public function notifyEnrolledStudents(Course $course, string $type, string $title, string $message, string $url): void
    {
        $course->loadMissing('students');

        foreach ($course->students as $student) {
            Notification::create([
                'user_id' => $student->id,
                'type' => $type,
                'title' => $title,
                'message' => $message,
                'url' => $url,
            ]);
        }
    }
}

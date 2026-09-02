<?php

namespace App\Services;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

/**
 * Enforces the platform's messaging contact rule: faculty may message a
 * student only if that student is enrolled in one of their courses, and
 * vice versa. No student-to-student or cross-course messaging.
 */
class MessagingService
{
    public function canMessage(User $sender, User $recipient): bool
    {
        if ($sender->id === $recipient->id) {
            return false;
        }

        if ($sender->isFaculty() && $recipient->isStudent()) {
            return Enrollment::where('student_id', $recipient->id)
                ->where('status', 'enrolled')
                ->whereHas('course', fn ($q) => $q->where('faculty_id', $sender->id))
                ->exists();
        }

        if ($sender->isStudent() && $recipient->isFaculty()) {
            return Enrollment::where('student_id', $sender->id)
                ->where('status', 'enrolled')
                ->whereHas('course', fn ($q) => $q->where('faculty_id', $recipient->id))
                ->exists();
        }

        return false;
    }

    /**
     * Courses relevant to this user for messaging purposes: taught courses
     * for faculty, enrolled courses for students.
     */
    public function coursesFor(User $user): Collection
    {
        if ($user->isFaculty()) {
            return $user->coursesTaught()->orderBy('code')->get();
        }

        if ($user->isStudent()) {
            return $user->coursesEnrolled()->orderBy('code')->get();
        }

        return new Collection;
    }

    /**
     * All users this person is allowed to message, across every shared course.
     */
    public function contactsFor(User $user): Collection
    {
        if ($user->isFaculty()) {
            $studentIds = Enrollment::where('status', 'enrolled')
                ->whereHas('course', fn ($q) => $q->where('faculty_id', $user->id))
                ->pluck('student_id')
                ->unique();

            return User::whereIn('id', $studentIds)->orderBy('name')->get();
        }

        if ($user->isStudent()) {
            $facultyIds = Enrollment::where('student_id', $user->id)
                ->where('status', 'enrolled')
                ->with('course')
                ->get()
                ->pluck('course.faculty_id')
                ->filter()
                ->unique();

            return User::whereIn('id', $facultyIds)->orderBy('name')->get();
        }

        return new Collection;
    }

    /**
     * Contacts reachable through one specific course (used to scope the
     * recipient picker once a course is chosen in the compose form).
     */
    public function contactsForCourse(User $user, Course $course): Collection
    {
        if ($user->isFaculty() && $course->faculty_id === $user->id) {
            return $course->students()->orderBy('name')->get();
        }

        if ($user->isStudent() && $user->coursesEnrolled()->where('courses.id', $course->id)->exists()) {
            return $course->faculty ? new Collection([$course->faculty]) : new Collection;
        }

        return new Collection;
    }
}

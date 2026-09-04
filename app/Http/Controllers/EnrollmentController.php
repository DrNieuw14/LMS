<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class EnrollmentController extends Controller
{
    public function index(Request $request): View
    {
        $courses = Course::orderBy('title')->get();

        $selectedCourse = null;
        $roster = collect();

        if ($request->filled('course_id')) {
            $selectedCourse = Course::with('students')->findOrFail($request->integer('course_id'));
            $roster = $selectedCourse->students;
        }

        return view('enrollments.index', [
            'courses' => $courses,
            'selectedCourse' => $selectedCourse,
            'roster' => $roster,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'course_id' => ['required', 'exists:courses,id'],
            'student_number' => ['required', 'string'],
        ]);

        $course = Course::findOrFail($data['course_id']);
        abort_unless($course->isManageableBy(Auth::user()), 403);

        $studentRoleId = Role::where('name', 'Student')->value('id');

        $student = User::where('student_number', $data['student_number'])
            ->where('role_id', $studentRoleId)
            ->first();

        if (! $student) {
            return back()->withErrors(['student_number' => 'No student account found with that student number.'])->withInput();
        }

        $existing = Enrollment::where('course_id', $data['course_id'])
            ->where('student_id', $student->id)
            ->first();

        if ($existing) {
            $existing->update(['status' => 'enrolled', 'enrolled_at' => now()]);
        } else {
            Enrollment::create([
                'course_id' => $data['course_id'],
                'student_id' => $student->id,
                'status' => 'enrolled',
                'enrolled_at' => now(),
            ]);
        }

        return back()->with('status', "{$student->name} enrolled.")->withInput(['course_id' => $data['course_id']]);
    }

    public function destroy(Enrollment $enrollment): RedirectResponse
    {
        abort_unless($enrollment->course->isManageableBy(Auth::user()), 403);

        $courseId = $enrollment->course_id;

        $enrollment->update(['status' => 'dropped']);

        return back()->with('status', 'Student removed from course.')->withInput(['course_id' => $courseId]);
    }

    /**
     * "Remove Selected" on the roster manager — same drop as destroy(), just
     * batched. Silently skips ids that aren't actually enrolled in the given
     * course (already dropped, or don't belong to it) rather than erroring,
     * since a stale/tampered checkbox selection shouldn't block the rest.
     */
    public function bulkDestroy(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'course_id' => ['required', 'exists:courses,id'],
            'student_ids' => ['required', 'array'],
            'student_ids.*' => ['integer'],
        ]);

        $course = Course::findOrFail($data['course_id']);
        abort_unless($course->isManageableBy(Auth::user()), 403);

        $count = Enrollment::where('course_id', $course->id)
            ->where('status', 'enrolled')
            ->whereIn('student_id', $data['student_ids'])
            ->update(['status' => 'dropped']);

        return back()->with('status', "{$count} student(s) removed from course.");
    }
}

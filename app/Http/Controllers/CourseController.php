<?php

namespace App\Http\Controllers;

use App\Models\Course;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class CourseController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();

        if ($user->isFaculty()) {
            $courses = $user->coursesTaught()->latest()->get();
        } elseif ($user->isStudent()) {
            $courses = $user->coursesEnrolled()->latest()->get();
        } else {
            $courses = Course::with('faculty')->latest()->get();
        }

        return view('courses.index', ['courses' => $courses]);
    }

    public function create(): View
    {
        return view('courses.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:20'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'term' => ['required', 'string', 'max:50'],
            'school_year' => ['required', 'string', 'max:20'],
            'status' => ['required', 'in:draft,active,archived'],
        ]);

        $course = Auth::user()->coursesTaught()->create($data);

        return redirect()->route('courses.show', $course)->with('status', 'Course created.');
    }

    public function show(Course $course): View
    {
        $this->authorizeView($course);

        $course->load(['faculty', 'students', 'materials.uploader', 'announcements.poster', 'assignments', 'quizzes']);

        return view('courses.show', ['course' => $course]);
    }

    public function edit(Course $course): View
    {
        $this->authorizeManage($course);

        return view('courses.edit', ['course' => $course]);
    }

    public function update(Request $request, Course $course): RedirectResponse
    {
        $this->authorizeManage($course);

        $data = $request->validate([
            'code' => ['required', 'string', 'max:20'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'term' => ['required', 'string', 'max:50'],
            'school_year' => ['required', 'string', 'max:20'],
            'status' => ['required', 'in:draft,active,archived'],
        ]);

        $course->update($data);

        return redirect()->route('courses.show', $course)->with('status', 'Course updated.');
    }

    public function destroy(Course $course): RedirectResponse
    {
        $this->authorizeManage($course);

        $course->delete();

        return redirect()->route('courses.index')->with('status', 'Course deleted.');
    }

    public function regenerateJoinCode(Course $course): RedirectResponse
    {
        $this->authorizeManage($course);

        $course->regenerateJoinCode();

        return redirect()->route('courses.show', $course)->with('status', 'New join code generated: '.$course->join_code);
    }

    /**
     * Faculty may view only their own courses; Admin may view any; Student
     * only their enrolled courses. Route middleware already restricts this
     * action to the three known roles — this is the per-record check.
     */
    private function authorizeView(Course $course): void
    {
        abort_unless($course->isViewableBy(Auth::user()), 403);
    }

    /**
     * Only the owning Faculty or an Admin may edit/update/delete a course.
     */
    private function authorizeManage(Course $course): void
    {
        abort_unless($course->isManageableBy(Auth::user()), 403);
    }
}

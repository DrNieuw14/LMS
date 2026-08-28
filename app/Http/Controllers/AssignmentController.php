<?php

namespace App\Http\Controllers;

use App\Models\Assignment;
use App\Models\Course;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AssignmentController extends Controller
{
    public function create(Course $course): View
    {
        abort_unless($course->isManageableBy(Auth::user()), 403);

        return view('assignments.create', ['course' => $course]);
    }

    public function store(Request $request, Course $course): RedirectResponse
    {
        abort_unless($course->isManageableBy(Auth::user()), 403);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'instructions' => ['nullable', 'string'],
            'due_at' => ['required', 'date'],
            'max_score' => ['required', 'numeric', 'min:0'],
            'allow_late' => ['nullable', 'boolean'],
        ]);

        $assignment = $course->assignments()->create([
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'instructions' => $data['instructions'] ?? null,
            'due_at' => $data['due_at'],
            'max_score' => $data['max_score'],
            'allow_late' => $request->boolean('allow_late'),
            'created_by' => Auth::id(),
        ]);

        return redirect()->route('assignments.show', [$course, $assignment])->with('status', 'Assignment posted.');
    }

    public function show(Course $course, Assignment $assignment): View
    {
        abort_unless($course->isViewableBy(Auth::user()), 403);
        abort_unless($assignment->course_id === $course->id, 404);

        $user = Auth::user();

        if ($course->isManageableBy($user)) {
            $assignment->load(['submissions.student']);

            return view('assignments.show', ['course' => $course, 'assignment' => $assignment]);
        }

        // Student: only their own submission, if any.
        $mySubmission = $assignment->submissions()->where('student_id', $user->id)->first();

        return view('assignments.submit', ['course' => $course, 'assignment' => $assignment, 'submission' => $mySubmission]);
    }

    public function destroy(Course $course, Assignment $assignment): RedirectResponse
    {
        abort_unless($course->isManageableBy(Auth::user()), 403);
        abort_unless($assignment->course_id === $course->id, 404);

        $assignment->delete();

        return redirect()->route('courses.show', $course)->with('status', 'Assignment deleted.');
    }
}

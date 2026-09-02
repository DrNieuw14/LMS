<?php

namespace App\Http\Controllers;

use App\Models\Assignment;
use App\Models\Course;
use App\Services\AssignmentNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AssignmentController extends Controller
{
    public function __construct(private AssignmentNotificationService $notifier)
    {
    }

    public function create(Course $course): View
    {
        abort_unless($course->isManageableBy(Auth::user()), 403);

        return view('assignments.create', [
            'course' => $course,
            'modules' => $course->modules,
            'presetType' => request()->query('type'),
        ]);
    }

    public function store(Request $request, Course $course): RedirectResponse
    {
        abort_unless($course->isManageableBy(Auth::user()), 403);

        $data = $request->validate([
            'type' => ['required', Rule::in(Assignment::ESSENTIAL_TYPES)],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'instructions' => ['nullable', 'string'],
            'available_from' => ['nullable', 'date'],
            'due_at' => ['required', 'date', 'after:available_from'],
            'max_score' => ['required', 'numeric', 'min:0'],
            'allow_late' => ['nullable', 'boolean'],
            'course_module_id' => ['nullable', 'exists:course_modules,id'],
            'save_as_draft' => ['nullable', 'boolean'],
        ]);

        $isDraft = $request->boolean('save_as_draft');

        $assignment = $course->assignments()->create([
            'type' => $data['type'],
            'status' => $isDraft ? 'draft' : 'active',
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'instructions' => $data['instructions'] ?? null,
            'available_from' => $data['available_from'] ?? null,
            'due_at' => $data['due_at'],
            'max_score' => $data['max_score'],
            'allow_late' => $request->boolean('allow_late'),
            'course_module_id' => $data['course_module_id'] ?? null,
            'created_by' => Auth::id(),
        ]);

        if ($assignment->isPosted()) {
            $this->notifier->notifyPosted($assignment);
        }

        $statusMessage = $isDraft ? 'Assignment saved as draft.' : 'Assignment posted.';

        return redirect()->route('assignments.show', [$course, $assignment])->with('status', $statusMessage);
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

        if (! $assignment->isPosted()) {
            $message = $assignment->available_from
                ? 'That assignment isn\'t posted yet — check back on '.$assignment->available_from->format('M d, Y g:i A').'.'
                : 'That assignment isn\'t posted yet.';

            return redirect()->route('courses.show', $course)->with('status', $message);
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

    public function publish(Course $course, Assignment $assignment): RedirectResponse
    {
        abort_unless($course->isManageableBy(Auth::user()), 403);
        abort_unless($assignment->course_id === $course->id, 404);

        $assignment->update(['status' => 'active']);

        if ($assignment->isPosted()) {
            $this->notifier->notifyPosted($assignment);
        }

        return back()->with('status', 'Assignment published.');
    }

    public function archive(Course $course, Assignment $assignment): RedirectResponse
    {
        abort_unless($course->isManageableBy(Auth::user()), 403);
        abort_unless($assignment->course_id === $course->id, 404);

        $assignment->update(['status' => 'archived']);

        return back()->with('status', 'Assignment archived.');
    }

    public function restore(Course $course, Assignment $assignment): RedirectResponse
    {
        abort_unless($course->isManageableBy(Auth::user()), 403);
        abort_unless($assignment->course_id === $course->id, 404);

        $assignment->update(['status' => 'active']);

        return back()->with('status', 'Assignment restored.');
    }
}

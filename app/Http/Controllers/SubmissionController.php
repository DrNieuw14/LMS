<?php

namespace App\Http\Controllers;

use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Course;
use App\Models\Notification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SubmissionController extends Controller
{
    public function store(Request $request, Course $course, Assignment $assignment): RedirectResponse
    {
        $user = Auth::user();
        abort_unless($user->isStudent() && $course->isViewableBy($user), 403);
        abort_unless($assignment->course_id === $course->id, 404);

        if (! $assignment->allow_late) {
            abort_unless(! $assignment->isPastDue(), 403, 'This assignment no longer accepts submissions.');
        }

        $data = $request->validate([
            'text_content' => ['nullable', 'string'],
            'file' => ['nullable', 'file', 'max:20480'],
        ]);

        if (empty($data['text_content']) && ! $request->hasFile('file')) {
            return back()->withErrors(['file' => 'Provide a file or text submission.'])->withInput();
        }

        $existing = AssignmentSubmission::where('assignment_id', $assignment->id)
            ->where('student_id', $user->id)
            ->first();

        $filePath = $existing?->file_path;

        if ($request->hasFile('file')) {
            if ($filePath) {
                Storage::disk('local')->delete($filePath);
            }
            $filePath = $request->file('file')->store("submissions/{$assignment->id}", 'local');
        }

        $attributes = [
            'file_path' => $filePath,
            'text_content' => $data['text_content'] ?? null,
            'submitted_at' => now(),
            'is_late' => $assignment->isPastDue(),
            // A resubmission after grading needs a fresh look, not a stale score.
            'score' => null,
            'feedback' => null,
            'graded_by' => null,
            'graded_at' => null,
        ];

        if ($existing) {
            $existing->update($attributes);
        } else {
            AssignmentSubmission::create($attributes + [
                'assignment_id' => $assignment->id,
                'student_id' => $user->id,
            ]);
        }

        Notification::create([
            'user_id' => $course->faculty_id,
            'type' => 'submission_received',
            'title' => $existing ? 'Assignment resubmitted' : 'New submission received',
            'message' => "{$user->name} ".($existing ? 're' : '')."submitted \"{$assignment->title}\" in {$course->code}.",
            'url' => route('assignments.show', [$course, $assignment]),
        ]);

        return back()->with('status', 'Submission saved.');
    }

    public function grade(Request $request, Course $course, Assignment $assignment, AssignmentSubmission $submission): RedirectResponse
    {
        abort_unless($course->isManageableBy(Auth::user()), 403);
        abort_unless($assignment->course_id === $course->id, 404);
        abort_unless($submission->assignment_id === $assignment->id, 404);

        $data = $request->validate([
            'score' => ['required', 'numeric', 'min:0', 'max:'.$assignment->max_score],
            'feedback' => ['nullable', 'string'],
        ]);

        $submission->update([
            'score' => $data['score'],
            'feedback' => $data['feedback'] ?? null,
            'graded_by' => Auth::id(),
            'graded_at' => now(),
        ]);

        Notification::create([
            'user_id' => $submission->student_id,
            'type' => 'assignment_graded',
            'title' => 'Assignment graded',
            'message' => "\"{$assignment->title}\" was graded: {$data['score']}/{$assignment->max_score}.",
            'url' => route('assignments.show', [$course, $assignment]),
        ]);

        return back()->with('status', 'Grade saved.');
    }

    public function download(Course $course, Assignment $assignment, AssignmentSubmission $submission): StreamedResponse
    {
        $user = Auth::user();
        $canAccess = $course->isManageableBy($user) || $submission->student_id === $user->id;

        abort_unless($canAccess, 403);
        abort_unless($assignment->course_id === $course->id, 404);
        abort_unless($submission->assignment_id === $assignment->id, 404);
        abort_unless($submission->file_path, 404);

        return Storage::disk('local')->download($submission->file_path);
    }
}

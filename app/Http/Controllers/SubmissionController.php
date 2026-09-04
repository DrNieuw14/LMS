<?php

namespace App\Http\Controllers;

use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Course;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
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
            'text_content' => ['nullable', 'string', 'max:5000'],
            'file' => [$assignment->allow_file_submission ? 'nullable' : 'prohibited', 'file', 'max:20480'],
            'url' => [$assignment->allow_url_submission ? 'nullable' : 'prohibited', 'url', 'max:2048'],
        ]);

        if (empty($data['text_content']) && ! $request->hasFile('file') && empty($data['url'])) {
            return back()->withErrors(['file' => 'Provide a file, a link, or a text submission.'])->withInput();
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
            'url' => $data['url'] ?? null,
            'text_content' => $data['text_content'] ?? null,
            'submitted_at' => now(),
            'is_late' => $assignment->isPastDue(),
            // A resubmission after grading needs a fresh look, not a stale score.
            'score' => null,
            'feedback' => null,
            'graded_by' => null,
            'graded_at' => null,
            // A genuine (even late) submission always supersedes an earlier
            // auto-zero placeholder from the missed-deadline sweep.
            'auto_scored' => false,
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
            'participation_level' => ['nullable', Rule::in(array_keys(Assignment::PARTICIPATION_LEVELS))],
        ]);

        $submission->update([
            'score' => $data['score'],
            'feedback' => $data['feedback'] ?? null,
            'participation_level' => $assignment->type === 'recitation' ? ($data['participation_level'] ?? null) : $submission->participation_level,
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

    /**
     * Recitation is faculty-recorded, not student-submitted — a student may
     * have no AssignmentSubmission row at all yet, so (unlike grade()) this
     * doesn't bind an existing submission; it creates one on first record
     * and updates it on every re-record.
     */
    public function recordParticipation(Request $request, Course $course, Assignment $assignment, User $student): RedirectResponse
    {
        abort_unless($course->isManageableBy(Auth::user()), 403);
        abort_unless($assignment->course_id === $course->id, 404);
        abort_unless($assignment->type === 'recitation', 404);
        abort_unless($course->students()->where('users.id', $student->id)->exists(), 404);

        $data = $request->validate([
            'participation_level' => ['nullable', Rule::in(array_keys(Assignment::PARTICIPATION_LEVELS))],
            'score' => ['required', 'numeric', 'min:0', 'max:'.$assignment->max_score],
            'remarks' => ['nullable', 'string', 'max:1000'],
        ]);

        AssignmentSubmission::updateOrCreate(
            ['assignment_id' => $assignment->id, 'student_id' => $student->id],
            [
                'participation_level' => $data['participation_level'] ?? null,
                'score' => $data['score'],
                'feedback' => $data['remarks'] ?? null,
                'submitted_at' => now(),
                'is_late' => false,
                'graded_by' => Auth::id(),
                'graded_at' => now(),
            ]
        );

        return back()->with('status', 'Participation recorded.');
    }

    public function gradeWithRubric(Request $request, Course $course, Assignment $assignment, AssignmentSubmission $submission): RedirectResponse
    {
        abort_unless($course->isManageableBy(Auth::user()), 403);
        abort_unless($assignment->course_id === $course->id, 404);
        abort_unless($submission->assignment_id === $assignment->id, 404);
        abort_unless($assignment->hasRubric(), 404);

        $criterionIds = $assignment->rubricCriteria->pluck('id')->all();

        $data = $request->validate([
            'levels' => ['required', 'array'],
            'levels.*' => ['required', 'integer', 'min:1', 'max:4'],
            'feedback' => ['nullable', 'string'],
        ]);

        // Only accept levels for this assignment's own criteria.
        $levels = array_intersect_key($data['levels'], array_flip($criterionIds));

        if (count($levels) !== count($criterionIds)) {
            return back()->withErrors(['levels' => 'Select a level for every criterion.'])->withInput();
        }

        foreach ($levels as $criterionId => $level) {
            $submission->rubricGrades()->updateOrCreate(
                ['rubric_criterion_id' => $criterionId],
                ['level_achieved' => $level]
            );
        }

        $score = $assignment->scoreFromRubricLevels($levels);

        $submission->update([
            'score' => $score,
            'feedback' => $data['feedback'] ?? null,
            'graded_by' => Auth::id(),
            'graded_at' => now(),
        ]);

        Notification::create([
            'user_id' => $submission->student_id,
            'type' => 'assignment_graded',
            'title' => 'Performance task graded',
            'message' => "\"{$assignment->title}\" was graded: {$score}/{$assignment->max_score}.",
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

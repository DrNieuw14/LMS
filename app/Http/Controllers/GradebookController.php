<?php

namespace App\Http\Controllers;

use App\Models\AssignmentSubmission;
use App\Models\Course;
use App\Models\QuizAttempt;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class GradebookController extends Controller
{
    public function index(Request $request): View
    {
        $user = Auth::user();

        if ($user->isStudent()) {
            return $this->studentGrades($request, $user);
        }

        abort_unless($user->isFaculty() || $user->isAdmin(), 403);

        return $this->courseMatrix($request, $user);
    }

    /**
     * Same shape as courseMatrix() below — a course selector, then one
     * course's activities — just rendered as one row per activity instead
     * of one row per student, since a student only ever needs their own
     * row of that matrix.
     */
    private function studentGrades(Request $request, User $user): View
    {
        $courses = $user->coursesEnrolled()->orderBy('code')->get();

        $selectedId = $request->query('course_id', $courses->first()?->id);
        $course = $selectedId ? $courses->firstWhere('id', (int) $selectedId) : null;

        $activities = collect();

        if ($course) {
            $course->load([
                'assignments' => fn ($q) => $q->where('status', 'active'),
                'assignments.submissions' => fn ($q) => $q->where('student_id', $user->id),
                'quizzes' => fn ($q) => $q->where('status', 'active'),
                'quizzes.attempts' => fn ($q) => $q->where('student_id', $user->id),
            ]);

            foreach ($course->assignments as $assignment) {
                $submission = $assignment->submissions->first();

                $activities->push((object) [
                    'type' => 'Assignment',
                    'badge' => 'bg-blue-100 text-blue-700',
                    'title' => $assignment->title,
                    'max' => (float) $assignment->max_score,
                    'score' => $submission && $submission->score !== null ? (float) $submission->score : null,
                    'status' => ! $submission ? 'missing' : ($submission->score === null ? 'pending' : 'graded'),
                    'autoScored' => $submission?->auto_scored ?? false,
                    'feedback' => $submission?->feedback,
                    'date' => $submission?->graded_at ?? $assignment->due_at,
                ]);
            }

            foreach ($course->quizzes as $quiz) {
                $attempt = $quiz->attempts->sortByDesc('score')->first();

                $activities->push((object) [
                    'type' => $quiz->typeMeta()['label'],
                    'badge' => 'bg-purple-100 text-purple-700',
                    'title' => $quiz->title,
                    'max' => (float) ($attempt->max_possible_score ?? $quiz->totalPoints()),
                    'score' => $attempt && ! $attempt->needs_manual_grading ? (float) $attempt->score : null,
                    'status' => ! $attempt ? 'missing' : ($attempt->needs_manual_grading ? 'pending' : 'graded'),
                    'autoScored' => $attempt?->is_auto_submitted ?? false,
                    'feedback' => null,
                    'date' => $attempt?->submitted_at,
                ]);
            }

            $activities = $activities->sortBy('date')->values();
        }

        $graded = $activities->filter(fn ($a) => $a->status === 'graded' && $a->max > 0);
        $courseAverage = $graded->isNotEmpty()
            ? round($graded->avg(fn ($a) => ($a->score / $a->max) * 100), 1)
            : null;

        return view('gradebook.student', [
            'courses' => $courses,
            'course' => $course,
            'activities' => $activities,
            'courseAverage' => $courseAverage,
            'recentGrades' => $this->recentGradesAcrossCourses($user, $courses->pluck('id')),
        ]);
    }

    /**
     * A compact "everything recently graded, any course" feed — kept
     * alongside the per-course table above since narrowing to one course
     * at a time (to match the faculty gradebook's own shape) would
     * otherwise bury a fresh grade in a course the student isn't currently
     * looking at.
     */
    private function recentGradesAcrossCourses(User $user, $courseIds)
    {
        $assignmentGrades = AssignmentSubmission::where('student_id', $user->id)
            ->whereNotNull('score')
            ->whereHas('assignment', fn ($q) => $q->whereIn('course_id', $courseIds))
            ->with('assignment.course')
            ->get()
            ->map(fn (AssignmentSubmission $s) => (object) [
                'type' => 'Assignment',
                'badge' => 'bg-blue-100 text-blue-700',
                'title' => $s->assignment->title,
                'course' => $s->assignment->course,
                'score' => (float) $s->score,
                'max' => (float) $s->assignment->max_score,
                'autoScored' => $s->auto_scored,
                'graded_at' => $s->graded_at,
            ]);

        $quizGrades = QuizAttempt::where('student_id', $user->id)
            ->whereNotNull('score')
            ->where('needs_manual_grading', false)
            ->whereHas('quiz', fn ($q) => $q->whereIn('course_id', $courseIds))
            ->with('quiz.course')
            ->get()
            ->map(fn (QuizAttempt $a) => (object) [
                'type' => 'Quiz',
                'badge' => 'bg-purple-100 text-purple-700',
                'title' => $a->quiz->title,
                'course' => $a->quiz->course,
                'score' => (float) $a->score,
                'max' => (float) $a->max_possible_score,
                'autoScored' => $a->is_auto_submitted,
                'graded_at' => $a->submitted_at,
            ]);

        return $assignmentGrades->concat($quizGrades)->sortByDesc('graded_at')->take(8)->values();
    }

    private function courseMatrix(Request $request, User $user): View
    {
        $courses = $user->isAdmin()
            ? Course::with('faculty')->orderBy('code')->get()
            : $user->coursesTaught()->orderBy('code')->get();

        $selectedId = $request->query('course_id', $courses->first()?->id);
        $course = $courses->firstWhere('id', (int) $selectedId);

        if ($course) {
            abort_unless($course->isManageableBy($user), 403);
            $course->load(['students', 'assignments.submissions', 'quizzes.attempts']);
        }

        return view('gradebook.index', [
            'courses' => $courses,
            'course' => $course,
        ]);
    }
}

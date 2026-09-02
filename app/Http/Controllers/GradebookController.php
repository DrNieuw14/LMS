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
            return $this->studentGrades($user);
        }

        abort_unless($user->isFaculty() || $user->isAdmin(), 403);

        return $this->courseMatrix($request, $user);
    }

    private function studentGrades(User $user): View
    {
        $courseIds = $user->coursesEnrolled()->pluck('courses.id');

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
                'feedback' => $s->feedback,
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
                'feedback' => null,
                'graded_at' => $a->submitted_at,
            ]);

        $grades = $assignmentGrades->concat($quizGrades)->sortByDesc('graded_at')->values();

        $average = $grades->isNotEmpty()
            ? round($grades->filter(fn ($g) => $g->max > 0)->avg(fn ($g) => ($g->score / $g->max) * 100), 1)
            : null;

        return view('gradebook.student', [
            'grades' => $grades,
            'average' => $average,
        ]);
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

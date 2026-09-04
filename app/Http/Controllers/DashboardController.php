<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Course;
use App\Models\CourseSchedule;
use App\Models\Enrollment;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();

        if ($user->isFaculty()) {
            return $this->facultyDashboard($user);
        }

        if ($user->isStudent()) {
            return $this->studentDashboard($user);
        }

        if ($user->isAdmin()) {
            return $this->adminDashboard();
        }

        abort(403, 'Your account has no assigned role. Contact an administrator.');
    }

    private function facultyDashboard(User $user): View
    {
        $courses = $user->coursesTaught()
            ->withCount(['students', 'materials as lessons_count', 'assignments', 'quizzes'])
            ->latest()
            ->get();
        $courseIds = $courses->pluck('id');

        $ungradedSubmissions = AssignmentSubmission::whereNull('score')
            ->whereHas('assignment', fn ($q) => $q->whereIn('course_id', $courseIds))
            ->with(['assignment.course', 'student'])
            ->latest('submitted_at')
            ->limit(10)
            ->get();

        $pendingQuizAttempts = QuizAttempt::where('needs_manual_grading', true)
            ->whereHas('quiz', fn ($q) => $q->whereIn('course_id', $courseIds))
            ->with(['quiz.course', 'student'])
            ->limit(10)
            ->get();

        $upcomingAssignments = Assignment::whereIn('course_id', $courseIds)
            ->where('due_at', '>=', now())
            ->with('course')
            ->orderBy('due_at')
            ->limit(5)
            ->get();

        $announcements = Announcement::whereIn('course_id', $courseIds)
            ->with('course')
            ->latest()
            ->limit(5)
            ->get();

        $dueThisWeekCount = Assignment::whereIn('course_id', $courseIds)
            ->whereBetween('due_at', [now(), now()->addDays(7)])
            ->count();

        $todaysSchedule = CourseSchedule::whereIn('course_id', $courseIds)
            ->where('day_of_week', now()->format('l'))
            ->with('course')
            ->orderBy('start_time')
            ->get();

        $progressSnapshot = $this->progressSnapshot($courseIds);

        return view('dashboard.faculty', [
            'courses' => $courses,
            'ungradedSubmissions' => $ungradedSubmissions,
            'pendingQuizAttempts' => $pendingQuizAttempts,
            'upcomingAssignments' => $upcomingAssignments,
            'announcements' => $announcements,
            'dueThisWeekCount' => $dueThisWeekCount,
            'todaysSchedule' => $todaysSchedule,
            'progressSnapshot' => $progressSnapshot,
        ]);
    }

    /**
     * A light teaser for the "Student Progress" card — just enough to be
     * real and worth clicking into Learning Analytics for the full,
     * per-course breakdown (at-risk list, weekly trend, module progress).
     * Deliberately doesn't recompute AnalyticsController's per-student
     * at-risk heuristic here — that's course-scoped there for a reason,
     * and duplicating it across every one of a faculty's courses on every
     * dashboard load isn't worth it just for a summary card.
     */
    private function progressSnapshot($courseIds): array
    {
        $assignmentScores = AssignmentSubmission::whereHas('assignment', fn ($q) => $q->whereIn('course_id', $courseIds))
            ->whereNotNull('score')
            ->with('assignment')
            ->get()
            ->filter(fn ($s) => (float) $s->assignment->max_score > 0)
            ->map(fn ($s) => ((float) $s->score / (float) $s->assignment->max_score) * 100);

        $quizScores = QuizAttempt::whereHas('quiz', fn ($q) => $q->whereIn('course_id', $courseIds))
            ->whereNotNull('score')
            ->where('needs_manual_grading', false)
            ->get()
            ->filter(fn ($a) => (float) $a->max_possible_score > 0)
            ->map(fn ($a) => ((float) $a->score / (float) $a->max_possible_score) * 100);

        $allScores = $assignmentScores->concat($quizScores);

        $gradedThisWeek = AssignmentSubmission::whereHas('assignment', fn ($q) => $q->whereIn('course_id', $courseIds))
            ->where('graded_at', '>=', now()->subDays(7))
            ->count()
            + QuizAttempt::whereHas('quiz', fn ($q) => $q->whereIn('course_id', $courseIds))
            ->where('submitted_at', '>=', now()->subDays(7))
            ->where('needs_manual_grading', false)
            ->count();

        return [
            'averageScore' => $allScores->isNotEmpty() ? round($allScores->avg(), 1) : null,
            'gradedThisWeek' => $gradedThisWeek,
        ];
    }

    private function studentDashboard(User $user): View
    {
        $courses = $user->coursesEnrolled()
            ->with('faculty')
            ->withCount(['materials as lessons_count'])
            ->get();
        $courseIds = $courses->pluck('id');

        $courseStats = $courses->mapWithKeys(fn ($course) => [$course->id => $this->courseProgressFor($course, $user)]);

        $kpis = [
            'enrolledCourses' => $courses->count(),
            'pendingActivities' => $courseStats->sum('pending'),
            'dueSoon' => $courseStats->sum('dueSoon'),
            'overallProgress' => $this->overallProgress($courseStats),
        ];

        $upcomingDeadlines = $this->upcomingDeadlinesFor($user, $courseIds);
        $todaysSchedule = $this->todaysScheduleFor($courseIds);

        $announcements = Announcement::whereIn('course_id', $courseIds)
            ->with('course')
            ->latest()
            ->limit(5)
            ->get();

        $recentGrades = AssignmentSubmission::where('student_id', $user->id)
            ->whereNotNull('score')
            ->whereHas('assignment', fn ($q) => $q->whereIn('course_id', $courseIds))
            ->with('assignment.course')
            ->latest('graded_at')
            ->limit(5)
            ->get();

        return view('dashboard.student', [
            'courses' => $courses,
            'courseStats' => $courseStats,
            'kpis' => $kpis,
            'upcomingDeadlines' => $upcomingDeadlines,
            'todaysSchedule' => $todaysSchedule,
            'announcements' => $announcements,
            'recentGrades' => $recentGrades,
        ]);
    }

    /**
     * One enrolled course's standing for this student: how many of its
     * currently-posted assignments/quizzes have been turned in, how many
     * are still open and due within a week, and a completion-rate style
     * "progress" percent — same (completed / assigned) proxy used
     * elsewhere in this app (ReportController, Learning Analytics), not a
     * stored or literal "progress" value.
     */
    private function courseProgressFor(Course $course, User $user): array
    {
        $assignments = Assignment::where('course_id', $course->id)->where('status', 'active')->get();
        $quizzes = Quiz::where('course_id', $course->id)->where('status', 'active')->get();
        $total = $assignments->count() + $quizzes->count();

        $submittedAssignmentIds = AssignmentSubmission::where('student_id', $user->id)
            ->whereIn('assignment_id', $assignments->pluck('id'))
            ->whereNotNull('submitted_at')
            ->pluck('assignment_id');

        $attemptedQuizIds = QuizAttempt::where('student_id', $user->id)
            ->whereIn('quiz_id', $quizzes->pluck('id'))
            ->whereNotNull('submitted_at')
            ->pluck('quiz_id')
            ->unique();

        $completed = $submittedAssignmentIds->count() + $attemptedQuizIds->count();

        $pendingAssignments = $assignments->whereNotIn('id', $submittedAssignmentIds);
        $pendingQuizzes = $quizzes->whereNotIn('id', $attemptedQuizIds)->filter(fn ($q) => $q->isAvailable());

        $dueSoon = $pendingAssignments->filter(fn ($a) => $a->due_at && $a->due_at->between(now(), now()->addDays(7)))->count()
            + $pendingQuizzes->filter(fn ($q) => $q->available_until && $q->available_until->between(now(), now()->addDays(7)))->count();

        return [
            'total' => $total,
            'completed' => $completed,
            'pending' => max($total - $completed, 0),
            'dueSoon' => $dueSoon,
            'progress' => $total > 0 ? round(($completed / $total) * 100) : null,
        ];
    }

    private function overallProgress($courseStats): ?int
    {
        $total = $courseStats->sum('total');
        $completed = $courseStats->sum('completed');

        return $total > 0 ? (int) round(($completed / $total) * 100) : null;
    }

    /**
     * Assignments and quizzes with a real, still-open deadline the student
     * hasn't cleared yet, merged into one list. A quiz with no
     * available_until has no real deadline to show here.
     */
    private function upcomingDeadlinesFor(User $user, $courseIds)
    {
        $assignments = Assignment::whereIn('course_id', $courseIds)
            ->where('status', 'active')
            ->where('due_at', '>=', now())
            ->where(fn ($q) => $q->whereNull('available_from')->orWhere('available_from', '<=', now()))
            ->whereDoesntHave('submissions', fn ($q) => $q->where('student_id', $user->id)->whereNotNull('submitted_at'))
            ->with('course')
            ->get()
            ->map(fn ($a) => (object) [
                'title' => $a->title,
                'course' => $a->course,
                'type' => $a->typeMeta()['label'],
                'due_at' => $a->due_at,
                'url' => route('assignments.show', [$a->course, $a]),
            ]);

        $quizzes = Quiz::whereIn('course_id', $courseIds)
            ->where('status', 'active')
            ->whereNotNull('available_until')
            ->where('available_until', '>=', now())
            ->with('course')
            ->get()
            ->filter(fn ($q) => $q->isAvailable())
            ->filter(fn ($q) => QuizAttempt::where('quiz_id', $q->id)->where('student_id', $user->id)->count() < $q->max_attempts)
            ->map(fn ($q) => (object) [
                'title' => $q->title,
                'course' => $q->course,
                'type' => $q->typeMeta()['label'],
                'due_at' => $q->available_until,
                'url' => route('quiz-attempts.take', [$q->course, $q]),
            ]);

        return $assignments->concat($quizzes)->sortBy('due_at')->take(5)->values();
    }

    /**
     * Today's class meetings (real CourseSchedule rows, same source as the
     * faculty dashboard's own "Today's Schedule") merged with anything due
     * today, so a student sees both "where to be" and "what's due" on one
     * timeline.
     */
    private function todaysScheduleFor($courseIds)
    {
        $classEntries = CourseSchedule::whereIn('course_id', $courseIds)
            ->where('day_of_week', now()->format('l'))
            ->with('course')
            ->get()
            ->map(fn ($s) => (object) [
                'time' => $s->start_time,
                'title' => $s->course->code.' – '.$s->course->title,
                'subtitle' => $s->session_type,
                'meta' => $s->room,
                'color' => $s->session_type === 'Laboratory' ? 'orange' : 'green',
            ]);

        $dueAssignments = Assignment::whereIn('course_id', $courseIds)
            ->where('status', 'active')
            ->whereDate('due_at', now()->toDateString())
            ->get()
            ->map(fn ($a) => (object) [
                'time' => $a->due_at,
                'title' => $a->title,
                'subtitle' => 'Deadline',
                'meta' => 'Online',
                'color' => 'red',
            ]);

        $dueQuizzes = Quiz::whereIn('course_id', $courseIds)
            ->where('status', 'active')
            ->whereNotNull('available_until')
            ->whereDate('available_until', now()->toDateString())
            ->get()
            ->map(fn ($q) => (object) [
                'time' => $q->available_until,
                'title' => $q->title,
                'subtitle' => 'Deadline',
                'meta' => 'Online',
                'color' => 'red',
            ]);

        return $classEntries->concat($dueAssignments)->concat($dueQuizzes)->sortBy('time')->values();
    }

    private function adminDashboard(): View
    {
        $totalCourses = Course::count();
        $activeCourses = Course::where('status', 'active')->count();
        $totalStudents = User::whereHas('role', fn ($q) => $q->where('name', 'Student'))->count();
        $totalFaculty = User::whereHas('role', fn ($q) => $q->where('name', 'Faculty'))->count();
        $totalEnrollments = Enrollment::where('status', 'enrolled')->count();

        $recentCourses = Course::with('faculty')->withCount(['students', 'enrollments'])->latest()->limit(5)->get();

        return view('dashboard.admin', [
            'totalCourses' => $totalCourses,
            'activeCourses' => $activeCourses,
            'totalStudents' => $totalStudents,
            'totalFaculty' => $totalFaculty,
            'totalEnrollments' => $totalEnrollments,
            'recentCourses' => $recentCourses,
        ]);
    }
}

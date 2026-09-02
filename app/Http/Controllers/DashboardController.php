<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Course;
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

        return view('dashboard.faculty', [
            'courses' => $courses,
            'ungradedSubmissions' => $ungradedSubmissions,
            'pendingQuizAttempts' => $pendingQuizAttempts,
            'upcomingAssignments' => $upcomingAssignments,
            'announcements' => $announcements,
            'dueThisWeekCount' => $dueThisWeekCount,
        ]);
    }

    private function studentDashboard(User $user): View
    {
        $courses = $user->coursesEnrolled()->with('faculty')->get();
        $courseIds = $courses->pluck('id');

        $upcomingAssignments = Assignment::whereIn('course_id', $courseIds)
            ->where('due_at', '>=', now())
            ->where(fn ($q) => $q->whereNull('available_from')->orWhere('available_from', '<=', now()))
            ->whereDoesntHave('submissions', fn ($q) => $q->where('student_id', $user->id))
            ->with('course')
            ->orderBy('due_at')
            ->limit(5)
            ->get();

        $openQuizzes = Quiz::whereIn('course_id', $courseIds)
            ->with('course')
            ->get()
            ->filter(fn ($quiz) => $quiz->isAvailable())
            ->take(5);

        $recentGrades = AssignmentSubmission::where('student_id', $user->id)
            ->whereNotNull('score')
            ->whereHas('assignment', fn ($q) => $q->whereIn('course_id', $courseIds))
            ->with('assignment.course')
            ->latest('graded_at')
            ->limit(5)
            ->get();

        return view('dashboard.student', [
            'courses' => $courses,
            'upcomingAssignments' => $upcomingAssignments,
            'openQuizzes' => $openQuizzes,
            'recentGrades' => $recentGrades,
        ]);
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

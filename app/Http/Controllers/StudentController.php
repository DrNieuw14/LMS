<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StudentController extends Controller
{
    public function index(Request $request): View
    {
        $user = Auth::user();
        abort_unless($user->isFaculty(), 403);

        $courses = $user->coursesTaught()->orderBy('code')->get();
        $courseIds = $courses->pluck('id');

        $courseId = $request->query('course_id');
        $course = $courseId ? $courses->firstWhere('id', (int) $courseId) : null;

        // A course_id that doesn't resolve to one of this faculty's own
        // courses (typo, stale link, tampered query string) just falls back
        // to the plain cross-course view below rather than 404ing.
        if ($course) {
            return $this->courseRoster($request, $course);
        }

        $search = $request->query('search');

        $studentsQuery = User::whereHas('coursesEnrolled', fn ($q) => $q->whereIn('courses.id', $courseIds))
            ->with(['coursesEnrolled' => fn ($q) => $q->whereIn('courses.id', $courseIds)]);

        if ($search) {
            $studentsQuery->where(fn ($q) => $q->where('name', 'like', "%{$search}%")
                ->orWhere('student_number', 'like', "%{$search}%"));
        }

        $students = $studentsQuery->orderBy('name')->get();

        return view('students.index', [
            'course' => null,
            'courses' => $courses,
            'students' => $students,
            'stats' => [
                'total' => $students->count(),
                'enrollments' => $students->sum(fn (User $s) => $s->coursesEnrolled->count()),
            ],
        ]);
    }

    /**
     * The per-course roster manager — everything the "Students" sidebar
     * page shows once a specific course is selected: search/status
     * filtering, tab counts, and the paginated enrollment list the view
     * renders as the roster table.
     */
    private function courseRoster(Request $request, Course $course): View
    {
        $search = $request->query('search');
        $status = $request->query('status', 'all');

        $baseQuery = Enrollment::where('course_id', $course->id);

        $counts = [
            'all' => (clone $baseQuery)->count(),
            'enrolled' => (clone $baseQuery)->where('status', 'enrolled')->count(),
            'dropped' => (clone $baseQuery)->where('status', 'dropped')->count(),
        ];

        $rosterQuery = Enrollment::where('course_id', $course->id)->with('student');

        if (in_array($status, ['enrolled', 'dropped'], true)) {
            $rosterQuery->where('status', $status);
        }

        if ($search) {
            $rosterQuery->whereHas('student', fn ($q) => $q->where('name', 'like', "%{$search}%")
                ->orWhere('username', 'like', "%{$search}%")
                ->orWhere('student_number', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%"));
        }

        $roster = $rosterQuery->orderBy('enrolled_at', 'desc')->paginate(10)->withQueryString();

        return view('students.index', [
            'course' => $course,
            'courses' => Auth::user()->coursesTaught()->orderBy('code')->get(),
            'roster' => $roster,
            'counts' => $counts,
            'status' => $status,
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $data = $request->validate(['course_id' => ['required', 'exists:courses,id']]);

        $course = Course::findOrFail($data['course_id']);
        abort_unless($course->isManageableBy(Auth::user()), 403);

        $enrollments = Enrollment::where('course_id', $course->id)->with('student')->orderBy('enrolled_at')->get();

        $filename = str_replace(' ', '_', $course->code).'_students.csv';

        return response()->streamDownload(function () use ($enrollments) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Name', 'Username', 'Student Number', 'Email', 'Status', 'Date Enrolled']);

            foreach ($enrollments as $enrollment) {
                fputcsv($handle, [
                    $enrollment->student->name,
                    $enrollment->student->username,
                    $enrollment->student->student_number,
                    $enrollment->student->email,
                    ucfirst($enrollment->status),
                    optional($enrollment->enrolled_at)->format('Y-m-d H:i'),
                ]);
            }

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv']);
    }
}

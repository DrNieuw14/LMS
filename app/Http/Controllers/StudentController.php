<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class StudentController extends Controller
{
    public function index(Request $request): View
    {
        $user = Auth::user();
        abort_unless($user->isFaculty(), 403);

        $courses = $user->coursesTaught()->orderBy('code')->get();
        $courseIds = $courses->pluck('id');

        $search = $request->query('search');
        $courseId = $request->query('course_id');

        $studentsQuery = User::whereHas('coursesEnrolled', fn ($q) => $q->whereIn('courses.id', $courseIds))
            ->with(['coursesEnrolled' => fn ($q) => $q->whereIn('courses.id', $courseIds)]);

        if ($search) {
            $studentsQuery->where(fn ($q) => $q->where('name', 'like', "%{$search}%")
                ->orWhere('student_number', 'like', "%{$search}%"));
        }

        if ($courseId) {
            $studentsQuery->whereHas('coursesEnrolled', fn ($q) => $q->where('courses.id', $courseId));
        }

        $students = $studentsQuery->orderBy('name')->get();

        return view('students.index', [
            'students' => $students,
            'courses' => $courses,
            'stats' => [
                'total' => $students->count(),
                'enrollments' => $students->sum(fn (User $s) => $s->coursesEnrolled->count()),
            ],
        ]);
    }
}

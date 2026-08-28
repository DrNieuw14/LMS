<?php

namespace App\Http\Controllers;

use App\Models\AssignmentSubmission;
use App\Models\Course;
use Illuminate\Contracts\View\View;

class ReportController extends Controller
{
    public function index(): View
    {
        $courses = Course::with('faculty')
            ->withCount(['students', 'assignments'])
            ->get()
            ->map(function ($course) {
                $totalPossibleSubmissions = $course->assignments_count * $course->students_count;
                $actualSubmissions = AssignmentSubmission::whereHas(
                    'assignment',
                    fn ($q) => $q->where('course_id', $course->id)
                )->count();

                $course->completion_rate = $totalPossibleSubmissions > 0
                    ? round(($actualSubmissions / $totalPossibleSubmissions) * 100)
                    : null;

                $graded = AssignmentSubmission::whereHas('assignment', fn ($q) => $q->where('course_id', $course->id))
                    ->whereNotNull('score')
                    ->get();

                $course->average_grade_percent = $graded->isNotEmpty()
                    ? round($graded->avg(fn ($s) => ($s->score / $s->assignment->max_score) * 100))
                    : null;

                return $course;
            });

        return view('reports.index', ['courses' => $courses]);
    }
}

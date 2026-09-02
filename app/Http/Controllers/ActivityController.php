<?php

namespace App\Http\Controllers;

use App\Models\Assignment;
use App\Models\Quiz;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ActivityController extends Controller
{
    public function index(Request $request): View
    {
        $user = Auth::user();
        abort_unless($user->isFaculty(), 403);

        $courses = $user->coursesTaught()->withCount('students')->get();
        $courseIds = $courses->pluck('id');

        $type = $request->query('type');
        $courseId = $request->query('course_id');
        $search = $request->query('search');

        $isQuizType = in_array($type, Quiz::TYPES, true); // 'quiz' or 'exam'
        $isAssignmentType = in_array($type, Assignment::ESSENTIAL_TYPES, true);

        $includeQuizzes = ! $type || $isQuizType;
        $includeAssignments = ! $type || $isAssignmentType;

        $assignmentsQuery = Assignment::whereIn('course_id', $courseIds)->with(['course', 'submissions']);
        $quizzesQuery = Quiz::whereIn('course_id', $courseIds)->with(['course', 'attempts']);

        if ($search) {
            $assignmentsQuery->where('title', 'like', "%{$search}%");
            $quizzesQuery->where('title', 'like', "%{$search}%");
        }
        if ($courseId) {
            $assignmentsQuery->where('course_id', $courseId);
            $quizzesQuery->where('course_id', $courseId);
        }
        if ($isAssignmentType) {
            $assignmentsQuery->where('type', $type);
        }
        if ($isQuizType) {
            $quizzesQuery->where('type', $type);
        }

        $assignments = $includeAssignments ? $assignmentsQuery->get() : collect();
        $quizzes = $includeQuizzes ? $quizzesQuery->get() : collect();

        $items = $assignments
            ->map(function (Assignment $a) {
                $meta = $a->typeMeta();

                return (object) [
                    'type' => $meta['label'],
                    'icon' => $meta['icon'],
                    'badge' => 'bg-blue-100 text-blue-700',
                    'iconBox' => 'bg-pink-100 text-pink-600',
                    'title' => $a->title,
                    'course' => $a->course,
                    'due_at' => $a->due_at,
                    'created_at' => $a->created_at,
                    'submitted' => $a->submissions->count(),
                    'total' => $a->course->students_count,
                    'pending' => $a->submissions->whereNull('score')->count(),
                    'posted' => $a->isPosted(),
                    'url' => route('assignments.show', [$a->course, $a]),
                ];
            })
            ->concat($quizzes->map(function (Quiz $q) {
                $meta = $q->typeMeta();

                return (object) [
                    'type' => $meta['label'],
                    'icon' => $meta['icon'],
                    'badge' => 'bg-purple-100 text-purple-700',
                    'iconBox' => 'bg-purple-100 text-purple-600',
                    'title' => $q->title,
                    'course' => $q->course,
                    'due_at' => $q->available_until,
                    'created_at' => $q->created_at,
                    'submitted' => $q->attempts->count(),
                    'total' => $q->course->students_count,
                    'pending' => $q->attempts->where('needs_manual_grading', true)->count(),
                    'posted' => true,
                    'url' => route('quizzes.show', [$q->course, $q]),
                ];
            }))
            ->sortByDesc('created_at')
            ->values();

        $stats = [
            'total' => $items->count(),
            'assessments' => $assignments->count(),
            'quizzes' => $quizzes->count(),
            'pending' => (int) $items->sum('pending'),
        ];

        return view('activities.index', [
            'items' => $items,
            'stats' => $stats,
            'courses' => $courses,
            'selectedType' => $type,
        ]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Assignment;
use App\Models\Quiz;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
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

        $withCourseCount = ['course' => fn ($q) => $q->withCount('students')];

        $assignmentsQuery = Assignment::whereIn('course_id', $courseIds)->with($withCourseCount + ['module', 'submissions']);
        $quizzesQuery = Quiz::whereIn('course_id', $courseIds)->with($withCourseCount + ['module', 'attempts']);

        if ($search) {
            $assignmentsQuery->where('title', 'like', "%{$search}%");
            $quizzesQuery->where('title', 'like', "%{$search}%");
        }
        if ($courseId) {
            $assignmentsQuery->where('course_id', $courseId);
            $quizzesQuery->where('course_id', $courseId);
        }

        // Fetched without the type filter so every tab's count reflects the
        // same course/search filters — only the displayed list narrows.
        $allAssignments = $assignmentsQuery->get();
        $allQuizzes = $quizzesQuery->get();

        $tabCounts = ['all' => $allAssignments->count() + $allQuizzes->count()];
        foreach (Quiz::TYPES as $t) {
            $tabCounts[$t] = $allQuizzes->where('type', $t)->count();
        }
        foreach (Assignment::ESSENTIAL_TYPES as $t) {
            $tabCounts[$t] = $allAssignments->where('type', $t)->count();
        }

        $isQuizType = in_array($type, Quiz::TYPES, true);
        $isAssignmentType = in_array($type, Assignment::ESSENTIAL_TYPES, true);

        $assignments = $isQuizType ? collect() : ($isAssignmentType ? $allAssignments->where('type', $type) : $allAssignments);
        $quizzes = $isAssignmentType ? collect() : ($isQuizType ? $allQuizzes->where('type', $type) : $allQuizzes);

        $items = $assignments->map(fn (Assignment $a) => $this->assignmentItem($a))
            ->concat($quizzes->map(fn (Quiz $q) => $this->quizItem($q)))
            ->sortByDesc('created_at')
            ->values();

        $statusCounts = $items->countBy('status');

        $stats = [
            'total' => $items->count(),
            'assessments' => $assignments->count(),
            'quizzes' => $quizzes->count(),
            'pending' => (int) $items->sum('pending'),
        ];

        return view('activities.index', [
            'items' => $items,
            'stats' => $stats,
            'statusCounts' => $statusCounts,
            'tabCounts' => $tabCounts,
            'courses' => $courses,
            'selectedType' => $type,
            'attention' => $this->attentionItems($allAssignments, $allQuizzes),
        ]);
    }

    private function assignmentItem(Assignment $a): object
    {
        $meta = $a->typeMeta();
        $statusMeta = $a->statusMeta();

        return (object) [
            'type' => $meta['label'],
            'icon' => $meta['icon'],
            'badge' => 'bg-blue-100 text-blue-700',
            'iconBox' => 'bg-pink-100 text-pink-600',
            'title' => $a->title,
            'course' => $a->course,
            'module' => $a->module?->title,
            'due_at' => $a->due_at,
            'created_at' => $a->created_at,
            'submitted' => $a->submissions->count(),
            'total' => $a->course->students_count,
            'pending' => $a->submissions->whereNull('score')->count(),
            'points' => (float) $a->max_score,
            'status' => $a->lifecycleStatus(),
            'statusMeta' => $statusMeta,
            'rawStatus' => $a->status,
            'url' => route('assignments.show', [$a->course, $a]),
            'previewUrl' => null,
            'publishUrl' => route('assignments.publish', [$a->course, $a]),
            'archiveUrl' => route('assignments.archive', [$a->course, $a]),
            'restoreUrl' => route('assignments.restore', [$a->course, $a]),
        ];
    }

    private function quizItem(Quiz $q): object
    {
        $meta = $q->typeMeta();
        $statusMeta = $q->statusMeta();

        return (object) [
            'type' => $meta['label'],
            'icon' => $meta['icon'],
            'badge' => 'bg-purple-100 text-purple-700',
            'iconBox' => 'bg-purple-100 text-purple-600',
            'title' => $q->title,
            'course' => $q->course,
            'module' => $q->module?->title,
            'due_at' => $q->available_until,
            'created_at' => $q->created_at,
            'submitted' => $q->attempts->count(),
            'total' => $q->course->students_count,
            'pending' => $q->attempts->where('needs_manual_grading', true)->count(),
            'points' => $q->totalPoints(),
            'status' => $q->lifecycleStatus(),
            'statusMeta' => $statusMeta,
            'rawStatus' => $q->status,
            'url' => route('quizzes.show', [$q->course, $q]),
            'previewUrl' => route('quizzes.preview', [$q->course, $q]),
            'publishUrl' => route('quizzes.publish', [$q->course, $q]),
            'archiveUrl' => route('quizzes.archive', [$q->course, $q]),
            'restoreUrl' => route('quizzes.restore', [$q->course, $q]),
        ];
    }

    /**
     * Surfaces what actually needs a faculty member's attention right now,
     * across every course/type — independent of whatever the list below is
     * currently filtered to. Capped so it stays a quick glance, not a dump.
     */
    private function attentionItems(Collection $assignments, Collection $quizzes): Collection
    {
        $attention = collect();

        foreach ($assignments as $a) {
            $pending = $a->submissions->whereNull('score')->count();
            if ($pending > 0) {
                $attention->push([
                    'level' => 'red',
                    'message' => "{$pending} submission".($pending === 1 ? '' : 's')." awaiting grading",
                    'subject' => "{$a->title} — {$a->course->code}",
                    'url' => route('assignments.show', [$a->course, $a]),
                ]);
            }
        }

        foreach ($quizzes as $q) {
            $pending = $q->attempts->where('needs_manual_grading', true)->count();
            if ($pending > 0) {
                $attention->push([
                    'level' => 'red',
                    'message' => "{$pending} attempt".($pending === 1 ? '' : 's')." awaiting grading",
                    'subject' => "{$q->title} — {$q->course->code}",
                    'url' => route('quizzes.show', [$q->course, $q]),
                ]);
            }
        }

        $soon = now()->addHours(48);

        foreach ($quizzes as $q) {
            if ($q->status === 'active' && $q->available_from && $q->available_from->isFuture() && $q->available_from->lte($soon)) {
                $attention->push([
                    'level' => 'orange',
                    'message' => $q->typeMeta()['label'].' opens '.$q->available_from->diffForHumans(),
                    'subject' => "{$q->title} — {$q->available_from->format('M d, g:i A')}",
                    'url' => route('quizzes.show', [$q->course, $q]),
                ]);
            }
        }

        foreach ($assignments as $a) {
            if ($a->status !== 'active' || ! $a->isPastDue()) {
                continue;
            }

            $total = $a->course->students_count;
            $submitted = $a->submissions->count();

            if ($total > 0 && $submitted < $total) {
                $missing = $total - $submitted;
                $attention->push([
                    'level' => 'yellow',
                    'message' => "{$missing} student".($missing === 1 ? '' : 's')." haven't submitted",
                    'subject' => "{$a->title} — {$a->course->code}",
                    'url' => route('assignments.show', [$a->course, $a]),
                ]);
            }
        }

        return $attention->take(5)->values();
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Assignment;
use App\Models\Quiz;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ActivityController extends Controller
{
    public const STUDENT_STATUS_META = [
        'todo' => ['label' => 'To Do', 'icon' => '📝', 'badge' => 'bg-blue-100 text-blue-700'],
        'submitted' => ['label' => 'Submitted', 'icon' => '✅', 'badge' => 'bg-amber-100 text-amber-700'],
        'graded' => ['label' => 'Graded', 'icon' => '🎯', 'badge' => 'bg-green-100 text-green-700'],
        'missed' => ['label' => 'Missed', 'icon' => '⏰', 'badge' => 'bg-red-100 text-red-700'],
    ];

    public function index(Request $request): View
    {
        $user = Auth::user();

        if ($user->isStudent()) {
            return $this->studentActivities($request, $user);
        }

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

    /**
     * Same shape as the faculty view above (stats, type tabs, a search/course
     * filter, an "attention" panel) — just re-pointed at what matters to a
     * student instead: their own status per activity (To Do/Submitted/
     * Graded/Missed) rather than a course-wide lifecycle stage, and "needs
     * attention" means their own items due soon, not ungraded submissions.
     */
    private function studentActivities(Request $request, User $user): View
    {
        $courses = $user->coursesEnrolled()->get();
        $courseIds = $courses->pluck('id');

        $type = $request->query('type');
        $courseId = $request->query('course_id');
        $search = $request->query('search');

        $assignmentsQuery = Assignment::whereIn('course_id', $courseIds)
            ->where('status', 'active')
            ->where(fn ($q) => $q->whereNull('available_from')->orWhere('available_from', '<=', now()))
            ->with(['course', 'module', 'submissions' => fn ($q) => $q->where('student_id', $user->id)]);

        $quizzesQuery = Quiz::whereIn('course_id', $courseIds)
            ->where('status', 'active')
            ->with(['course', 'module', 'attempts' => fn ($q) => $q->where('student_id', $user->id)]);

        if ($search) {
            $assignmentsQuery->where('title', 'like', "%{$search}%");
            $quizzesQuery->where('title', 'like', "%{$search}%");
        }
        if ($courseId) {
            $assignmentsQuery->where('course_id', $courseId);
            $quizzesQuery->where('course_id', $courseId);
        }

        $allAssignments = $assignmentsQuery->get();

        // A quiz that hasn't opened yet has nothing to do and nothing missed
        // — no reason to show it. One that's since closed still shows, so a
        // student can see they missed it rather than it just disappearing.
        $allQuizzes = $quizzesQuery->get()->filter(fn ($q) => ! ($q->available_from && $q->available_from->isFuture()))->values();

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

        $items = $assignments->map(fn (Assignment $a) => $this->studentAssignmentItem($a))
            ->concat($quizzes->map(fn (Quiz $q) => $this->studentQuizItem($q)))
            ->sortBy(fn ($item) => $item->due_at ?? now()->addYears(10))
            ->values();

        $stats = [
            'total' => $items->count(),
            'assessments' => $assignments->count(),
            'quizzes' => $quizzes->count(),
            'todo' => $items->where('myStatus', 'todo')->count(),
        ];

        return view('activities.student', [
            'items' => $items,
            'stats' => $stats,
            'statusCounts' => $items->countBy('myStatus'),
            'tabCounts' => $tabCounts,
            'courses' => $courses,
            'selectedType' => $type,
            'attention' => $this->studentAttentionItems($allAssignments, $allQuizzes),
        ]);
    }

    private function studentAssignmentItem(Assignment $a): object
    {
        $meta = $a->typeMeta();
        $submission = $a->submissions->first();

        return (object) [
            'type' => $meta['label'],
            'icon' => $meta['icon'],
            'badge' => 'bg-blue-100 text-blue-700',
            'iconBox' => 'bg-pink-100 text-pink-600',
            'title' => $a->title,
            'course' => $a->course,
            'module' => $a->module?->title,
            'due_at' => $a->due_at,
            'points' => (float) $a->max_score,
            'score' => $submission?->score,
            'myStatus' => $this->studentAssignmentStatus($a, $submission),
            'url' => route('assignments.show', [$a->course, $a]),
        ];
    }

    private function studentAssignmentStatus(Assignment $a, ?\App\Models\AssignmentSubmission $submission): string
    {
        if ($submission?->auto_scored) {
            return 'missed';
        }
        if ($submission && $submission->isGraded()) {
            return 'graded';
        }
        if ($submission) {
            return 'submitted';
        }
        if ($a->isPastDue() && ! $a->allow_late) {
            return 'missed';
        }

        return 'todo';
    }

    private function studentQuizItem(Quiz $q): object
    {
        $meta = $q->typeMeta();
        $attempt = $q->attempts->sortByDesc('score')->first();

        return (object) [
            'type' => $meta['label'],
            'icon' => $meta['icon'],
            'badge' => 'bg-purple-100 text-purple-700',
            'iconBox' => 'bg-purple-100 text-purple-600',
            'title' => $q->title,
            'course' => $q->course,
            'module' => $q->module?->title,
            'due_at' => $q->available_until,
            'points' => $q->totalPoints(),
            'score' => ($attempt && ! $attempt->needs_manual_grading) ? $attempt->score : null,
            'myStatus' => $this->studentQuizStatus($q, $attempt),
            'url' => $attempt ? route('quiz-attempts.result', [$q->course, $q, $attempt]) : route('quiz-attempts.take', [$q->course, $q]),
        ];
    }

    private function studentQuizStatus(Quiz $q, ?\App\Models\QuizAttempt $attempt): string
    {
        if ($attempt?->is_auto_submitted) {
            return 'missed';
        }
        if ($attempt && ! $attempt->needs_manual_grading) {
            return 'graded';
        }
        if ($attempt) {
            return 'submitted';
        }
        if ($q->available_until && $q->available_until->isPast()) {
            return 'missed';
        }

        return 'todo';
    }

    /**
     * A student's own items due soon that they haven't cleared yet —
     * mirrors attentionItems() above but scoped to one student instead of
     * "everything a faculty member needs to grade."
     */
    private function studentAttentionItems(Collection $assignments, Collection $quizzes): Collection
    {
        $attention = collect();
        $soon = now()->addHours(48);

        foreach ($assignments as $a) {
            if ($a->submissions->isEmpty() && $a->due_at && $a->due_at->isFuture() && $a->due_at->lte($soon)) {
                $attention->push([
                    'due' => $a->due_at,
                    'level' => 'red',
                    'message' => 'Due '.$a->due_at->diffForHumans(),
                    'subject' => "{$a->title} — {$a->course->code}",
                    'url' => route('assignments.show', [$a->course, $a]),
                ]);
            }
        }

        foreach ($quizzes as $q) {
            if ($q->attempts->isEmpty() && $q->available_until && $q->available_until->isFuture() && $q->available_until->lte($soon) && $q->isAvailable()) {
                $attention->push([
                    'due' => $q->available_until,
                    'level' => 'red',
                    'message' => 'Closes '.$q->available_until->diffForHumans(),
                    'subject' => "{$q->title} — {$q->course->code}",
                    'url' => route('quiz-attempts.take', [$q->course, $q]),
                ]);
            }
        }

        return $attention->sortBy('due')->take(5)->values();
    }
}

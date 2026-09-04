<?php

namespace App\Http\Controllers;

use App\Models\Assignment;
use App\Models\Course;
use App\Models\Quiz;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

/**
 * A student's overall grade — and everything derived from it (at-risk
 * status, completion rate, weekly trend) — is computed the same way
 * GradebookController::studentGrades() and ReportController::index() already
 * do: (score / max) * 100 over graded work only. This controller doesn't
 * invent a new scoring model, just applies the existing one across a whole
 * course roster instead of one student or one course total.
 *
 * Two mockup metrics have NO real backing data anywhere in this app and are
 * deliberately left out rather than faked: per-student login/last-seen
 * activity (no such column exists) and per-material "viewed" tracking (no
 * such table exists). Anywhere this controller reports "activity" or
 * "engagement," it means submission/attempt activity — not logins or page
 * views — and the view labels it that way.
 */
class AnalyticsController extends Controller
{
    private const PASS_THRESHOLD = 60.0;

    private const STATUS_META = [
        'active' => ['label' => '🟢 Active', 'badgeClass' => 'bg-green-100 text-green-700'],
        'needs_attention' => ['label' => '🟡 Needs Attention', 'badgeClass' => 'bg-amber-100 text-amber-700'],
        'at_risk' => ['label' => '🔴 At Risk', 'badgeClass' => 'bg-red-100 text-red-700'],
    ];

    public function index(Request $request): View
    {
        $user = Auth::user();
        abort_unless($user->isFaculty(), 403);

        $courses = $user->coursesTaught()->orderBy('code')->get();
        $courseId = $request->query('course_id', $courses->first()?->id);
        $course = $courseId ? $courses->firstWhere('id', (int) $courseId) : null;

        if (! $course) {
            return view('analytics.index', ['courses' => $courses, 'course' => null]);
        }

        abort_unless($course->isManageableBy($user), 403);

        $to = $request->query('to') ? Carbon::parse($request->query('to'))->endOfDay() : now()->endOfDay();
        $from = $request->query('from') ? Carbon::parse($request->query('from'))->startOfDay() : $to->copy()->subWeeks(5)->startOfWeek();

        $course->load([
            'students',
            'assignments.submissions',
            'assignments.rubricCriteria',
            'assignments.submissions.rubricGrades',
            'assignments.surveyResponses',
            'quizzes.attempts',
            'modules.assignments.submissions',
            'modules.quizzes.attempts',
        ]);

        // Survey is ungraded feedback, not gradable work — a student never
        // "completes" it in the submission sense, so it's excluded from the
        // whole grade/completion pipeline below (it would otherwise count
        // as permanently missing work for every student and corrupt
        // completion rate + at-risk status). It gets its own real section
        // (response rate) further down instead.
        $assignments = $course->assignments->where('status', 'active')->where('type', '!=', 'survey')->values();
        $quizzes = $course->quizzes->where('status', 'active')->values();
        $students = $course->students;

        $studentStats = $students->map(fn (User $student) => $this->statsFor($student, $assignments, $quizzes));

        $kpis = $this->buildKpis($studentStats, $from, $to);
        $weeklyTrend = $this->buildWeeklyTrend($assignments, $quizzes, $from, $to);
        $moduleProgress = $this->buildModuleProgress($course, $students->count());
        $atRisk = $studentStats->where('status', 'at_risk')->sortBy('averageScore')->values();

        // Rubric-graded types (Performance Task, Case Study) get the same
        // per-item "deep dive" treatment quizzes already had — same output
        // shape (buildRubricPerformance mirrors buildAssessmentPerformance's
        // average/highest/lowest/passRate/questions[]), just keyed by
        // criterion instead of question, so the view renders both uniformly.
        $rubricAssignments = $assignments->filter(fn ($a) => $a->rubricCriteria->isNotEmpty())->values();

        $assessableItems = $quizzes->map(fn ($q) => (object) ['key' => 'quiz-'.$q->id, 'title' => $q->title])
            ->concat($rubricAssignments->map(fn ($a) => (object) ['key' => 'assignment-'.$a->id, 'title' => $a->title.' ('.$a->typeMeta()['label'].')']))
            ->values();

        $selectedKey = $request->query('assessment_key', $assessableItems->first()->key ?? null);
        $assessmentPerformance = null;
        $selectedAssessmentTitle = null;

        if ($selectedKey && str_starts_with($selectedKey, 'quiz-')) {
            $selectedQuiz = $quizzes->firstWhere('id', (int) substr($selectedKey, 5));
            if ($selectedQuiz) {
                $assessmentPerformance = $this->buildAssessmentPerformance($selectedQuiz) + ['mode' => 'quiz'];
                $selectedAssessmentTitle = $selectedQuiz->title;
            }
        } elseif ($selectedKey && str_starts_with($selectedKey, 'assignment-')) {
            $selectedAssignment = $rubricAssignments->firstWhere('id', (int) substr($selectedKey, 11));
            if ($selectedAssignment) {
                $assessmentPerformance = $this->buildRubricPerformance($selectedAssignment) + ['mode' => 'rubric'];
                $selectedAssessmentTitle = $selectedAssignment->title;
            }
        }

        $surveyStats = $this->buildSurveyStats($course, $students->count());

        return view('analytics.index', [
            'courses' => $courses,
            'course' => $course,
            'from' => $from,
            'to' => $to,
            'studentStats' => $studentStats->sortBy('name')->values(),
            'kpis' => $kpis,
            'weeklyTrend' => $weeklyTrend,
            'surveyStats' => $surveyStats,
            'assessableItems' => $assessableItems,
            'selectedKey' => $selectedKey,
            'selectedAssessmentTitle' => $selectedAssessmentTitle,
            'moduleProgress' => $moduleProgress,
            'atRisk' => $atRisk,
            'assessmentPerformance' => $assessmentPerformance,
            'passThreshold' => self::PASS_THRESHOLD,
        ]);
    }

    /**
     * Everything about one student's standing in the course: how much of
     * the assigned work they've turned in, their weighted average across
     * graded work, when they last turned something in, and a status bucket
     * derived purely from those two numbers.
     */
    private function statsFor(User $student, Collection $assignments, Collection $quizzes): object
    {
        $totalAssigned = $assignments->count() + $quizzes->count();

        $submittedAssignments = $assignments->filter(
            fn ($a) => $a->submissions->contains(fn ($s) => $s->student_id === $student->id && $s->submitted_at)
        );
        $attemptedQuizzes = $quizzes->filter(
            fn ($q) => $q->attempts->contains(fn ($a) => $a->student_id === $student->id && $a->submitted_at)
        );
        $totalCompleted = $submittedAssignments->count() + $attemptedQuizzes->count();

        $gradedPercents = collect();
        $lastSubmission = null;

        foreach ($assignments as $assignment) {
            $submission = $assignment->submissions->firstWhere('student_id', $student->id);

            if ($submission?->submitted_at && (! $lastSubmission || $submission->submitted_at->gt($lastSubmission))) {
                $lastSubmission = $submission->submitted_at;
            }

            if ($submission && $submission->score !== null && (float) $assignment->max_score > 0) {
                $gradedPercents->push(((float) $submission->score / (float) $assignment->max_score) * 100);
            }
        }

        foreach ($quizzes as $quiz) {
            $attempt = $quiz->attempts->where('student_id', $student->id)->sortByDesc('score')->first();

            if ($attempt?->submitted_at && (! $lastSubmission || $attempt->submitted_at->gt($lastSubmission))) {
                $lastSubmission = $attempt->submitted_at;
            }

            if ($attempt && $attempt->score !== null && ! $attempt->needs_manual_grading && (float) $attempt->max_possible_score > 0) {
                $gradedPercents->push(((float) $attempt->score / (float) $attempt->max_possible_score) * 100);
            }
        }

        $averageScore = $gradedPercents->isNotEmpty() ? round($gradedPercents->avg(), 1) : null;
        $missing = $totalAssigned - $totalCompleted;

        $status = match (true) {
            $averageScore !== null && $averageScore < self::PASS_THRESHOLD => 'at_risk',
            $missing >= 2 => 'at_risk',
            $missing === 1 || ($averageScore !== null && $averageScore < 75) => 'needs_attention',
            default => 'active',
        };

        return (object) [
            'id' => $student->id,
            'name' => $student->name,
            'totalAssigned' => $totalAssigned,
            'totalCompleted' => $totalCompleted,
            'missing' => max($missing, 0),
            'averageScore' => $averageScore,
            'lastSubmission' => $lastSubmission,
            'status' => $status,
            'statusLabel' => self::STATUS_META[$status]['label'],
            'statusBadgeClass' => self::STATUS_META[$status]['badgeClass'],
        ];
    }

    private function buildKpis(Collection $studentStats, Carbon $from, Carbon $to): array
    {
        $totalStudents = $studentStats->count();

        $activeStudents = $studentStats->filter(
            fn ($s) => $s->lastSubmission && $s->lastSubmission->between($from, $to)
        )->count();

        $graded = $studentStats->pluck('averageScore')->filter(fn ($v) => $v !== null);
        $averageScore = $graded->isNotEmpty() ? round($graded->avg(), 1) : null;

        $totalAssigned = $studentStats->sum('totalAssigned');
        $totalCompleted = $studentStats->sum('totalCompleted');
        $completionRate = $totalAssigned > 0 ? round(($totalCompleted / $totalAssigned) * 100) : null;

        $atRiskCount = $studentStats->where('status', 'at_risk')->count();

        return [
            'totalStudents' => $totalStudents,
            'activeStudents' => $activeStudents,
            'activeStudentsPct' => $totalStudents > 0 ? round(($activeStudents / $totalStudents) * 100) : 0,
            'averageScore' => $averageScore,
            'completionRate' => $completionRate,
            'atRiskCount' => $atRiskCount,
        ];
    }

    /**
     * Average graded score per week, Sunday-anchored, across the selected
     * date range — the closest real equivalent of the mockup's "Average
     * Score Over Time" line, built from graded_at (assignments) / submitted_at
     * (quizzes) rather than any login/activity timestamp.
     */
    private function buildWeeklyTrend(Collection $assignments, Collection $quizzes, Carbon $from, Carbon $to): array
    {
        $points = collect();

        foreach ($assignments as $assignment) {
            foreach ($assignment->submissions as $submission) {
                if ($submission->score !== null && $submission->graded_at && (float) $assignment->max_score > 0) {
                    $points->push(['at' => $submission->graded_at, 'pct' => ((float) $submission->score / (float) $assignment->max_score) * 100]);
                }
            }
        }

        foreach ($quizzes as $quiz) {
            foreach ($quiz->attempts as $attempt) {
                if ($attempt->score !== null && ! $attempt->needs_manual_grading && $attempt->submitted_at && (float) $attempt->max_possible_score > 0) {
                    $points->push(['at' => $attempt->submitted_at, 'pct' => ((float) $attempt->score / (float) $attempt->max_possible_score) * 100]);
                }
            }
        }

        $weeks = [];
        $cursor = $from->copy()->startOfWeek();

        while ($cursor->lte($to)) {
            $weekEnd = $cursor->copy()->endOfWeek();
            $inWeek = $points->filter(fn ($p) => $p['at']->between($cursor, $weekEnd));

            $weeks[] = [
                'label' => $cursor->format('M j'),
                'average' => $inWeek->isNotEmpty() ? round($inWeek->avg('pct'), 1) : null,
            ];

            $cursor->addWeek();
        }

        return $weeks;
    }

    /**
     * Per-module "progress" — the % of that module's assignments/quizzes
     * that each enrolled student has actually turned in, averaged across
     * the roster. There's no content-view tracking to measure real
     * engagement with a module's materials, so this is a submission-based
     * completion proxy, not a literal "how much did they read" number.
     */
    private function buildModuleProgress(Course $course, int $studentCount): array
    {
        return $course->modules->map(function ($module) use ($studentCount) {
            $moduleAssignments = $module->assignments->where('status', 'active')->where('type', '!=', 'survey');
            $items = $moduleAssignments->count() + $module->quizzes->where('status', 'active')->count();

            if ($items === 0 || $studentCount === 0) {
                return ['title' => $module->title, 'progress' => null];
            }

            $completed = $moduleAssignments->sum(fn ($a) => $a->submissions->whereNotNull('submitted_at')->count())
                + $module->quizzes->where('status', 'active')->sum(fn ($q) => $q->attempts->whereNotNull('submitted_at')->count());

            $possible = $items * $studentCount;

            return [
                'title' => $module->title,
                'progress' => $possible > 0 ? round(($completed / $possible) * 100) : null,
            ];
        })->filter(fn ($m) => $m['progress'] !== null)->values()->all();
    }

    private function buildAssessmentPerformance(Quiz $quiz): array
    {
        $quiz->loadMissing(['attempts', 'questions.options']);

        $graded = $quiz->attempts->filter(fn ($a) => $a->score !== null && ! $a->needs_manual_grading && (float) $a->max_possible_score > 0);
        $percents = $graded->map(fn ($a) => ((float) $a->score / (float) $a->max_possible_score) * 100);

        // Per-question correctness, scoped to this quiz's own attempts only
        // (a bank question can be reused elsewhere, so answers are filtered
        // through this quiz's attempt ids, not the question globally).
        $attemptIds = $quiz->attempts->pluck('id');
        $questionStats = $quiz->questions->map(function ($question) use ($attemptIds) {
            $answers = \App\Models\QuizAttemptAnswer::whereIn('attempt_id', $attemptIds)
                ->where('question_id', $question->id)
                ->get();

            $answered = $answers->count();
            $correct = $answers->where('is_correct', true)->count();

            return [
                'label' => $question->question_text,
                'correctPct' => $answered > 0 ? round(($correct / $answered) * 100) : null,
            ];
        })->values()->all();

        return [
            'average' => $percents->isNotEmpty() ? round($percents->avg(), 1) : null,
            'highest' => $percents->isNotEmpty() ? round($percents->max(), 1) : null,
            'lowest' => $percents->isNotEmpty() ? round($percents->min(), 1) : null,
            'passRate' => $percents->isNotEmpty() ? round(($percents->filter(fn ($p) => $p >= self::PASS_THRESHOLD)->count() / $percents->count()) * 100) : null,
            'attemptCount' => $graded->count(),
            'questions' => $questionStats,
        ];
    }

    /**
     * Same shape as buildAssessmentPerformance() (average/highest/lowest/
     * passRate/questions[]) so the view can render either uninterrupted —
     * just keyed by rubric criterion instead of quiz question, since
     * Performance Task / Case Study are graded by rubric, not by question.
     */
    private function buildRubricPerformance(Assignment $assignment): array
    {
        $graded = $assignment->submissions->filter(fn ($s) => $s->score !== null && (float) $assignment->max_score > 0);
        $percents = $graded->map(fn ($s) => ((float) $s->score / (float) $assignment->max_score) * 100);

        $criteriaStats = $assignment->rubricCriteria->map(function ($criterion) use ($graded) {
            $levels = $graded
                ->map(fn ($submission) => $submission->rubricGrades->firstWhere('rubric_criterion_id', $criterion->id)?->level_achieved)
                ->filter();

            return [
                'label' => $criterion->title,
                'correctPct' => $levels->isNotEmpty() ? round(($levels->avg() / 4) * 100) : null,
            ];
        })->values()->all();

        return [
            'average' => $percents->isNotEmpty() ? round($percents->avg(), 1) : null,
            'highest' => $percents->isNotEmpty() ? round($percents->max(), 1) : null,
            'lowest' => $percents->isNotEmpty() ? round($percents->min(), 1) : null,
            'passRate' => $percents->isNotEmpty() ? round(($percents->filter(fn ($p) => $p >= self::PASS_THRESHOLD)->count() / $percents->count()) * 100) : null,
            'attemptCount' => $graded->count(),
            'questions' => $criteriaStats,
        ];
    }

    /**
     * Response rate per active survey — surveys are excluded from the
     * grade/completion pipeline above (see the note in index()), so this is
     * their one real piece of analytics: how many enrolled students have
     * responded, out of the whole roster.
     */
    private function buildSurveyStats(Course $course, int $studentCount): array
    {
        return $course->assignments->where('status', 'active')->where('type', 'survey')
            ->map(fn ($survey) => [
                'title' => $survey->title,
                'responseCount' => $survey->surveyResponses->count(),
                'totalStudents' => $studentCount,
                'responseRate' => $studentCount > 0 ? round(($survey->surveyResponses->count() / $studentCount) * 100) : null,
            ])
            ->values()->all();
    }
}

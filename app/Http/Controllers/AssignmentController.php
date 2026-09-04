<?php

namespace App\Http\Controllers;

use App\Models\Assignment;
use App\Models\AssignmentAttachment;
use App\Models\Course;
use App\Models\RubricCriterion;
use App\Services\AssignmentNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AssignmentController extends Controller
{
    /** Types with their own dedicated create wizard, excluded from the generic form. */
    private const SPECIALIZED_TYPES = ['performance_task', 'problem_set', 'recitation', 'case_study', 'survey'];

    public function __construct(private AssignmentNotificationService $notifier)
    {
    }

    public function create(Course $course): View|RedirectResponse
    {
        abort_unless($course->isManageableBy(Auth::user()), 403);

        // These types have their own wizards (rubric/problems/roster,
        // attachments) — this generic form doesn't collect any of that.
        $specializedRoutes = [
            'performance_task' => 'assignments.create-performance-task',
            'problem_set' => 'assignments.create-problem-set',
            'recitation' => 'assignments.create-recitation',
            'case_study' => 'assignments.create-case-study',
            'survey' => 'assignments.create-survey',
        ];

        $requestedType = (string) request()->query('type');

        if (array_key_exists($requestedType, $specializedRoutes)) {
            return redirect()->route($specializedRoutes[$requestedType], $course);
        }

        return view('assignments.create', [
            'course' => $course,
            'modules' => $course->modules,
            'presetType' => request()->query('type'),
        ]);
    }

    public function store(Request $request, Course $course): RedirectResponse
    {
        abort_unless($course->isManageableBy(Auth::user()), 403);
        abort_if(in_array($request->input('type'), self::SPECIALIZED_TYPES, true), 403, 'This type is created through its own form.');

        $data = $request->validate([
            'type' => ['required', Rule::in(array_diff(Assignment::ESSENTIAL_TYPES, self::SPECIALIZED_TYPES))],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'instructions' => ['nullable', 'string'],
            'available_from' => ['nullable', 'date'],
            'due_at' => ['required', 'date', 'after:available_from'],
            'max_score' => ['required', 'numeric', 'min:0'],
            'allow_late' => ['nullable', 'boolean'],
            'course_module_id' => ['nullable', 'exists:course_modules,id'],
            'save_as_draft' => ['nullable', 'boolean'],
            'require_initial_post' => ['nullable', 'boolean'],
            'min_replies' => ['nullable', 'integer', 'min:0', 'max:20'],
            'allow_attachments' => ['nullable', 'boolean'],
        ]);

        $isDraft = $request->boolean('save_as_draft');

        $assignment = $course->assignments()->create([
            'type' => $data['type'],
            'status' => $isDraft ? 'draft' : 'active',
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'instructions' => $data['instructions'] ?? null,
            'available_from' => $data['available_from'] ?? null,
            'due_at' => $data['due_at'],
            'max_score' => $data['max_score'],
            'allow_late' => $request->boolean('allow_late'),
            'course_module_id' => $data['course_module_id'] ?? null,
            'created_by' => Auth::id(),
            'require_initial_post' => $data['type'] === 'discussion' && $request->boolean('require_initial_post'),
            'min_replies' => $data['type'] === 'discussion' ? ($data['min_replies'] ?? 0) : 0,
            'allow_attachments' => $data['type'] === 'discussion' ? $request->boolean('allow_attachments') : true,
        ]);

        if ($assignment->isPosted()) {
            $this->notifier->notifyPosted($assignment);
        }

        $statusMessage = $isDraft ? 'Assignment saved as draft.' : 'Assignment posted.';

        return redirect()->route('assignments.show', [$course, $assignment])->with('status', $statusMessage);
    }

    public function show(Course $course, Assignment $assignment): View|RedirectResponse
    {
        abort_unless($course->isViewableBy(Auth::user()), 403);
        abort_unless($assignment->course_id === $course->id, 404);

        if ($assignment->type === 'discussion') {
            return redirect()->route('discussion.index', [$course, $assignment]);
        }

        if ($assignment->type === 'survey') {
            return redirect()->route('survey.index', [$course, $assignment]);
        }

        $user = Auth::user();

        if ($course->isManageableBy($user)) {
            $assignment->load(['submissions.student', 'submissions.rubricGrades', 'rubricCriteria', 'problemSetItems', 'attachments.uploader']);
            $course->load('students');

            $roster = $course->students->map(function ($student) use ($assignment) {
                $submission = $assignment->submissions->firstWhere('student_id', $student->id);
                $rank = ! $submission ? 0 : ($submission->isGraded() ? 2 : 1);

                return (object) ['student' => $student, 'submission' => $submission, 'rank' => $rank];
            })->sortBy(['rank', ['student.name', 'asc']])->values();

            return view('assignments.show', ['course' => $course, 'assignment' => $assignment, 'roster' => $roster]);
        }

        if (! $assignment->isPosted()) {
            $message = $assignment->available_from
                ? 'That assignment isn\'t posted yet — check back on '.$assignment->available_from->format('M d, Y g:i A').'.'
                : 'That assignment isn\'t posted yet.';

            return redirect()->route('courses.show', $course)->with('status', $message);
        }

        $assignment->load(['rubricCriteria', 'problemSetItems', 'attachments.uploader']);

        // Student: only their own submission, if any.
        $mySubmission = $assignment->submissions()->with('rubricGrades')->where('student_id', $user->id)->first();

        return view('assignments.submit', ['course' => $course, 'assignment' => $assignment, 'submission' => $mySubmission]);
    }

    public function destroy(Course $course, Assignment $assignment): RedirectResponse
    {
        abort_unless($course->isManageableBy(Auth::user()), 403);
        abort_unless($assignment->course_id === $course->id, 404);

        $assignment->delete();

        return redirect()->route('courses.show', $course)->with('status', 'Assignment deleted.');
    }

    public function publish(Course $course, Assignment $assignment): RedirectResponse
    {
        abort_unless($course->isManageableBy(Auth::user()), 403);
        abort_unless($assignment->course_id === $course->id, 404);

        $assignment->update(['status' => 'active']);

        if ($assignment->isPosted()) {
            $this->notifier->notifyPosted($assignment);
        }

        return back()->with('status', 'Assignment published.');
    }

    public function archive(Course $course, Assignment $assignment): RedirectResponse
    {
        abort_unless($course->isManageableBy(Auth::user()), 403);
        abort_unless($assignment->course_id === $course->id, 404);

        $assignment->update(['status' => 'archived']);

        return back()->with('status', 'Assignment archived.');
    }

    public function restore(Course $course, Assignment $assignment): RedirectResponse
    {
        abort_unless($course->isManageableBy(Auth::user()), 403);
        abort_unless($assignment->course_id === $course->id, 404);

        $assignment->update(['status' => 'active']);

        return back()->with('status', 'Assignment restored.');
    }

    public function createPerformanceTask(Course $course): View
    {
        abort_unless($course->isManageableBy(Auth::user()), 403);

        return view('assignments.create_performance_task', [
            'course' => $course,
            'modules' => $course->modules,
        ]);
    }

    public function storePerformanceTask(Request $request, Course $course): RedirectResponse
    {
        abort_unless($course->isManageableBy(Auth::user()), 403);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'instructions' => ['nullable', 'string'],
            'course_module_id' => ['nullable', 'exists:course_modules,id'],
            'max_score' => ['required', 'numeric', 'min:0'],
            'estimated_time' => ['nullable', 'string', 'max:100'],
            'allow_file_submission' => ['nullable', 'boolean'],
            'allow_url_submission' => ['nullable', 'boolean'],
            'available_from' => ['nullable', 'date'],
            'due_at' => ['required', 'date', 'after:available_from'],
            'allow_late' => ['nullable', 'boolean'],
            'save_as_draft' => ['nullable', 'boolean'],
            'attachments' => ['nullable', 'array'],
            'attachments.*' => ['file', 'max:20480'],
            'rubric_criteria' => ['required', 'array', 'min:1'],
            'rubric_criteria.*.title' => ['required', 'string', 'max:255'],
            'rubric_criteria.*.weight' => ['required', 'integer', 'min:1', 'max:100'],
            'rubric_criteria.*.excellent_description' => ['nullable', 'string'],
            'rubric_criteria.*.good_description' => ['nullable', 'string'],
            'rubric_criteria.*.satisfactory_description' => ['nullable', 'string'],
            'rubric_criteria.*.needs_improvement_description' => ['nullable', 'string'],
        ]);

        $totalWeight = array_sum(array_column($data['rubric_criteria'], 'weight'));

        if ($totalWeight !== 100) {
            return back()->withErrors(['rubric_criteria' => "Rubric weights must add up to 100% (currently {$totalWeight}%)."])->withInput();
        }

        if (! $request->boolean('allow_file_submission') && ! $request->boolean('allow_url_submission')) {
            return back()->withErrors(['allow_file_submission' => 'Allow at least one submission method (file upload or link/URL).'])->withInput();
        }

        $isDraft = $request->boolean('save_as_draft');

        $assignment = DB::transaction(function () use ($request, $data, $course, $isDraft) {
            $assignment = $course->assignments()->create([
                'type' => 'performance_task',
                'status' => $isDraft ? 'draft' : 'active',
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'instructions' => $data['instructions'] ?? null,
                'available_from' => $data['available_from'] ?? null,
                'due_at' => $data['due_at'],
                'max_score' => $data['max_score'],
                'allow_late' => $request->boolean('allow_late'),
                'course_module_id' => $data['course_module_id'] ?? null,
                'created_by' => Auth::id(),
                'estimated_time' => $data['estimated_time'] ?? null,
                'allow_file_submission' => $request->boolean('allow_file_submission'),
                'allow_url_submission' => $request->boolean('allow_url_submission'),
            ]);

            foreach ($data['rubric_criteria'] as $i => $criterion) {
                $assignment->rubricCriteria()->create([
                    'title' => $criterion['title'],
                    'weight' => $criterion['weight'],
                    'sort_order' => $i,
                    'excellent_description' => $criterion['excellent_description'] ?? null,
                    'good_description' => $criterion['good_description'] ?? null,
                    'satisfactory_description' => $criterion['satisfactory_description'] ?? null,
                    'needs_improvement_description' => $criterion['needs_improvement_description'] ?? null,
                ]);
            }

            foreach ($request->file('attachments', []) as $file) {
                $assignment->attachments()->create([
                    'uploaded_by' => Auth::id(),
                    'title' => $file->getClientOriginalName(),
                    'file_path' => $file->store("assignment-attachments/{$assignment->id}", 'local'),
                    'size' => $file->getSize(),
                ]);
            }

            return $assignment;
        });

        if ($assignment->isPosted()) {
            $this->notifier->notifyPosted($assignment);
        }

        $statusMessage = $isDraft ? 'Performance task saved as draft.' : 'Performance task posted.';

        return redirect()->route('assignments.show', [$course, $assignment])->with('status', $statusMessage);
    }

    public function createProblemSet(Course $course): View
    {
        abort_unless($course->isManageableBy(Auth::user()), 403);

        return view('assignments.create_problem_set', [
            'course' => $course,
            'modules' => $course->modules,
        ]);
    }

    public function storeProblemSet(Request $request, Course $course): RedirectResponse
    {
        abort_unless($course->isManageableBy(Auth::user()), 403);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'course_module_id' => ['nullable', 'exists:course_modules,id'],
            'max_score' => ['required', 'numeric', 'min:0'],
            'estimated_time' => ['nullable', 'string', 'max:100'],
            'allow_file_submission' => ['nullable', 'boolean'],
            'allow_url_submission' => ['nullable', 'boolean'],
            'available_from' => ['nullable', 'date'],
            'due_at' => ['required', 'date', 'after:available_from'],
            'allow_late' => ['nullable', 'boolean'],
            'save_as_draft' => ['nullable', 'boolean'],
            'attachments' => ['nullable', 'array'],
            'attachments.*' => ['file', 'max:20480'],
            'problems' => ['required', 'array', 'min:1'],
            'problems.*.title' => ['required', 'string', 'max:255'],
            'problems.*.description' => ['nullable', 'string'],
            'problems.*.type' => ['required', Rule::in(array_keys(\App\Models\ProblemSetItem::TYPES))],
            'problems.*.points' => ['required', 'numeric', 'min:0'],
        ]);

        $totalProblemPoints = array_sum(array_column($data['problems'], 'points'));

        if (abs($totalProblemPoints - (float) $data['max_score']) > 0.01) {
            return back()->withErrors(['problems' => "Problem points must add up to the Total Points ({$data['max_score']}) — currently {$totalProblemPoints}."])->withInput();
        }

        if (! $request->boolean('allow_file_submission') && ! $request->boolean('allow_url_submission')) {
            return back()->withErrors(['allow_file_submission' => 'Allow at least one submission method (file upload or link/URL).'])->withInput();
        }

        $isDraft = $request->boolean('save_as_draft');

        $assignment = DB::transaction(function () use ($request, $data, $course, $isDraft) {
            $assignment = $course->assignments()->create([
                'type' => 'problem_set',
                'status' => $isDraft ? 'draft' : 'active',
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'available_from' => $data['available_from'] ?? null,
                'due_at' => $data['due_at'],
                'max_score' => $data['max_score'],
                'allow_late' => $request->boolean('allow_late'),
                'course_module_id' => $data['course_module_id'] ?? null,
                'created_by' => Auth::id(),
                'estimated_time' => $data['estimated_time'] ?? null,
                'allow_file_submission' => $request->boolean('allow_file_submission'),
                'allow_url_submission' => $request->boolean('allow_url_submission'),
            ]);

            foreach ($data['problems'] as $i => $problem) {
                $assignment->problemSetItems()->create([
                    'title' => $problem['title'],
                    'description' => $problem['description'] ?? null,
                    'type' => $problem['type'],
                    'points' => $problem['points'],
                    'sort_order' => $i,
                ]);
            }

            foreach ($request->file('attachments', []) as $file) {
                $assignment->attachments()->create([
                    'uploaded_by' => Auth::id(),
                    'title' => $file->getClientOriginalName(),
                    'file_path' => $file->store("assignment-attachments/{$assignment->id}", 'local'),
                    'size' => $file->getSize(),
                ]);
            }

            return $assignment;
        });

        if ($assignment->isPosted()) {
            $this->notifier->notifyPosted($assignment);
        }

        $statusMessage = $isDraft ? 'Problem set saved as draft.' : 'Problem set posted.';

        return redirect()->route('assignments.show', [$course, $assignment])->with('status', $statusMessage);
    }

    public function createRecitation(Course $course): View
    {
        abort_unless($course->isManageableBy(Auth::user()), 403);
        $course->load('students');

        return view('assignments.create_recitation', [
            'course' => $course,
            'modules' => $course->modules,
        ]);
    }

    public function storeRecitation(Request $request, Course $course): RedirectResponse
    {
        abort_unless($course->isManageableBy(Auth::user()), 403);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'course_module_id' => ['nullable', 'exists:course_modules,id'],
            'due_at' => ['required', 'date'],
            'recitation_type' => ['nullable', 'string', 'max:100'],
            'participation_focus' => ['nullable', 'string', 'max:100'],
            'max_score' => ['required', 'numeric', 'min:0'],
            'grading_weight' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'save_as_draft' => ['nullable', 'boolean'],
            'participants' => ['nullable', 'array'],
            'participants.*.student_id' => ['required_with:participants', 'integer'],
            'participants.*.participation_level' => ['nullable', Rule::in(array_keys(Assignment::PARTICIPATION_LEVELS))],
            'participants.*.score' => ['nullable', 'numeric', 'min:0'],
            'participants.*.remarks' => ['nullable', 'string', 'max:1000'],
        ]);

        $isDraft = $request->boolean('save_as_draft');
        $enrolledIds = $course->students()->pluck('users.id');

        $assignment = DB::transaction(function () use ($data, $course, $isDraft, $enrolledIds) {
            $assignment = $course->assignments()->create([
                'type' => 'recitation',
                'status' => $isDraft ? 'draft' : 'active',
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'due_at' => $data['due_at'],
                'max_score' => $data['max_score'],
                'allow_late' => false,
                'course_module_id' => $data['course_module_id'] ?? null,
                'created_by' => Auth::id(),
                'recitation_type' => $data['recitation_type'] ?? null,
                'participation_focus' => $data['participation_focus'] ?? null,
                'grading_weight' => $data['grading_weight'] ?? null,
                'allow_file_submission' => false,
                'allow_url_submission' => false,
            ]);

            foreach ($data['participants'] ?? [] as $participant) {
                // Only ever record students genuinely enrolled in this course.
                if (! $enrolledIds->contains($participant['student_id'])) {
                    continue;
                }

                $hasScore = isset($participant['score']) && $participant['score'] !== '';
                $hasLevel = ! empty($participant['participation_level']);

                // Faculty may not finish the whole roster in one sitting —
                // students left blank simply stay "Not Submitted" and can
                // be recorded later from the assignment's own page.
                if (! $hasScore && ! $hasLevel) {
                    continue;
                }

                $assignment->submissions()->create([
                    'student_id' => $participant['student_id'],
                    'participation_level' => $participant['participation_level'] ?? null,
                    'score' => $hasScore ? $participant['score'] : null,
                    'feedback' => $participant['remarks'] ?? null,
                    'submitted_at' => now(),
                    'is_late' => false,
                    'graded_by' => $hasScore ? Auth::id() : null,
                    'graded_at' => $hasScore ? now() : null,
                ]);
            }

            return $assignment;
        });

        $statusMessage = $isDraft ? 'Recitation saved as draft.' : 'Recitation recorded.';

        return redirect()->route('assignments.show', [$course, $assignment])->with('status', $statusMessage);
    }

    public function createCaseStudy(Course $course): View
    {
        abort_unless($course->isManageableBy(Auth::user()), 403);

        return view('assignments.create_case_study', [
            'course' => $course,
            'modules' => $course->modules,
        ]);
    }

    public function storeCaseStudy(Request $request, Course $course): RedirectResponse
    {
        abort_unless($course->isManageableBy(Auth::user()), 403);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'instructions' => ['nullable', 'string'],
            'course_module_id' => ['nullable', 'exists:course_modules,id'],
            'max_score' => ['required', 'numeric', 'min:0'],
            'estimated_time' => ['nullable', 'string', 'max:100'],
            'allow_file_submission' => ['nullable', 'boolean'],
            'allow_url_submission' => ['nullable', 'boolean'],
            'available_from' => ['nullable', 'date'],
            'due_at' => ['required', 'date', 'after:available_from'],
            'allow_late' => ['nullable', 'boolean'],
            'save_as_draft' => ['nullable', 'boolean'],
            'attachments' => ['nullable', 'array'],
            'attachments.*' => ['file', 'max:20480'],
            'questions' => ['nullable', 'array'],
            'questions.*.title' => ['required', 'string', 'max:500'],
            'questions.*.points' => ['required', 'numeric', 'min:0'],
            'rubric_criteria' => ['required', 'array', 'min:1'],
            'rubric_criteria.*.title' => ['required', 'string', 'max:255'],
            'rubric_criteria.*.weight' => ['required', 'integer', 'min:1', 'max:100'],
            'rubric_criteria.*.excellent_description' => ['nullable', 'string'],
            'rubric_criteria.*.good_description' => ['nullable', 'string'],
            'rubric_criteria.*.satisfactory_description' => ['nullable', 'string'],
            'rubric_criteria.*.needs_improvement_description' => ['nullable', 'string'],
        ]);

        $totalWeight = array_sum(array_column($data['rubric_criteria'], 'weight'));

        if ($totalWeight !== 100) {
            return back()->withErrors(['rubric_criteria' => "Rubric weights must add up to 100% (currently {$totalWeight}%)."])->withInput();
        }

        if (! $request->boolean('allow_file_submission') && ! $request->boolean('allow_url_submission')) {
            return back()->withErrors(['allow_file_submission' => 'Allow at least one submission method (file upload or link/URL).'])->withInput();
        }

        $isDraft = $request->boolean('save_as_draft');

        $assignment = DB::transaction(function () use ($request, $data, $course, $isDraft) {
            $assignment = $course->assignments()->create([
                'type' => 'case_study',
                'status' => $isDraft ? 'draft' : 'active',
                'title' => $data['title'],
                'description' => $data['description'],
                // The case scenario/background reuses the existing
                // "instructions" column — same field Assignments already
                // use for free-form task text, just labeled "Case Content"
                // in this wizard.
                'instructions' => $data['instructions'] ?? null,
                'available_from' => $data['available_from'] ?? null,
                'due_at' => $data['due_at'],
                'max_score' => $data['max_score'],
                'allow_late' => $request->boolean('allow_late'),
                'course_module_id' => $data['course_module_id'] ?? null,
                'created_by' => Auth::id(),
                'estimated_time' => $data['estimated_time'] ?? null,
                'allow_file_submission' => $request->boolean('allow_file_submission'),
                'allow_url_submission' => $request->boolean('allow_url_submission'),
            ]);

            foreach ($data['rubric_criteria'] as $i => $criterion) {
                $assignment->rubricCriteria()->create([
                    'title' => $criterion['title'],
                    'weight' => $criterion['weight'],
                    'sort_order' => $i,
                    'excellent_description' => $criterion['excellent_description'] ?? null,
                    'good_description' => $criterion['good_description'] ?? null,
                    'satisfactory_description' => $criterion['satisfactory_description'] ?? null,
                    'needs_improvement_description' => $criterion['needs_improvement_description'] ?? null,
                ]);
            }

            // Guide Questions reuse the same lightweight structural-list
            // model as Problem Set's "Problems" — same shape (title +
            // points + order), just a different type tag so it's never
            // mixed with an actual Problem Set's items.
            foreach ($data['questions'] ?? [] as $i => $question) {
                $assignment->problemSetItems()->create([
                    'title' => $question['title'],
                    'type' => 'guide_question',
                    'points' => $question['points'],
                    'sort_order' => $i,
                ]);
            }

            foreach ($request->file('attachments', []) as $file) {
                $assignment->attachments()->create([
                    'uploaded_by' => Auth::id(),
                    'title' => $file->getClientOriginalName(),
                    'file_path' => $file->store("assignment-attachments/{$assignment->id}", 'local'),
                    'size' => $file->getSize(),
                ]);
            }

            return $assignment;
        });

        if ($assignment->isPosted()) {
            $this->notifier->notifyPosted($assignment);
        }

        $statusMessage = $isDraft ? 'Case study saved as draft.' : 'Case study posted.';

        return redirect()->route('assignments.show', [$course, $assignment])->with('status', $statusMessage);
    }

    public function createSurvey(Course $course): View
    {
        abort_unless($course->isManageableBy(Auth::user()), 403);

        return view('assignments.create_survey', ['course' => $course]);
    }

    public function storeSurvey(Request $request, Course $course): RedirectResponse
    {
        abort_unless($course->isManageableBy(Auth::user()), 403);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'available_from' => ['nullable', 'date'],
            'due_at' => ['required', 'date', 'after:available_from'],
            'save_as_draft' => ['nullable', 'boolean'],
            'shuffle_questions' => ['nullable', 'boolean'],
            'show_progress_bar' => ['nullable', 'boolean'],
            'thank_you_message' => ['nullable', 'string', 'max:1000'],
            'questions' => ['required', 'array', 'min:1'],
            'questions.*.question_text' => ['required', 'string', 'max:1000'],
            'questions.*.type' => ['required', Rule::in(array_keys(\App\Models\SurveyQuestion::TYPES))],
            'questions.*.required' => ['nullable', 'boolean'],
            'questions.*.allow_multiple' => ['nullable', 'boolean'],
            'questions.*.options' => ['nullable', 'array'],
            'questions.*.options.*' => ['nullable', 'string', 'max:255'],
        ]);

        foreach ($data['questions'] as $i => $question) {
            if ($question['type'] === 'multiple_choice' && count(array_filter($question['options'] ?? [])) < 2) {
                return back()->withErrors(['questions' => 'Question '.($i + 1).' (Multiple Choice) needs at least 2 options.'])->withInput();
            }
        }

        $isDraft = $request->boolean('save_as_draft');

        $assignment = DB::transaction(function () use ($request, $data, $course, $isDraft) {
            $assignment = $course->assignments()->create([
                'type' => 'survey',
                'status' => $isDraft ? 'draft' : 'active',
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'available_from' => $data['available_from'] ?? null,
                'due_at' => $data['due_at'],
                'max_score' => 0,
                'allow_late' => false,
                'created_by' => Auth::id(),
                'shuffle_questions' => $request->boolean('shuffle_questions'),
                'show_progress_bar' => $request->boolean('show_progress_bar', true),
                'thank_you_message' => $data['thank_you_message'] ?? null,
            ]);

            foreach ($data['questions'] as $i => $question) {
                $assignment->surveyQuestions()->create([
                    'question_text' => $question['question_text'],
                    'type' => $question['type'],
                    'options' => $question['type'] === 'multiple_choice' ? array_values(array_filter($question['options'] ?? [])) : null,
                    'allow_multiple' => $question['type'] === 'multiple_choice' && ! empty($question['allow_multiple']),
                    'required' => array_key_exists('required', $question) ? (bool) $question['required'] : true,
                    'sort_order' => $i,
                ]);
            }

            return $assignment;
        });

        $statusMessage = $isDraft ? 'Survey saved as draft.' : 'Survey posted.';

        return redirect()->route('assignments.show', [$course, $assignment])->with('status', $statusMessage);
    }

    public function downloadAttachment(Course $course, Assignment $assignment, AssignmentAttachment $attachment): StreamedResponse
    {
        abort_unless($course->isViewableBy(Auth::user()), 403);
        abort_unless($assignment->course_id === $course->id, 404);
        abort_unless($attachment->assignment_id === $assignment->id, 404);

        return Storage::disk('local')->download($attachment->file_path, $attachment->title);
    }
}

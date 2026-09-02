<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Quiz;
use App\Models\QuizQuestion;
use App\Services\CourseNotificationService;
use App\Services\QuizQuestionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class QuizController extends Controller
{
    public function __construct(
        private CourseNotificationService $notifier,
        private QuizQuestionService $questions,
    ) {
    }

    public function create(Course $course): View
    {
        abort_unless($course->isManageableBy(Auth::user()), 403);

        $presetType = in_array(request()->query('type'), Quiz::TYPES, true) ? request()->query('type') : 'quiz';

        return view('quizzes.create', [
            'course' => $course,
            'courses' => Auth::user()->coursesTaught()->orderBy('code')->get(),
            'modules' => $course->modules,
            'bankQuestions' => $course->questionBank()->with('options')->get(),
            'presetType' => $presetType,
        ]);
    }

    public function store(Request $request, Course $course): RedirectResponse
    {
        abort_unless($course->isManageableBy(Auth::user()), 403);

        $rules = [
            'type' => ['required', Rule::in(Quiz::TYPES)],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'time_limit_minutes' => ['nullable', 'integer', 'min:1'],
            'available_from' => ['nullable', 'date'],
            'available_until' => ['nullable', 'date', 'after_or_equal:available_from'],
            'max_attempts' => ['required', 'integer', 'min:1'],
            'shuffle_questions' => ['nullable', 'boolean'],
            'shuffle_choices' => ['nullable', 'boolean'],
            'one_question_per_page' => ['nullable', 'boolean'],
            'allow_backtracking' => ['nullable', 'boolean'],
            'show_results' => ['nullable', 'boolean'],
            'show_correct_answers' => ['nullable', 'boolean'],
            'course_module_id' => ['nullable', 'exists:course_modules,id'],
            'questions' => ['nullable', 'array'],
            'bank_question_ids' => ['nullable', 'array'],
            'bank_question_ids.*' => ['integer'],
            'save_as_draft' => ['nullable', 'boolean'],
        ];

        foreach ($this->questions->validationRules() as $field => $fieldRules) {
            $rules['questions.*.'.$field] = $fieldRules;
        }

        $data = $request->validate($rules);

        $request->validate([
            'questions' => [function ($attribute, $value, $fail) use ($request) {
                if (empty($value) && empty($request->input('bank_question_ids'))) {
                    $fail('Add at least one question, either new or from the question bank.');
                }
            }],
        ]);

        $bankQuestionIds = $course->questionBank()->whereIn('id', $data['bank_question_ids'] ?? [])->pluck('id');
        $isDraft = $request->boolean('save_as_draft');

        $behavior = [
            'shuffle_questions' => $request->boolean('shuffle_questions'),
            'shuffle_choices' => $request->boolean('shuffle_choices'),
            'one_question_per_page' => $request->boolean('one_question_per_page'),
            'allow_backtracking' => $request->boolean('allow_backtracking'),
            'show_results' => $request->boolean('show_results'),
            'show_correct_answers' => $request->boolean('show_correct_answers'),
        ];

        $quiz = DB::transaction(function () use ($data, $course, $bankQuestionIds, $behavior, $isDraft) {
            $quiz = $course->quizzes()->create($behavior + [
                'type' => $data['type'],
                'status' => $isDraft ? 'draft' : 'active',
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'time_limit_minutes' => $data['time_limit_minutes'] ?? null,
                'available_from' => $data['available_from'] ?? null,
                'available_until' => $data['available_until'] ?? null,
                'max_attempts' => $data['max_attempts'],
                'course_module_id' => $data['course_module_id'] ?? null,
                'created_by' => Auth::id(),
            ]);

            $sortOrder = 0;

            foreach (($data['questions'] ?? []) as $q) {
                $question = $this->questions->create($course, $q);
                $quiz->questions()->attach($question->id, ['sort_order' => $sortOrder++]);
            }

            foreach ($bankQuestionIds as $questionId) {
                $quiz->questions()->attach($questionId, ['sort_order' => $sortOrder++]);
            }

            return $quiz;
        });

        $typeLabel = $quiz->typeMeta()['label'];

        if ($quiz->isAvailable()) {
            $dueText = $quiz->available_until ? " Due {$quiz->available_until->format('M d, Y g:i A')}." : '';

            $this->notifier->notifyEnrolledStudents(
                $course,
                'quiz_posted',
                "New {$typeLabel} posted",
                "\"{$quiz->title}\" was posted in {$course->code}.{$dueText}",
                route('courses.show', $course).'#activities'
            );
        }

        $statusMessage = $isDraft
            ? "{$typeLabel} \"{$quiz->title}\" saved as draft."
            : "{$typeLabel} \"{$quiz->title}\" created.";

        return redirect(route('courses.show', $course).'#activities')->with('status', $statusMessage);
    }

    public function show(Course $course, Quiz $quiz): View
    {
        abort_unless($course->isManageableBy(Auth::user()), 403);
        abort_unless($quiz->course_id === $course->id, 404);

        $quiz->load(['questions.options']);

        $pendingAttempts = $quiz->attempts()
            ->where('needs_manual_grading', true)
            ->with(['student', 'answers.question', 'answers.selectedOption'])
            ->get();

        return view('quizzes.show', ['course' => $course, 'quiz' => $quiz, 'pendingAttempts' => $pendingAttempts]);
    }

    /**
     * Read-only walkthrough of the quiz as students will see it — no
     * attempt is created, nothing can be submitted. Options are shuffled
     * using the quiz's own id as the seed (stable across reloads) rather
     * than an attempt id, since there is no real attempt here.
     */
    public function preview(Course $course, Quiz $quiz): View
    {
        abort_unless($course->isManageableBy(Auth::user()), 403);
        abort_unless($quiz->course_id === $course->id, 404);

        $quiz->load(['questions.options']);

        $questions = $quiz->shuffle_questions ? $quiz->questions->shuffle($quiz->id) : $quiz->questions;

        if ($quiz->shuffle_choices) {
            foreach ($questions as $question) {
                if (in_array($question->type, ['multiple_choice', 'multiple_answer'], true)) {
                    $question->setRelation('options', $question->options->shuffle($quiz->id + $question->id));
                }
            }
        }

        $groupedQuestions = QuizQuestion::groupedForDisplay($questions);

        return view('quizzes.preview', ['course' => $course, 'quiz' => $quiz, 'groupedQuestions' => $groupedQuestions]);
    }

    public function destroy(Course $course, Quiz $quiz): RedirectResponse
    {
        abort_unless($course->isManageableBy(Auth::user()), 403);
        abort_unless($quiz->course_id === $course->id, 404);

        $typeLabel = $quiz->typeMeta()['label'];
        $quiz->delete();

        return redirect()->route('courses.show', $course)->with('status', "{$typeLabel} deleted.");
    }

    public function publish(Course $course, Quiz $quiz): RedirectResponse
    {
        abort_unless($course->isManageableBy(Auth::user()), 403);
        abort_unless($quiz->course_id === $course->id, 404);

        $quiz->update(['status' => 'active']);
        $typeLabel = $quiz->typeMeta()['label'];

        if ($quiz->isAvailable()) {
            $dueText = $quiz->available_until ? " Due {$quiz->available_until->format('M d, Y g:i A')}." : '';

            $this->notifier->notifyEnrolledStudents(
                $course,
                'quiz_posted',
                "New {$typeLabel} posted",
                "\"{$quiz->title}\" was posted in {$course->code}.{$dueText}",
                route('courses.show', $course).'#activities'
            );
        }

        return back()->with('status', "{$typeLabel} published.");
    }

    public function archive(Course $course, Quiz $quiz): RedirectResponse
    {
        abort_unless($course->isManageableBy(Auth::user()), 403);
        abort_unless($quiz->course_id === $course->id, 404);

        $quiz->update(['status' => 'archived']);

        return back()->with('status', "{$quiz->typeMeta()['label']} archived.");
    }

    public function restore(Course $course, Quiz $quiz): RedirectResponse
    {
        abort_unless($course->isManageableBy(Auth::user()), 403);
        abort_unless($quiz->course_id === $course->id, 404);

        $quiz->update(['status' => 'active']);

        return back()->with('status', "{$quiz->typeMeta()['label']} restored.");
    }
}

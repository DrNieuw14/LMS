<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Quiz;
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
            'course_module_id' => ['nullable', 'exists:course_modules,id'],
            'questions' => ['nullable', 'array'],
            'bank_question_ids' => ['nullable', 'array'],
            'bank_question_ids.*' => ['integer'],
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
        $shuffleQuestions = $request->boolean('shuffle_questions');

        $quiz = DB::transaction(function () use ($data, $course, $bankQuestionIds, $shuffleQuestions) {
            $quiz = $course->quizzes()->create([
                'type' => $data['type'],
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'time_limit_minutes' => $data['time_limit_minutes'] ?? null,
                'available_from' => $data['available_from'] ?? null,
                'available_until' => $data['available_until'] ?? null,
                'max_attempts' => $data['max_attempts'],
                'shuffle_questions' => $shuffleQuestions,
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

        return redirect(route('courses.show', $course).'#activities')->with('status', "{$typeLabel} \"{$quiz->title}\" created.");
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

    public function destroy(Course $course, Quiz $quiz): RedirectResponse
    {
        abort_unless($course->isManageableBy(Auth::user()), 403);
        abort_unless($quiz->course_id === $course->id, 404);

        $typeLabel = $quiz->typeMeta()['label'];
        $quiz->delete();

        return redirect()->route('courses.show', $course)->with('status', "{$typeLabel} deleted.");
    }
}

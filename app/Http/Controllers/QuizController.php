<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Quiz;
use App\Models\QuizQuestion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class QuizController extends Controller
{
    public function create(Course $course): View
    {
        abort_unless($course->isManageableBy(Auth::user()), 403);

        return view('quizzes.create', ['course' => $course]);
    }

    public function store(Request $request, Course $course): RedirectResponse
    {
        abort_unless($course->isManageableBy(Auth::user()), 403);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'time_limit_minutes' => ['nullable', 'integer', 'min:1'],
            'available_from' => ['nullable', 'date'],
            'available_until' => ['nullable', 'date', 'after_or_equal:available_from'],
            'max_attempts' => ['required', 'integer', 'min:1'],
            'questions' => ['required', 'array', 'min:1'],
            'questions.*.type' => ['required', Rule::in(QuizQuestion::TYPES)],
            'questions.*.question_text' => ['required', 'string'],
            'questions.*.points' => ['required', 'numeric', 'min:0.01'],
            'questions.*.options' => ['nullable', 'array'],
            'questions.*.options.*.option_text' => ['nullable', 'string'],
            'questions.*.correct_option' => ['nullable', 'integer'],
        ]);

        $quiz = DB::transaction(function () use ($data, $course) {
            $quiz = $course->quizzes()->create([
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'time_limit_minutes' => $data['time_limit_minutes'] ?? null,
                'available_from' => $data['available_from'] ?? null,
                'available_until' => $data['available_until'] ?? null,
                'max_attempts' => $data['max_attempts'],
                'created_by' => Auth::id(),
            ]);

            foreach ($data['questions'] as $i => $q) {
                $question = $quiz->questions()->create([
                    'type' => $q['type'],
                    'question_text' => $q['question_text'],
                    'points' => $q['points'],
                    'sort_order' => $i,
                ]);

                if (in_array($q['type'], QuizQuestion::OBJECTIVE_TYPES, true)) {
                    $correctIndex = (int) ($q['correct_option'] ?? -1);

                    foreach (($q['options'] ?? []) as $j => $opt) {
                        if (! isset($opt['option_text']) || $opt['option_text'] === '') {
                            continue;
                        }

                        $question->options()->create([
                            'option_text' => $opt['option_text'],
                            'is_correct' => $j === $correctIndex,
                            'sort_order' => $j,
                        ]);
                    }
                }
            }

            return $quiz;
        });

        return redirect()->route('courses.show', $course)->with('status', 'Quiz "'.$quiz->title.'" created.');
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

        $quiz->delete();

        return redirect()->route('courses.show', $course)->with('status', 'Quiz deleted.');
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\QuizAttemptAnswer;
use App\Models\QuizQuestion;
use App\Models\Notification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class QuizAttemptController extends Controller
{
    /**
     * Finds the student's in-progress attempt, or starts a new one if none
     * exists and they haven't exhausted max_attempts.
     */
    public function take(Course $course, Quiz $quiz): View|RedirectResponse
    {
        $user = Auth::user();
        abort_unless($user->isStudent() && $course->isViewableBy($user), 403);
        abort_unless($quiz->course_id === $course->id, 404);
        abort_unless($quiz->isAvailable(), 403, 'This quiz is not currently available.');

        $quiz->load(['questions.options']);

        $attempt = QuizAttempt::where('quiz_id', $quiz->id)
            ->where('student_id', $user->id)
            ->where('status', 'in_progress')
            ->first();

        if (! $attempt) {
            $attemptCount = QuizAttempt::where('quiz_id', $quiz->id)->where('student_id', $user->id)->count();

            if ($attemptCount >= $quiz->max_attempts) {
                $last = QuizAttempt::where('quiz_id', $quiz->id)->where('student_id', $user->id)->latest('attempt_number')->first();

                return redirect()->route('quiz-attempts.result', [$course, $quiz, $last])
                    ->with('status', 'You have used all your attempts for this quiz.');
            }

            $attempt = QuizAttempt::create([
                'quiz_id' => $quiz->id,
                'student_id' => $user->id,
                'attempt_number' => $attemptCount + 1,
                'started_at' => now(),
                'max_possible_score' => $quiz->totalPoints(),
                'status' => 'in_progress',
            ]);
        }

        $questions = $quiz->shuffle_questions ? $quiz->questions->shuffle($attempt->id) : $quiz->questions;

        if ($quiz->shuffle_choices) {
            foreach ($questions as $question) {
                if (in_array($question->type, ['multiple_choice', 'multiple_answer'], true)) {
                    $question->setRelation('options', $question->options->shuffle($attempt->id + $question->id));
                }
            }
        }

        // Grouped into type sections ("Part I: Multiple Choice", etc.) for
        // display; a shuffle above still lands within its own section since
        // groupedForDisplay() preserves relative order per group. Flattening
        // the groups back out gives the one-question-per-page mode the same
        // final order to index into.
        $groupedQuestions = QuizQuestion::groupedForDisplay($questions);
        $orderedQuestions = collect($groupedQuestions)->flatMap(fn ($g) => $g['questions'])->values();

        return view('quiz_attempts.take', [
            'course' => $course,
            'quiz' => $quiz,
            'attempt' => $attempt,
            'questions' => $orderedQuestions,
            'groupedQuestions' => $groupedQuestions,
        ]);
    }

    public function submit(Request $request, Course $course, Quiz $quiz, QuizAttempt $attempt): RedirectResponse
    {
        $user = Auth::user();
        abort_unless($attempt->student_id === $user->id, 403);
        abort_unless($attempt->quiz_id === $quiz->id && $quiz->course_id === $course->id, 404);
        abort_unless($attempt->status === 'in_progress', 403, 'This attempt was already submitted.');

        $quiz->load(['questions.options']);

        $answers = $request->input('answers', []);

        DB::transaction(function () use ($quiz, $attempt, $answers) {
            foreach ($quiz->questions as $question) {
                $this->gradeQuestion($quiz, $attempt, $question, $answers[$question->id] ?? null);
            }

            $attempt->submitted_at = now();
            $attempt->save();
            $attempt->recalculate();
        });

        return redirect()->route('quiz-attempts.result', [$course, $quiz, $attempt]);
    }

    private function gradeQuestion(Quiz $quiz, QuizAttempt $attempt, QuizQuestion $question, mixed $raw): void
    {
        $points = $quiz->pointsFor($question);

        $payload = [
            'attempt_id' => $attempt->id,
            'question_id' => $question->id,
        ];

        if ($question->isSingleSelect()) {
            $optionId = $raw ? (int) $raw : null;
            $option = $optionId ? $question->options->firstWhere('id', $optionId) : null;

            $payload['selected_option_id'] = $optionId;
            $payload['is_correct'] = $option?->is_correct ?? false;
            $payload['points_awarded'] = ($option?->is_correct ?? false) ? $points : 0;
            $payload['graded_at'] = now();
        } elseif ($question->isMultiSelect()) {
            $submittedIds = collect((array) $raw)->map(fn ($v) => (int) $v)->sort()->values();
            $correctIds = $question->options->where('is_correct', true)->pluck('id')->sort()->values();

            $payload['is_correct'] = $submittedIds->all() === $correctIds->all();
            $payload['points_awarded'] = $payload['is_correct'] ? $points : 0;
            $payload['graded_at'] = now();
        } elseif ($question->isMatching()) {
            $submitted = (array) $raw; // [option_id => matched text]
            $total = $question->options->count();
            $correctCount = $question->options->filter(function ($option) use ($submitted) {
                $answer = trim((string) ($submitted[$option->id] ?? ''));

                return $answer !== '' && strcasecmp($answer, (string) $option->match_text) === 0;
            })->count();

            $payload['is_correct'] = $total > 0 && $correctCount === $total;
            $payload['points_awarded'] = $total > 0 ? round(($correctCount / $total) * $points, 2) : 0;
            $payload['graded_at'] = now();
        } elseif ($question->isNumerical()) {
            $payload['answer_text'] = $raw !== null ? (string) $raw : null;

            $submittedNumber = is_numeric($raw) ? (float) $raw : null;
            $correct = $submittedNumber !== null
                && $question->correct_answer !== null
                && abs($submittedNumber - (float) $question->correct_answer) <= (float) ($question->tolerance ?? 0);

            $payload['is_correct'] = $correct;
            $payload['points_awarded'] = $correct ? $points : 0;
            $payload['graded_at'] = now();
        } elseif ($question->isFillBlank()) {
            $payload['answer_text'] = $raw;

            $normalized = strtolower(trim((string) $raw));
            $accepted = collect($question->accepted_answers ?? [])->map(fn ($a) => strtolower(trim($a)));
            $correct = $normalized !== '' && $accepted->contains($normalized);

            $payload['is_correct'] = $correct;
            $payload['points_awarded'] = $correct ? $points : 0;
            $payload['graded_at'] = now();
        } else {
            // Manual grading (short_answer, essay) — left pending for faculty.
            $payload['answer_text'] = $raw;
            $payload['points_awarded'] = null;
            $payload['is_correct'] = null;
        }

        $answer = QuizAttemptAnswer::updateOrCreate(
            ['attempt_id' => $attempt->id, 'question_id' => $question->id],
            $payload
        );

        if ($question->isMultiSelect()) {
            $answer->selections()->delete();
            $submittedIds = collect((array) $raw)->map(fn ($v) => (int) $v);

            foreach ($submittedIds as $optionId) {
                $option = $question->options->firstWhere('id', $optionId);

                if ($option) {
                    $answer->selections()->create([
                        'quiz_question_option_id' => $option->id,
                        'is_correct' => $option->is_correct,
                    ]);
                }
            }
        } elseif ($question->isMatching()) {
            $answer->selections()->delete();
            $submitted = (array) $raw;

            foreach ($question->options as $option) {
                $responseText = $submitted[$option->id] ?? null;

                $answer->selections()->create([
                    'quiz_question_option_id' => $option->id,
                    'response_text' => $responseText,
                    'is_correct' => $responseText !== null && $responseText !== ''
                        && strcasecmp(trim($responseText), (string) $option->match_text) === 0,
                ]);
            }
        }
    }

    public function result(Course $course, Quiz $quiz, QuizAttempt $attempt): View
    {
        $user = Auth::user();
        $canView = $attempt->student_id === $user->id || $course->isManageableBy($user);

        abort_unless($canView, 403);
        abort_unless($attempt->quiz_id === $quiz->id && $quiz->course_id === $course->id, 404);

        $attempt->load(['answers.question.options', 'answers.selectedOption', 'answers.selections']);

        return view('quiz_attempts.result', [
            'course' => $course,
            'quiz' => $quiz,
            'attempt' => $attempt,
            'isFaculty' => $course->isManageableBy($user),
        ]);
    }

    public function grade(Request $request, Course $course, Quiz $quiz, QuizAttempt $attempt): RedirectResponse
    {
        abort_unless($course->isManageableBy(Auth::user()), 403);
        abort_unless($attempt->quiz_id === $quiz->id && $quiz->course_id === $course->id, 404);

        $data = $request->validate([
            'scores' => ['required', 'array'],
            'scores.*' => ['nullable', 'numeric', 'min:0'],
        ]);

        DB::transaction(function () use ($data, $attempt, $quiz) {
            foreach ($data['scores'] as $answerId => $score) {
                if ($score === null || $score === '') {
                    continue;
                }

                $answer = QuizAttemptAnswer::where('attempt_id', $attempt->id)->findOrFail($answerId);

                $answer->update([
                    'points_awarded' => min((float) $score, $quiz->pointsFor($answer->question)),
                    'is_correct' => null,
                    'graded_by' => Auth::id(),
                    'graded_at' => now(),
                ]);
            }

            $attempt->recalculate();

            if ($attempt->status === 'graded') {
                Notification::create([
                    'user_id' => $attempt->student_id,
                    'type' => 'quiz_graded',
                    'title' => 'Quiz graded',
                    'message' => "\"{$attempt->quiz->title}\" was graded: {$attempt->score}/{$attempt->max_possible_score}.",
                    'url' => route('quiz-attempts.result', [$course, $quiz, $attempt]),
                ]);
            }
        });

        return back()->with('status', 'Grades saved.');
    }
}

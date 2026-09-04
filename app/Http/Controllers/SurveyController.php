<?php

namespace App\Http\Controllers;

use App\Models\Assignment;
use App\Models\Course;
use App\Models\SurveyAnswer;
use App\Models\SurveyResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SurveyController extends Controller
{
    public function index(Course $course, Assignment $assignment): View|RedirectResponse
    {
        $user = Auth::user();
        abort_unless($course->isViewableBy($user), 403);
        abort_unless($assignment->course_id === $course->id, 404);
        abort_unless($assignment->type === 'survey', 404);

        $manageable = $course->isManageableBy($user);

        if (! $manageable && ! $assignment->isPosted()) {
            $message = $assignment->available_from
                ? 'This survey isn\'t open yet — check back on '.$assignment->available_from->format('M d, Y g:i A').'.'
                : 'This survey isn\'t open yet.';

            return redirect()->route('courses.show', $course)->with('status', $message);
        }

        $assignment->load('surveyQuestions');

        if ($manageable) {
            $course->load('students');
            $responses = $assignment->surveyResponses()->with(['student', 'answers'])->get();

            $questionSummaries = $assignment->surveyQuestions->map(function ($question) use ($responses) {
                $answers = $responses->pluck('answers')->flatten()->where('survey_question_id', $question->id);

                $counts = null;
                $openAnswers = null;

                if (in_array($question->type, ['rating_scale', 'likert_scale', 'multiple_choice'], true)) {
                    $counts = collect($question->choices())->mapWithKeys(fn ($choice) => [$choice => 0]);

                    foreach ($answers as $answer) {
                        $values = $question->allow_multiple ? ($answer->selected_options ?? []) : [$answer->answer_text];

                        foreach ($values as $value) {
                            if ($counts->has($value)) {
                                $counts[$value] = $counts[$value] + 1;
                            }
                        }
                    }
                } else {
                    $openAnswers = $answers->map(fn ($answer) => (object) [
                        'text' => $answer->answer_text,
                        'respondent' => $responses->firstWhere('id', $answer->survey_response_id)?->student?->name ?? 'Unknown',
                    ])->values();
                }

                return (object) [
                    'question' => $question,
                    'responseCount' => $answers->count(),
                    'counts' => $counts,
                    'maxCount' => $counts ? max($counts->max(), 1) : null,
                    'openAnswers' => $openAnswers,
                ];
            });

            return view('surveys.results', [
                'course' => $course,
                'assignment' => $assignment,
                'responses' => $responses,
                'questionSummaries' => $questionSummaries,
                'totalStudents' => $course->students->count(),
            ]);
        }

        $myResponse = SurveyResponse::where('assignment_id', $assignment->id)
            ->where('student_id', $user->id)
            ->with('answers')
            ->first();

        $questions = $assignment->shuffle_questions && ! $myResponse
            ? $assignment->surveyQuestions->shuffle()
            : $assignment->surveyQuestions;

        return view('surveys.respond', [
            'course' => $course,
            'assignment' => $assignment,
            'questions' => $questions,
            'myResponse' => $myResponse,
            'isOpen' => ! $assignment->isPastDue(),
        ]);
    }

    public function respond(Request $request, Course $course, Assignment $assignment): RedirectResponse
    {
        $user = Auth::user();
        abort_unless($user->isStudent() && $course->isViewableBy($user), 403);
        abort_unless($assignment->course_id === $course->id, 404);
        abort_unless($assignment->type === 'survey', 404);
        abort_unless(! $assignment->isPastDue(), 403, 'This survey is closed.');

        $data = $request->validate([
            'answers' => ['nullable', 'array'],
        ]);

        $answers = $data['answers'] ?? [];

        foreach ($assignment->surveyQuestions as $question) {
            if (! $question->required) {
                continue;
            }

            $value = $answers[$question->id] ?? null;
            $isBlank = $question->allow_multiple ? empty($value) : ($value === null || $value === '');

            if ($isBlank) {
                return back()->withErrors(['answers' => 'Please answer all required questions.'])->withInput();
            }
        }

        DB::transaction(function () use ($assignment, $user, $answers) {
            $response = SurveyResponse::updateOrCreate(
                ['assignment_id' => $assignment->id, 'student_id' => $user->id],
                ['submitted_at' => now()]
            );

            foreach ($assignment->surveyQuestions as $question) {
                $value = $answers[$question->id] ?? null;

                if ($value === null || $value === '' || $value === []) {
                    $response->answers()->where('survey_question_id', $question->id)->delete();

                    continue;
                }

                SurveyAnswer::updateOrCreate(
                    ['survey_response_id' => $response->id, 'survey_question_id' => $question->id],
                    $question->allow_multiple
                        ? ['selected_options' => (array) $value, 'answer_text' => null]
                        : ['answer_text' => is_array($value) ? implode(', ', $value) : $value, 'selected_options' => null]
                );
            }
        });

        return back()->with('status', 'Thanks — your response was recorded.');
    }
}

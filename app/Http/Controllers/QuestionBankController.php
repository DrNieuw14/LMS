<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\QuizAttemptAnswer;
use App\Models\QuizQuestion;
use App\Services\QuizQuestionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class QuestionBankController extends Controller
{
    public function __construct(private QuizQuestionService $questions)
    {
    }

    public function index(Request $request, Course $course): View
    {
        abort_unless($course->isManageableBy(Auth::user()), 403);

        $type = $request->query('type', '');
        $search = $request->query('search', '');

        $query = $course->questionBank()->with('options')->withCount('quizzes');

        if ($type) {
            $query->where('type', $type);
        }

        if ($search) {
            $query->where('question_text', 'like', "%{$search}%");
        }

        return view('question_bank.index', [
            'course' => $course,
            'questions' => $query->get(),
            'type' => $type,
            'search' => $search,
        ]);
    }

    public function create(Course $course): View
    {
        abort_unless($course->isManageableBy(Auth::user()), 403);

        return view('question_bank.create', ['course' => $course, 'question' => null]);
    }

    public function store(Request $request, Course $course): RedirectResponse
    {
        abort_unless($course->isManageableBy(Auth::user()), 403);

        $data = $request->validate($this->questions->validationRules());

        DB::transaction(fn () => $this->questions->create($course, $data));

        return redirect()->route('question-bank.index', $course)->with('status', 'Question added to the bank.');
    }

    public function edit(Course $course, QuizQuestion $question): View
    {
        abort_unless($course->isManageableBy(Auth::user()), 403);
        abort_unless($question->course_id === $course->id, 404);

        $question->load('options');

        return view('question_bank.create', ['course' => $course, 'question' => $question]);
    }

    public function update(Request $request, Course $course, QuizQuestion $question): RedirectResponse
    {
        abort_unless($course->isManageableBy(Auth::user()), 403);
        abort_unless($question->course_id === $course->id, 404);

        // update() rebuilds the option rows from scratch, which would
        // cascade-delete any quiz_attempt_answer_selections pointing at the
        // old options — silently destroying a student's already-graded
        // answer detail. Once a question has been answered, it's frozen.
        if (QuizAttemptAnswer::where('question_id', $question->id)->exists()) {
            return back()->with('error', 'This question has already been answered by a student — editing it would corrupt their grading history. Create a new question instead.');
        }

        $data = $request->validate($this->questions->validationRules());

        DB::transaction(fn () => $this->questions->update($question, $data));

        return redirect()->route('question-bank.index', $course)->with('status', 'Question updated.');
    }

    public function destroy(Course $course, QuizQuestion $question): RedirectResponse
    {
        abort_unless($course->isManageableBy(Auth::user()), 403);
        abort_unless($question->course_id === $course->id, 404);

        if ($question->quizzes()->exists()) {
            return back()->with('error', 'This question is used in a quiz — remove it from that quiz first.');
        }

        $question->delete();

        return back()->with('status', 'Question deleted.');
    }
}

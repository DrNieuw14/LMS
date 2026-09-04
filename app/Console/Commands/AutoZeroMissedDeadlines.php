<?php

namespace App\Console\Commands;

use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Notification;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\QuizAttemptAnswer;
use Illuminate\Console\Command;

class AutoZeroMissedDeadlines extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:auto-zero-missed-deadlines';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Automatically score 0 for students who did not submit an assignment, or did not complete a quiz/exam, by its deadline.';

    public function handle(): void
    {
        $assignmentCount = $this->zeroMissedAssignments();
        [$expiredCount, $neverStartedCount] = $this->zeroMissedQuizzes();

        $this->info("Auto-zeroed {$assignmentCount} assignment submission(s), {$expiredCount} expired quiz attempt(s), {$neverStartedCount} never-started quiz attempt(s).");
    }

    /**
     * Any posted assignment past its due date gets a 0, no-submission row
     * for every enrolled student who never submitted at all — regardless of
     * whether late submissions are allowed, since a genuine late submission
     * afterward simply overwrites this placeholder (see
     * SubmissionController::store()'s `auto_scored => false` reset). This is
     * what makes the sweep safe to run repeatedly: once a student has any
     * AssignmentSubmission row, they're never touched again.
     *
     * Recitation is excluded — there's no student-submission deadline to
     * miss there; a student without a row just hasn't been recorded by
     * faculty yet, and should stay open for recording indefinitely rather
     * than being force-zeroed by this sweep.
     */
    protected function zeroMissedAssignments(): int
    {
        $count = 0;

        $assignments = Assignment::where('status', 'active')
            ->where('type', '!=', 'recitation')
            ->where('due_at', '<=', now())
            ->with(['course.students', 'submissions'])
            ->get();

        foreach ($assignments as $assignment) {
            $submittedStudentIds = $assignment->submissions->pluck('student_id');

            foreach ($assignment->course->students as $student) {
                if ($submittedStudentIds->contains($student->id)) {
                    continue;
                }

                AssignmentSubmission::create([
                    'assignment_id' => $assignment->id,
                    'student_id' => $student->id,
                    'submitted_at' => null,
                    'is_late' => false,
                    'score' => 0,
                    'feedback' => 'No submission was received by the deadline — automatically scored 0.',
                    'graded_at' => now(),
                    'auto_scored' => true,
                ]);

                Notification::create([
                    'user_id' => $student->id,
                    'type' => 'assignment_graded',
                    'title' => 'Assignment auto-scored',
                    'message' => "You did not submit \"{$assignment->title}\" in {$assignment->course->code} by the deadline — automatically scored 0/{$assignment->max_score}.",
                    'url' => route('assignments.show', [$assignment->course, $assignment]),
                ]);

                $count++;
            }
        }

        return $count;
    }

    /**
     * Two missed-deadline cases for a quiz/exam:
     *  (a) an in-progress attempt whose personal time limit or the quiz's
     *      own availability window has expired — auto-submitted as-is
     *      (nothing is lost: answers are only ever persisted at submit
     *      time, so an abandoned attempt genuinely has none recorded yet).
     *  (b) a student with zero attempts at all, once the quiz's
     *      availability window has fully closed.
     * Both are naturally idempotent: (a) only matches status='in_progress',
     * and (b) only matches students with no attempt row — either way, once
     * this sweep touches a student for a given quiz, they won't match
     * again on a later run.
     */
    protected function zeroMissedQuizzes(): array
    {
        $expiredCount = 0;
        $neverStartedCount = 0;

        $quizzes = Quiz::where('status', 'active')
            ->where(function ($q) {
                $q->whereNotNull('available_until')->orWhereNotNull('time_limit_minutes');
            })
            ->with(['course.students', 'attempts', 'questions.options'])
            ->get();

        foreach ($quizzes as $quiz) {
            foreach ($quiz->attempts->where('status', 'in_progress') as $attempt) {
                if (! $this->attemptHasExpired($quiz, $attempt)) {
                    continue;
                }

                $this->autoZeroAttempt($quiz, $attempt);
                $this->notifyQuizAutoZero($quiz, $attempt);
                $expiredCount++;
            }

            // Can only say a never-started student "missed" the quiz once
            // its whole window has closed — time_limit_minutes alone only
            // governs an attempt already in progress.
            if (! $quiz->available_until || now()->isBefore($quiz->available_until)) {
                continue;
            }

            $attemptedStudentIds = $quiz->attempts->pluck('student_id')->unique();

            foreach ($quiz->course->students as $student) {
                if ($attemptedStudentIds->contains($student->id)) {
                    continue;
                }

                $attempt = QuizAttempt::create([
                    'quiz_id' => $quiz->id,
                    'student_id' => $student->id,
                    'attempt_number' => 1,
                    'started_at' => $quiz->available_until,
                    'max_possible_score' => $quiz->totalPoints(),
                    'status' => 'in_progress',
                ]);

                $this->autoZeroAttempt($quiz, $attempt);
                $this->notifyQuizAutoZero($quiz, $attempt);
                $neverStartedCount++;
            }
        }

        return [$expiredCount, $neverStartedCount];
    }

    protected function attemptHasExpired(Quiz $quiz, QuizAttempt $attempt): bool
    {
        if ($quiz->available_until && now()->isAfter($quiz->available_until)) {
            return true;
        }

        if ($quiz->time_limit_minutes && $attempt->started_at) {
            return now()->isAfter($attempt->started_at->copy()->addMinutes($quiz->time_limit_minutes));
        }

        return false;
    }

    /**
     * Grades every question 0 directly — including essay/short-answer types,
     * which normally sit pending for manual review. A blank answer here is
     * final, not "ungraded": there's nothing for faculty to review.
     */
    protected function autoZeroAttempt(Quiz $quiz, QuizAttempt $attempt): void
    {
        foreach ($quiz->questions as $question) {
            QuizAttemptAnswer::updateOrCreate(
                ['attempt_id' => $attempt->id, 'question_id' => $question->id],
                [
                    'selected_option_id' => null,
                    'answer_text' => null,
                    'points_awarded' => 0,
                    'is_correct' => false,
                    'graded_at' => now(),
                ]
            );
        }

        $attempt->update([
            'submitted_at' => now(),
            'score' => 0,
            'needs_manual_grading' => false,
            'status' => 'graded',
            'is_auto_submitted' => true,
        ]);
    }

    protected function notifyQuizAutoZero(Quiz $quiz, QuizAttempt $attempt): void
    {
        $quiz->loadMissing('course');
        $typeLabel = $quiz->typeMeta()['label'];

        Notification::create([
            'user_id' => $attempt->student_id,
            'type' => 'quiz_graded',
            'title' => "{$typeLabel} auto-scored",
            'message' => "You did not complete \"{$quiz->title}\" in {$quiz->course->code} by the deadline — automatically scored 0/{$attempt->max_possible_score}.",
            'url' => route('quiz-attempts.result', [$quiz->course, $quiz, $attempt]),
        ]);
    }
}

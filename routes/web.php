<?php

use App\Http\Controllers\ActivityController;
use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\AssignmentController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\CourseJoinController;
use App\Http\Controllers\CourseModuleController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DiscussionController;
use App\Http\Controllers\EnrollmentController;
use App\Http\Controllers\GradebookController;
use App\Http\Controllers\MaterialController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\QuestionBankController;
use App\Http\Controllers\QuizAttemptController;
use App\Http\Controllers\QuizController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\SubmissionController;
use App\Http\Controllers\SurveyController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check() ? redirect()->route('dashboard') : view('welcome');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::post('/profile/photo', [ProfileController::class, 'uploadPhoto'])->name('profile.upload-photo');

    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
});

// Faculty-only routes: course/material/announcement/assignment/quiz authoring, grading queues.
Route::middleware(['auth', 'verified', 'role:faculty'])->group(function () {
    Route::get('/courses/create', [CourseController::class, 'create'])->name('courses.create');
    Route::post('/courses', [CourseController::class, 'store'])->name('courses.store');

    Route::get('/students', [StudentController::class, 'index'])->name('students.index');
    Route::get('/announce', [AnnouncementController::class, 'index'])->name('announce.index');
    Route::get('/analytics', [AnalyticsController::class, 'index'])->name('analytics.index');

    Route::get('/calendar/events/create', [CalendarController::class, 'create'])->name('calendar.events.create');
    Route::post('/calendar/events', [CalendarController::class, 'store'])->name('calendar.events.store');
    Route::get('/calendar/events/{event}/edit', [CalendarController::class, 'edit'])->name('calendar.events.edit');
    Route::put('/calendar/events/{event}', [CalendarController::class, 'update'])->name('calendar.events.update');
    Route::delete('/calendar/events/{event}', [CalendarController::class, 'destroy'])->name('calendar.events.destroy');
});

// Faculty or Student: messaging. Faculty may message students enrolled in
// their own courses; students may message faculty teaching a course they're
// enrolled in. Controller-level MessagingService::canMessage() enforces this
// per-pair — this middleware only narrows it to the two roles that can
// message at all. "create" is registered before the "{conversation}"
// wildcard show route for the same reason noted below on assignments/create.
Route::middleware(['auth', 'verified', 'role:faculty,student'])->group(function () {
    Route::get('/activities', [ActivityController::class, 'index'])->name('activities.index');

    Route::get('/messages', [MessageController::class, 'index'])->name('messages.index');
    Route::get('/messages/create', [MessageController::class, 'create'])->name('messages.create');
    Route::post('/messages', [MessageController::class, 'store'])->name('messages.store');
    Route::get('/messages/{conversation}', [MessageController::class, 'show'])->name('messages.show');
    Route::post('/messages/{conversation}/reply', [MessageController::class, 'reply'])->name('messages.reply');
    Route::post('/messages/{conversation}/star', [MessageController::class, 'toggleStar'])->name('messages.star');
    Route::post('/messages/{conversation}/archive', [MessageController::class, 'toggleArchive'])->name('messages.archive');

    Route::get('/calendar', [CalendarController::class, 'index'])->name('calendar.index');
});

// Student-only routes: my-courses, submissions, quiz-taking, own grades.
Route::middleware(['auth', 'verified', 'role:student'])->group(function () {
    //
});

// Admin-only routes: course catalog oversight, enrollment mgmt, reports.
Route::middleware(['auth', 'verified', 'role:admin'])->group(function () {
    Route::get('/enrollments', [EnrollmentController::class, 'index'])->name('enrollments.index');

    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
});

// Faculty or Admin: authoring actions on a course's content. Controller-level
// isManageableBy() still enforces "own course only" for Faculty. The literal
// "assignments/create" route MUST be registered before the wildcard
// "assignments/{assignment}" show route further down, or Laravel matches
// "create" as an {assignment} id instead (a real bug hit before in this
// codebase family — see the GenServis "literal before wildcard" convention).
Route::middleware(['auth', 'verified', 'role:faculty,admin'])->group(function () {
    Route::post('/enrollments', [EnrollmentController::class, 'store'])->name('enrollments.store');
    Route::delete('/enrollments/{enrollment}', [EnrollmentController::class, 'destroy'])->name('enrollments.destroy');
    Route::post('/enrollments/bulk-destroy', [EnrollmentController::class, 'bulkDestroy'])->name('enrollments.bulk-destroy');
    Route::get('/students/export', [StudentController::class, 'export'])->name('students.export');

    Route::post('/courses/{course}/materials', [MaterialController::class, 'store'])->name('materials.store');
    Route::put('/courses/{course}/materials/{material}', [MaterialController::class, 'update'])->name('materials.update');
    Route::delete('/courses/{course}/materials/{material}', [MaterialController::class, 'destroy'])->name('materials.destroy');

    Route::post('/courses/{course}/modules', [CourseModuleController::class, 'store'])->name('modules.store');
    Route::put('/courses/{course}/modules/{module}', [CourseModuleController::class, 'update'])->name('modules.update');
    Route::delete('/courses/{course}/modules/{module}', [CourseModuleController::class, 'destroy'])->name('modules.destroy');

    Route::post('/courses/{course}/announcements', [AnnouncementController::class, 'store'])->name('announcements.store');
    Route::delete('/courses/{course}/announcements/{announcement}', [AnnouncementController::class, 'destroy'])->name('announcements.destroy');

    Route::get('/courses/{course}/assignments/create', [AssignmentController::class, 'create'])->name('assignments.create');
    Route::post('/courses/{course}/assignments', [AssignmentController::class, 'store'])->name('assignments.store');
    Route::delete('/courses/{course}/assignments/{assignment}', [AssignmentController::class, 'destroy'])->name('assignments.destroy');
    Route::post('/courses/{course}/assignments/{assignment}/publish', [AssignmentController::class, 'publish'])->name('assignments.publish');
    Route::post('/courses/{course}/assignments/{assignment}/archive', [AssignmentController::class, 'archive'])->name('assignments.archive');
    Route::post('/courses/{course}/assignments/{assignment}/restore', [AssignmentController::class, 'restore'])->name('assignments.restore');
    Route::post('/courses/{course}/assignments/{assignment}/submissions/{submission}/grade', [SubmissionController::class, 'grade'])->name('submissions.grade');
    Route::post('/courses/{course}/assignments/{assignment}/submissions/{submission}/grade-rubric', [SubmissionController::class, 'gradeWithRubric'])->name('submissions.grade-rubric');
    Route::post('/courses/{course}/assignments/{assignment}/students/{student}/participation', [SubmissionController::class, 'recordParticipation'])->name('submissions.record-participation');

    // Performance Tasks and Problem Sets have their own wizard/store —
    // "create" is registered before "assignments/{assignment}" for the same
    // reason noted above.
    Route::get('/courses/{course}/performance-tasks/create', [AssignmentController::class, 'createPerformanceTask'])->name('assignments.create-performance-task');
    Route::post('/courses/{course}/performance-tasks', [AssignmentController::class, 'storePerformanceTask'])->name('assignments.store-performance-task');

    Route::get('/courses/{course}/problem-sets/create', [AssignmentController::class, 'createProblemSet'])->name('assignments.create-problem-set');
    Route::post('/courses/{course}/problem-sets', [AssignmentController::class, 'storeProblemSet'])->name('assignments.store-problem-set');

    Route::get('/courses/{course}/recitations/create', [AssignmentController::class, 'createRecitation'])->name('assignments.create-recitation');
    Route::post('/courses/{course}/recitations', [AssignmentController::class, 'storeRecitation'])->name('assignments.store-recitation');

    Route::get('/courses/{course}/case-studies/create', [AssignmentController::class, 'createCaseStudy'])->name('assignments.create-case-study');
    Route::post('/courses/{course}/case-studies', [AssignmentController::class, 'storeCaseStudy'])->name('assignments.store-case-study');

    Route::get('/courses/{course}/surveys/create', [AssignmentController::class, 'createSurvey'])->name('assignments.create-survey');
    Route::post('/courses/{course}/surveys', [AssignmentController::class, 'storeSurvey'])->name('assignments.store-survey');

    Route::get('/courses/{course}/question-bank', [QuestionBankController::class, 'index'])->name('question-bank.index');
    Route::get('/courses/{course}/question-bank/create', [QuestionBankController::class, 'create'])->name('question-bank.create');
    Route::post('/courses/{course}/question-bank', [QuestionBankController::class, 'store'])->name('question-bank.store');
    Route::get('/courses/{course}/question-bank/{question}/edit', [QuestionBankController::class, 'edit'])->name('question-bank.edit');
    Route::put('/courses/{course}/question-bank/{question}', [QuestionBankController::class, 'update'])->name('question-bank.update');
    Route::delete('/courses/{course}/question-bank/{question}', [QuestionBankController::class, 'destroy'])->name('question-bank.destroy');

    Route::get('/courses/{course}/quizzes/create', [QuizController::class, 'create'])->name('quizzes.create');
    Route::post('/courses/{course}/quizzes', [QuizController::class, 'store'])->name('quizzes.store');
    Route::get('/courses/{course}/quizzes/{quiz}', [QuizController::class, 'show'])->name('quizzes.show');
    Route::get('/courses/{course}/quizzes/{quiz}/preview', [QuizController::class, 'preview'])->name('quizzes.preview');
    Route::delete('/courses/{course}/quizzes/{quiz}', [QuizController::class, 'destroy'])->name('quizzes.destroy');
    Route::post('/courses/{course}/quizzes/{quiz}/publish', [QuizController::class, 'publish'])->name('quizzes.publish');
    Route::post('/courses/{course}/quizzes/{quiz}/archive', [QuizController::class, 'archive'])->name('quizzes.archive');
    Route::post('/courses/{course}/quizzes/{quiz}/restore', [QuizController::class, 'restore'])->name('quizzes.restore');
    Route::post('/courses/{course}/quizzes/{quiz}/attempts/{attempt}/grade', [QuizAttemptController::class, 'grade'])->name('quiz-attempts.grade');

    Route::post('/courses/{course}/regenerate-join-code', [CourseController::class, 'regenerateJoinCode'])->name('courses.regenerate-join-code');

    Route::post('/courses/{course}/syllabus', [CourseController::class, 'uploadSyllabus'])->name('courses.syllabus.store');
    Route::delete('/courses/{course}/syllabus', [CourseController::class, 'destroySyllabus'])->name('courses.syllabus.destroy');
});

// Student-only: taking a quiz, joining a course by code.
Route::middleware(['auth', 'verified', 'role:student'])->group(function () {
    Route::get('/courses/{course}/quizzes/{quiz}/take', [QuizAttemptController::class, 'take'])->name('quiz-attempts.take');
    Route::post('/courses/{course}/quizzes/{quiz}/attempts/{attempt}/submit', [QuizAttemptController::class, 'submit'])->name('quiz-attempts.submit');

    Route::get('/join', [CourseJoinController::class, 'create'])->name('courses.join');
    Route::post('/join', [CourseJoinController::class, 'store'])->name('courses.join.store');
});

// Shared routes: things more than one role can see (e.g. course detail/roster).
// Per-record authorization (ownership/enrollment checks) happens inside the
// controller — this middleware only narrows it to the three known roles.
Route::middleware(['auth', 'verified', 'role:faculty,student,admin'])->group(function () {
    Route::get('/gradebook', [GradebookController::class, 'index'])->name('gradebook.index');

    Route::get('/courses', [CourseController::class, 'index'])->name('courses.index');
    Route::get('/courses/{course}', [CourseController::class, 'show'])->name('courses.show');
    Route::get('/courses/{course}/edit', [CourseController::class, 'edit'])->name('courses.edit');
    Route::put('/courses/{course}', [CourseController::class, 'update'])->name('courses.update');
    Route::delete('/courses/{course}', [CourseController::class, 'destroy'])->name('courses.destroy');

    Route::get('/courses/{course}/materials/{material}/download', [MaterialController::class, 'download'])->name('materials.download');

    Route::get('/courses/{course}/syllabus', [CourseController::class, 'downloadSyllabus'])->name('courses.syllabus.download');

    Route::get('/courses/{course}/assignments/{assignment}', [AssignmentController::class, 'show'])->name('assignments.show');
    Route::get('/courses/{course}/assignments/{assignment}/submissions/{submission}/download', [SubmissionController::class, 'download'])->name('submissions.download');
    Route::get('/courses/{course}/assignments/{assignment}/attachments/{attachment}/download', [AssignmentController::class, 'downloadAttachment'])->name('assignments.attachments.download');

    Route::get('/courses/{course}/quizzes/{quiz}/attempts/{attempt}/result', [QuizAttemptController::class, 'result'])->name('quiz-attempts.result');

    Route::get('/courses/{course}/assignments/{assignment}/discussion', [DiscussionController::class, 'index'])->name('discussion.index');
    Route::get('/courses/{course}/assignments/{assignment}/discussion/posts/{post}/download', [DiscussionController::class, 'downloadFile'])->name('discussion.posts.download');

    Route::get('/courses/{course}/assignments/{assignment}/survey', [SurveyController::class, 'index'])->name('survey.index');
});

// Student-only: answering a survey.
Route::middleware(['auth', 'verified', 'role:student'])->group(function () {
    Route::post('/courses/{course}/assignments/{assignment}/survey/respond', [SurveyController::class, 'respond'])->name('survey.respond');
});

// Faculty or Student: posting/replying/liking in a discussion. Controller-level
// checks still enforce enrollment/ownership per post.
Route::middleware(['auth', 'verified', 'role:faculty,student'])->group(function () {
    Route::post('/courses/{course}/assignments/{assignment}/discussion/posts', [DiscussionController::class, 'store'])->name('discussion.posts.store');
    Route::put('/courses/{course}/assignments/{assignment}/discussion/posts/{post}', [DiscussionController::class, 'update'])->name('discussion.posts.update');
    Route::delete('/courses/{course}/assignments/{assignment}/discussion/posts/{post}', [DiscussionController::class, 'destroy'])->name('discussion.posts.destroy');
    Route::post('/courses/{course}/assignments/{assignment}/discussion/posts/{post}/like', [DiscussionController::class, 'toggleLike'])->name('discussion.posts.like');
});

// Faculty or Admin: pinning a post to the top of the discussion.
Route::middleware(['auth', 'verified', 'role:faculty,admin'])->group(function () {
    Route::post('/courses/{course}/assignments/{assignment}/discussion/posts/{post}/pin', [DiscussionController::class, 'togglePin'])->name('discussion.posts.pin');
});

// Student-only: submitting/resubmitting assignment work.
Route::middleware(['auth', 'verified', 'role:student'])->group(function () {
    Route::post('/courses/{course}/assignments/{assignment}/submit', [SubmissionController::class, 'store'])->name('submissions.store');
});

require __DIR__.'/auth.php';

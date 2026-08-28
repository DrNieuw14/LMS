<?php

use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\AssignmentController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\CourseJoinController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EnrollmentController;
use App\Http\Controllers\MaterialController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\QuizAttemptController;
use App\Http\Controllers\QuizController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SubmissionController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check() ? redirect()->route('dashboard') : redirect()->route('login');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
});

// Faculty-only routes: course/material/announcement/assignment/quiz authoring, grading queues.
Route::middleware(['auth', 'verified', 'role:faculty'])->group(function () {
    Route::get('/courses/create', [CourseController::class, 'create'])->name('courses.create');
    Route::post('/courses', [CourseController::class, 'store'])->name('courses.store');
});

// Student-only routes: my-courses, submissions, quiz-taking, own grades.
Route::middleware(['auth', 'verified', 'role:student'])->group(function () {
    //
});

// Admin-only routes: course catalog oversight, enrollment mgmt, reports.
Route::middleware(['auth', 'verified', 'role:admin'])->group(function () {
    Route::get('/enrollments', [EnrollmentController::class, 'index'])->name('enrollments.index');
    Route::post('/enrollments', [EnrollmentController::class, 'store'])->name('enrollments.store');
    Route::delete('/enrollments/{enrollment}', [EnrollmentController::class, 'destroy'])->name('enrollments.destroy');

    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
});

// Faculty or Admin: authoring actions on a course's content. Controller-level
// isManageableBy() still enforces "own course only" for Faculty. The literal
// "assignments/create" route MUST be registered before the wildcard
// "assignments/{assignment}" show route further down, or Laravel matches
// "create" as an {assignment} id instead (a real bug hit before in this
// codebase family — see the GenServis "literal before wildcard" convention).
Route::middleware(['auth', 'verified', 'role:faculty,admin'])->group(function () {
    Route::post('/courses/{course}/materials', [MaterialController::class, 'store'])->name('materials.store');
    Route::delete('/courses/{course}/materials/{material}', [MaterialController::class, 'destroy'])->name('materials.destroy');

    Route::post('/courses/{course}/announcements', [AnnouncementController::class, 'store'])->name('announcements.store');
    Route::delete('/courses/{course}/announcements/{announcement}', [AnnouncementController::class, 'destroy'])->name('announcements.destroy');

    Route::get('/courses/{course}/assignments/create', [AssignmentController::class, 'create'])->name('assignments.create');
    Route::post('/courses/{course}/assignments', [AssignmentController::class, 'store'])->name('assignments.store');
    Route::delete('/courses/{course}/assignments/{assignment}', [AssignmentController::class, 'destroy'])->name('assignments.destroy');
    Route::post('/courses/{course}/assignments/{assignment}/submissions/{submission}/grade', [SubmissionController::class, 'grade'])->name('submissions.grade');

    Route::get('/courses/{course}/quizzes/create', [QuizController::class, 'create'])->name('quizzes.create');
    Route::post('/courses/{course}/quizzes', [QuizController::class, 'store'])->name('quizzes.store');
    Route::get('/courses/{course}/quizzes/{quiz}', [QuizController::class, 'show'])->name('quizzes.show');
    Route::delete('/courses/{course}/quizzes/{quiz}', [QuizController::class, 'destroy'])->name('quizzes.destroy');
    Route::post('/courses/{course}/quizzes/{quiz}/attempts/{attempt}/grade', [QuizAttemptController::class, 'grade'])->name('quiz-attempts.grade');

    Route::post('/courses/{course}/regenerate-join-code', [CourseController::class, 'regenerateJoinCode'])->name('courses.regenerate-join-code');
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
    Route::get('/courses', [CourseController::class, 'index'])->name('courses.index');
    Route::get('/courses/{course}', [CourseController::class, 'show'])->name('courses.show');
    Route::get('/courses/{course}/edit', [CourseController::class, 'edit'])->name('courses.edit');
    Route::put('/courses/{course}', [CourseController::class, 'update'])->name('courses.update');
    Route::delete('/courses/{course}', [CourseController::class, 'destroy'])->name('courses.destroy');

    Route::get('/courses/{course}/materials/{material}/download', [MaterialController::class, 'download'])->name('materials.download');

    Route::get('/courses/{course}/assignments/{assignment}', [AssignmentController::class, 'show'])->name('assignments.show');
    Route::get('/courses/{course}/assignments/{assignment}/submissions/{submission}/download', [SubmissionController::class, 'download'])->name('submissions.download');

    Route::get('/courses/{course}/quizzes/{quiz}/attempts/{attempt}/result', [QuizAttemptController::class, 'result'])->name('quiz-attempts.result');
});

// Student-only: submitting/resubmitting assignment work.
Route::middleware(['auth', 'verified', 'role:student'])->group(function () {
    Route::post('/courses/{course}/assignments/{assignment}/submit', [SubmissionController::class, 'store'])->name('submissions.store');
});

require __DIR__.'/auth.php';

<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\Course;
use App\Services\CourseNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AnnouncementController extends Controller
{
    public function __construct(private CourseNotificationService $notifier)
    {
    }

    public function index(Request $request): View
    {
        $user = Auth::user();
        abort_unless($user->isFaculty(), 403);

        $courses = $user->coursesTaught()->orderBy('code')->get();
        $courseIds = $courses->pluck('id');

        $query = Announcement::whereIn('course_id', $courseIds)->with(['course', 'poster']);

        if ($search = $request->query('search')) {
            $query->where(fn ($q) => $q->where('title', 'like', "%{$search}%")->orWhere('body', 'like', "%{$search}%"));
        }

        if ($courseId = $request->query('course_id')) {
            $query->where('course_id', $courseId);
        }

        $announcements = $query->orderByDesc('is_pinned')->latest()->get();

        return view('announcements.index', [
            'announcements' => $announcements,
            'courses' => $courses,
        ]);
    }

    public function store(Request $request, Course $course): RedirectResponse
    {
        abort_unless($course->isManageableBy(Auth::user()), 403);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string'],
            'is_pinned' => ['nullable', 'boolean'],
        ]);

        $announcement = $course->announcements()->create([
            'title' => $data['title'],
            'body' => $data['body'],
            'is_pinned' => $request->boolean('is_pinned'),
            'posted_by' => Auth::id(),
        ]);

        $this->notifier->notifyEnrolledStudents(
            $course,
            'announcement_posted',
            'New announcement',
            "{$course->code}: \"{$announcement->title}\"",
            route('courses.show', $course).'#home'
        );

        return back()->with('status', 'Announcement posted.');
    }

    public function destroy(Course $course, Announcement $announcement): RedirectResponse
    {
        abort_unless($course->isManageableBy(Auth::user()), 403);
        abort_unless($announcement->course_id === $course->id, 404);

        $announcement->delete();

        return back()->with('status', 'Announcement removed.');
    }
}

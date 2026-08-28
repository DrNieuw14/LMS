<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\Course;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AnnouncementController extends Controller
{
    public function store(Request $request, Course $course): RedirectResponse
    {
        abort_unless($course->isManageableBy(Auth::user()), 403);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string'],
            'is_pinned' => ['nullable', 'boolean'],
        ]);

        $course->announcements()->create([
            'title' => $data['title'],
            'body' => $data['body'],
            'is_pinned' => $request->boolean('is_pinned'),
            'posted_by' => Auth::id(),
        ]);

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

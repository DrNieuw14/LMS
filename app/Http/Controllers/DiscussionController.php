<?php

namespace App\Http\Controllers;

use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Course;
use App\Models\DiscussionPost;
use App\Models\Notification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DiscussionController extends Controller
{
    public function index(Course $course, Assignment $assignment): View|RedirectResponse
    {
        $user = Auth::user();
        abort_unless($course->isViewableBy($user), 403);
        abort_unless($assignment->course_id === $course->id, 404);
        abort_unless($assignment->type === 'discussion', 404);

        $manageable = $course->isManageableBy($user);

        if (! $manageable && ! $assignment->isPosted()) {
            $message = $assignment->available_from
                ? 'This discussion isn\'t open yet — check back on '.$assignment->available_from->format('M d, Y g:i A').'.'
                : 'This discussion isn\'t open yet.';

            return redirect()->route('courses.show', $course)->with('status', $message);
        }

        $assignment->load(['course.faculty', 'creator']);

        $mySubmission = $user->isStudent()
            ? AssignmentSubmission::where('assignment_id', $assignment->id)->where('student_id', $user->id)->first()
            : null;

        $participants = DiscussionPost::where('assignment_id', $assignment->id)->pluck('user_id')->unique()->count();

        $locked = ! $manageable && $assignment->require_initial_post && ! $mySubmission;

        $sort = request('sort', 'oldest');

        if ($locked) {
            $topLevel = collect();
            $allPostsFlat = collect();
            $files = collect();
            $myReplyCount = 0;
        } else {
            $posts = DiscussionPost::where('assignment_id', $assignment->id)
                ->with(['author', 'replies.author', 'replies.likedBy', 'likedBy'])
                ->get();

            $topLevel = $posts->whereNull('parent_id');
            $topLevel = $sort === 'newest' ? $topLevel->sortByDesc('created_at') : $topLevel->sortBy('created_at');
            $topLevel = $topLevel->sortByDesc('is_pinned')->values();

            $allPostsFlat = $posts->sortBy($sort === 'newest' ? fn ($p) => $p->created_at->timestamp * -1 : 'created_at')->values();

            $files = $posts->whereNotNull('file_path')->sortByDesc('created_at')->values();

            $myReplyCount = $posts->where('user_id', $user->id)->whereNotNull('parent_id')->count();
        }

        $submissions = collect();
        $roster = collect();

        if ($manageable) {
            $submissions = AssignmentSubmission::where('assignment_id', $assignment->id)->with('student')->get();
            $course->loadMissing('students');

            $roster = $course->students->map(function ($student) use ($submissions) {
                $submission = $submissions->firstWhere('student_id', $student->id);
                $rank = ! $submission ? 0 : ($submission->isGraded() ? 2 : 1);

                return (object) ['student' => $student, 'submission' => $submission, 'rank' => $rank];
            })->sortBy(['rank', ['student.name', 'asc']])->values();
        }

        return view('discussions.show', [
            'course' => $course,
            'assignment' => $assignment,
            'manageable' => $manageable,
            'topLevelPosts' => $topLevel,
            'allPostsFlat' => $allPostsFlat,
            'files' => $files,
            'participants' => $participants,
            'sort' => $sort,
            'mySubmission' => $mySubmission,
            'submissions' => $submissions,
            'roster' => $roster,
            'myReplyCount' => $myReplyCount,
            'locked' => $locked,
        ]);
    }

    public function store(Request $request, Course $course, Assignment $assignment): RedirectResponse
    {
        $user = Auth::user();
        abort_unless($course->isViewableBy($user), 403);
        abort_unless($assignment->course_id === $course->id, 404);
        abort_unless($assignment->type === 'discussion', 404);
        abort_unless($assignment->isPosted() || $course->isManageableBy($user), 403);

        $data = $request->validate([
            'body' => ['nullable', 'string', 'max:5000'],
            'file' => [$assignment->allow_attachments ? 'nullable' : 'prohibited', 'file', 'max:20480'],
            'parent_id' => ['nullable', 'integer', 'exists:discussion_posts,id'],
        ]);

        if (empty($data['body']) && ! $request->hasFile('file')) {
            return back()->withErrors(['body' => 'Write something or attach a file before posting.'])->withInput();
        }

        $parent = null;

        if (! empty($data['parent_id'])) {
            $parent = DiscussionPost::where('assignment_id', $assignment->id)->findOrFail($data['parent_id']);
            $data['parent_id'] = $parent->parent_id ?? $parent->id;
        }

        $filePath = $request->hasFile('file')
            ? $request->file('file')->store("discussion-files/{$assignment->id}", 'local')
            : null;

        DiscussionPost::create([
            'assignment_id' => $assignment->id,
            'user_id' => $user->id,
            'parent_id' => $data['parent_id'] ?? null,
            'body' => $data['body'] ?? '',
            'file_path' => $filePath,
        ]);

        if ($user->isStudent()) {
            AssignmentSubmission::firstOrCreate(
                ['assignment_id' => $assignment->id, 'student_id' => $user->id],
                ['submitted_at' => now(), 'is_late' => $assignment->isPastDue()]
            );
        }

        $url = route('discussion.index', [$course, $assignment]);

        if ($parent) {
            if ($parent->user_id !== $user->id) {
                Notification::create([
                    'user_id' => $parent->user_id,
                    'type' => 'discussion_reply',
                    'title' => 'New reply to your post',
                    'message' => "{$user->name} replied to your post in \"{$assignment->title}\" ({$course->code}).",
                    'url' => $url,
                ]);
            }
        } elseif ($user->isStudent() && $course->faculty_id) {
            Notification::create([
                'user_id' => $course->faculty_id,
                'type' => 'discussion_post',
                'title' => 'New discussion post',
                'message' => "{$user->name} posted in \"{$assignment->title}\" ({$course->code}).",
                'url' => $url,
            ]);
        }

        return back()->with('status', 'Posted.');
    }

    public function update(Request $request, Course $course, Assignment $assignment, DiscussionPost $post): RedirectResponse
    {
        $user = Auth::user();
        abort_unless($assignment->course_id === $course->id, 404);
        abort_unless($post->assignment_id === $assignment->id, 404);
        abort_unless($post->user_id === $user->id, 403);

        $data = $request->validate([
            'body' => ['required', 'string', 'max:5000'],
        ]);

        $post->update(['body' => $data['body']]);

        return back()->with('status', 'Post updated.');
    }

    public function destroy(Course $course, Assignment $assignment, DiscussionPost $post): RedirectResponse
    {
        $user = Auth::user();
        abort_unless($assignment->course_id === $course->id, 404);
        abort_unless($post->assignment_id === $assignment->id, 404);
        abort_unless($post->user_id === $user->id || $course->isManageableBy($user), 403);

        if ($post->file_path) {
            Storage::disk('local')->delete($post->file_path);
        }

        $post->delete();

        return back()->with('status', 'Post deleted.');
    }

    public function toggleLike(Course $course, Assignment $assignment, DiscussionPost $post): RedirectResponse
    {
        $user = Auth::user();
        abort_unless($course->isViewableBy($user), 403);
        abort_unless($assignment->course_id === $course->id, 404);
        abort_unless($post->assignment_id === $assignment->id, 404);

        if ($post->likedBy()->where('user_id', $user->id)->exists()) {
            $post->likedBy()->detach($user->id);
        } else {
            $post->likedBy()->attach($user->id);
        }

        return back();
    }

    public function togglePin(Course $course, Assignment $assignment, DiscussionPost $post): RedirectResponse
    {
        abort_unless($course->isManageableBy(Auth::user()), 403);
        abort_unless($assignment->course_id === $course->id, 404);
        abort_unless($post->assignment_id === $assignment->id, 404);

        $post->update(['is_pinned' => ! $post->is_pinned]);

        return back()->with('status', $post->is_pinned ? 'Post pinned.' : 'Post unpinned.');
    }

    public function downloadFile(Course $course, Assignment $assignment, DiscussionPost $post): StreamedResponse
    {
        abort_unless($course->isViewableBy(Auth::user()), 403);
        abort_unless($assignment->course_id === $course->id, 404);
        abort_unless($post->assignment_id === $assignment->id, 404);
        abort_unless($post->file_path, 404);

        return Storage::disk('local')->download($post->file_path);
    }
}

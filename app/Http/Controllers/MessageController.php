<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\Course;
use App\Models\Message;
use App\Models\Notification;
use App\Models\User;
use App\Services\MessagingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class MessageController extends Controller
{
    public function __construct(private MessagingService $messaging)
    {
    }

    public function index(Request $request): View
    {
        $user = Auth::user();
        $folder = $request->query('folder', 'inbox');
        $courseId = $request->query('course_id');
        $search = $request->query('search');

        $query = $user->conversations()->with(['messages' => function ($q) {
            $q->latest()->limit(1)->with('sender');
        }, 'participants', 'course']);

        match ($folder) {
            'starred' => $query->wherePivot('is_starred', true),
            'sent' => $query->where('conversations.started_by', $user->id),
            'archived' => $query->wherePivot('is_archived', true),
            default => $query->wherePivot('is_archived', false),
        };

        if ($courseId) {
            $query->where('conversations.course_id', $courseId);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('conversations.subject', 'like', "%{$search}%")
                    ->orWhereHas('messages', fn ($m) => $m->where('body', 'like', "%{$search}%"));
            });
        }

        $conversations = $query->orderByDesc('conversations.updated_at')->get();

        $courses = $this->messaging->coursesFor($user);

        $counts = [
            'inbox' => $user->conversations()->wherePivot('is_archived', false)->count(),
            'starred' => $user->conversations()->wherePivot('is_starred', true)->count(),
            'sent' => $user->conversations()->where('conversations.started_by', $user->id)->count(),
            'archived' => $user->conversations()->wherePivot('is_archived', true)->count(),
        ];

        $unreadCount = $user->conversations()
            ->wherePivot('is_archived', false)
            ->get()
            ->filter(fn (Conversation $c) => $c->isUnreadFor($user))
            ->count();

        return view('messages.index', [
            'conversations' => $conversations,
            'courses' => $courses,
            'counts' => $counts,
            'unreadCount' => $unreadCount,
            'folder' => $folder,
            'courseId' => $courseId,
            'search' => $search,
        ]);
    }

    public function create(Request $request): View
    {
        $user = Auth::user();
        $courses = $this->messaging->coursesFor($user);

        $contactsByCourse = $courses->mapWithKeys(function (Course $course) use ($user) {
            return [$course->id => $this->messaging->contactsForCourse($user, $course)->map(fn (User $u) => [
                'id' => $u->id,
                'name' => $u->name,
            ])->values()];
        });

        return view('messages.create', [
            'courses' => $courses,
            'contactsByCourse' => $contactsByCourse,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = Auth::user();

        $data = $request->validate([
            'course_id' => ['required', 'integer', 'exists:courses,id'],
            'recipient_id' => ['required', 'string'],
            'subject' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string'],
        ]);

        $course = Course::findOrFail($data['course_id']);
        $contacts = $this->messaging->contactsForCourse($user, $course);

        if ($data['recipient_id'] === 'all') {
            // Only faculty get this option in the UI — a student's contact
            // list for a course is just the one instructor, so "all" would
            // be meaningless (and unauthorized) for them.
            abort_unless($user->isFaculty() && $contacts->isNotEmpty(), 403);

            foreach ($contacts as $recipient) {
                $conversation = $this->createConversation($user, $recipient, $course, $data['subject'], $data['body']);
                $this->notifyNewMessage($conversation, $recipient, $user);
            }

            return redirect()->route('messages.index', ['folder' => 'sent'])
                ->with('status', "Message sent to {$contacts->count()} students.");
        }

        $recipient = User::findOrFail((int) $data['recipient_id']);

        abort_unless($this->messaging->canMessage($user, $recipient), 403);
        abort_unless($contacts->contains('id', $recipient->id), 403);

        $conversation = $this->createConversation($user, $recipient, $course, $data['subject'], $data['body']);
        $this->notifyNewMessage($conversation, $recipient, $user);

        return redirect()->route('messages.show', $conversation)->with('status', 'Message sent.');
    }

    private function createConversation(User $sender, User $recipient, Course $course, string $subject, string $body): Conversation
    {
        return DB::transaction(function () use ($sender, $recipient, $course, $subject, $body) {
            $conversation = Conversation::create([
                'subject' => $subject,
                'course_id' => $course->id,
                'started_by' => $sender->id,
            ]);

            $conversation->participants()->attach([
                $sender->id => ['last_read_at' => now()],
                $recipient->id => ['last_read_at' => null],
            ]);

            Message::create([
                'conversation_id' => $conversation->id,
                'sender_id' => $sender->id,
                'body' => $body,
            ]);

            return $conversation;
        });
    }

    public function show(Conversation $conversation): View
    {
        $user = Auth::user();
        abort_unless($conversation->participants()->where('users.id', $user->id)->exists(), 403);

        $conversation->load(['messages.sender', 'participants', 'course']);

        $conversation->participants()->updateExistingPivot($user->id, ['last_read_at' => now()]);

        return view('messages.show', [
            'conversation' => $conversation,
            'other' => $conversation->otherParticipant($user),
        ]);
    }

    public function reply(Request $request, Conversation $conversation): RedirectResponse
    {
        $user = Auth::user();
        abort_unless($conversation->participants()->where('users.id', $user->id)->exists(), 403);

        $data = $request->validate([
            'body' => ['required', 'string'],
        ]);

        Message::create([
            'conversation_id' => $conversation->id,
            'sender_id' => $user->id,
            'body' => $data['body'],
        ]);

        $conversation->touch();
        $conversation->participants()->updateExistingPivot($user->id, ['last_read_at' => now()]);

        $conversation->load('participants');
        if ($other = $conversation->otherParticipant($user)) {
            $this->notifyNewMessage($conversation, $other, $user);
        }

        return redirect()->route('messages.show', $conversation)->with('status', 'Reply sent.');
    }

    public function toggleStar(Conversation $conversation): RedirectResponse
    {
        $user = Auth::user();
        abort_unless($conversation->participants()->where('users.id', $user->id)->exists(), 403);

        $pivot = $conversation->participants()->where('users.id', $user->id)->first()->pivot;
        $conversation->participants()->updateExistingPivot($user->id, ['is_starred' => ! $pivot->is_starred]);

        return back();
    }

    public function toggleArchive(Conversation $conversation): RedirectResponse
    {
        $user = Auth::user();
        abort_unless($conversation->participants()->where('users.id', $user->id)->exists(), 403);

        $pivot = $conversation->participants()->where('users.id', $user->id)->first()->pivot;
        $conversation->participants()->updateExistingPivot($user->id, ['is_archived' => ! $pivot->is_archived]);

        return back();
    }

    private function notifyNewMessage(Conversation $conversation, User $recipient, User $sender): void
    {
        Notification::create([
            'user_id' => $recipient->id,
            'type' => 'new_message',
            'title' => 'New message from '.$sender->name,
            'message' => Str::limit($conversation->subject, 80),
            'url' => route('messages.show', $conversation),
        ]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\CalendarEvent;
use App\Models\Course;
use App\Services\CalendarService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class CalendarController extends Controller
{
    public function __construct(private CalendarService $calendar)
    {
    }

    public function index(Request $request): View
    {
        $user = Auth::user();

        $view = in_array($request->query('view'), ['month', 'week', 'day', 'agenda'], true)
            ? $request->query('view')
            : 'month';

        $anchor = $request->query('date')
            ? Carbon::parse($request->query('date'))
            : now();

        $courseId = $request->query('course_id') ?: null;

        $types = $request->query('types', CalendarService::TYPES);
        $types = array_values(array_intersect((array) $types, CalendarService::TYPES));

        $courses = $this->calendar->coursesFor($user);

        // Sidebar mini calendar always shows the anchor month, independent
        // of which main view is active.
        $miniGrid = $this->buildMonthGrid($user, $anchor, $courseId, CalendarService::TYPES);

        $mainData = match ($view) {
            'week' => $this->buildWeek($user, $anchor, $courseId, $types),
            'day' => $this->buildDay($user, $anchor, $courseId, $types),
            'agenda' => $this->buildAgenda($user, $anchor, $courseId, $types),
            default => $this->buildMonthGrid($user, $anchor, $courseId, $types),
        };

        return view('calendar.index', [
            'view' => $view,
            'anchor' => $anchor,
            'courseId' => $courseId,
            'types' => $types,
            'courses' => $courses,
            'miniGrid' => $miniGrid,
            'mainData' => $mainData,
            'todaysSchedule' => $this->calendar->todaysSchedule($user),
            'upcomingDeadlines' => $this->calendar->upcomingDeadlines($user),
            'overview' => $this->calendar->overview($user),
        ]);
    }

    public function create(Request $request): View
    {
        $user = Auth::user();
        abort_unless($user->isFaculty(), 403);

        $courses = $this->calendar->coursesFor($user);
        $startsAt = $request->query('date') ? Carbon::parse($request->query('date'))->setTime(9, 0) : null;

        return view('calendar.create', [
            'courses' => $courses,
            'event' => null,
            'startsAt' => $startsAt,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = Auth::user();
        abort_unless($user->isFaculty(), 403);

        $data = $this->validated($request, $user);

        CalendarEvent::create($data + ['created_by' => $user->id]);

        return redirect()->route('calendar.index', ['date' => Carbon::parse($data['starts_at'])->toDateString()])
            ->with('status', 'Event created.');
    }

    public function edit(CalendarEvent $event): View
    {
        $user = Auth::user();
        abort_unless($event->isManageableBy($user), 403);

        return view('calendar.create', [
            'courses' => $this->calendar->coursesFor($user),
            'event' => $event,
            'startsAt' => null,
        ]);
    }

    public function update(Request $request, CalendarEvent $event): RedirectResponse
    {
        $user = Auth::user();
        abort_unless($event->isManageableBy($user), 403);

        $data = $this->validated($request, $user);

        $event->update($data);

        return redirect()->route('calendar.index', ['date' => Carbon::parse($data['starts_at'])->toDateString()])
            ->with('status', 'Event updated.');
    }

    public function destroy(CalendarEvent $event): RedirectResponse
    {
        abort_unless($event->isManageableBy(Auth::user()), 403);

        $event->delete();

        return back()->with('status', 'Event deleted.');
    }

    private function validated(Request $request, $user): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'type' => ['required', 'in:'.implode(',', CalendarEvent::TYPES)],
            'course_id' => ['nullable', 'integer', 'exists:courses,id'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'location' => ['nullable', 'string', 'max:255'],
        ]);

        if ($data['course_id'] ?? null) {
            $course = Course::findOrFail($data['course_id']);
            abort_unless($course->isManageableBy($user), 403);
        }

        return $data;
    }

    private function buildMonthGrid($user, Carbon $anchor, ?int $courseId, array $types): array
    {
        $monthStart = $anchor->copy()->startOfMonth();
        $gridStart = $monthStart->copy()->startOfWeek(Carbon::SUNDAY);
        $gridEnd = $monthStart->copy()->endOfMonth()->endOfWeek(Carbon::SATURDAY);

        $items = $this->calendar->eventsFor($user, $gridStart->copy()->startOfDay(), $gridEnd->copy()->endOfDay(), $courseId, $types);

        $weeks = [];
        $cursor = $gridStart->copy();

        while ($cursor->lte($gridEnd)) {
            $week = [];

            for ($i = 0; $i < 7; $i++) {
                $day = $cursor->copy();

                $week[] = [
                    'date' => $day,
                    'inCurrentMonth' => $day->month === $monthStart->month,
                    'isToday' => $day->isToday(),
                    'events' => $items->filter(fn ($e) => $e['starts_at']->isSameDay($day))->values(),
                ];

                $cursor->addDay();
            }

            $weeks[] = $week;
        }

        return ['label' => $monthStart->format('F Y'), 'weeks' => $weeks];
    }

    private function buildWeek($user, Carbon $anchor, ?int $courseId, array $types): array
    {
        $weekStart = $anchor->copy()->startOfWeek(Carbon::SUNDAY);
        $weekEnd = $weekStart->copy()->addDays(6);

        $items = $this->calendar->eventsFor($user, $weekStart->copy()->startOfDay(), $weekEnd->copy()->endOfDay(), $courseId, $types);

        $days = [];
        $cursor = $weekStart->copy();

        for ($i = 0; $i < 7; $i++) {
            $day = $cursor->copy();

            $days[] = [
                'date' => $day,
                'isToday' => $day->isToday(),
                'events' => $items->filter(fn ($e) => $e['starts_at']->isSameDay($day))->sortBy('starts_at')->values(),
            ];

            $cursor->addDay();
        }

        return [
            'label' => $weekStart->format('M j').' – '.$weekEnd->format('M j, Y'),
            'days' => $days,
        ];
    }

    private function buildDay($user, Carbon $anchor, ?int $courseId, array $types): array
    {
        $items = $this->calendar->eventsFor($user, $anchor->copy()->startOfDay(), $anchor->copy()->endOfDay(), $courseId, $types)
            ->sortBy('starts_at')
            ->values();

        return ['label' => $anchor->format('l, F j, Y'), 'events' => $items];
    }

    private function buildAgenda($user, Carbon $anchor, ?int $courseId, array $types): array
    {
        $from = $anchor->copy()->startOfDay();
        $to = $from->copy()->addDays(30)->endOfDay();

        $items = $this->calendar->eventsFor($user, $from, $to, $courseId, $types);

        $grouped = $items->groupBy(fn ($e) => $e['starts_at']->toDateString())
            ->map(fn ($dayItems, $date) => [
                'date' => Carbon::parse($date),
                'events' => $dayItems->sortBy('starts_at')->values(),
            ])
            ->values();

        return ['label' => $from->format('M j').' – '.$to->format('M j, Y'), 'days' => $grouped];
    }
}

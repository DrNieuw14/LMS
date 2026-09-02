<?php

namespace App\Services;

use App\Models\Assignment;
use App\Models\CalendarEvent;
use App\Models\Course;
use App\Models\Quiz;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Builds the unified calendar feed out of three separate sources: due dates
 * already on Assignment/Quiz (read-only here — edited on their own pages),
 * and CalendarEvent rows for anything that has no other home (exams,
 * meetings/events, personal reminders). "Classes" (recurring weekly
 * sessions) is intentionally not a source yet — there's no course meeting
 * schedule in the data model, so that type is left out of TYPES until one
 * exists.
 */
class CalendarService
{
    public const TYPES = ['activity', 'quiz', 'exam', 'event', 'personal'];

    public const COLORS = [
        'activity' => 'green',
        'quiz' => 'purple',
        'exam' => 'red',
        'event' => 'orange',
        'personal' => 'gray',
    ];

    public const LABELS = [
        'activity' => 'Activities',
        'quiz' => 'Quizzes',
        'exam' => 'Exams',
        'event' => 'Events',
        'personal' => 'Personal',
    ];

    public function coursesFor(User $user): Collection
    {
        if ($user->isFaculty()) {
            return $user->coursesTaught()->orderBy('code')->get();
        }

        if ($user->isStudent()) {
            return $user->coursesEnrolled()->orderBy('code')->get();
        }

        return collect();
    }

    /**
     * @param  array<int, string>  $types
     */
    public function eventsFor(User $user, Carbon $from, Carbon $to, ?int $courseId, array $types): Collection
    {
        $courseIds = $this->coursesFor($user)->pluck('id');

        if ($courseId) {
            $courseIds = $courseIds->filter(fn ($id) => (int) $id === (int) $courseId)->values();
        }

        $items = collect();

        if (in_array('activity', $types, true)) {
            $assignments = Assignment::whereIn('course_id', $courseIds)
                ->where('status', 'active')
                ->whereBetween('due_at', [$from, $to])
                ->with('course')
                ->get();

            foreach ($assignments as $assignment) {
                $items->push($this->item(
                    'activity',
                    $assignment->title,
                    $assignment->course,
                    $assignment->due_at,
                    null,
                    null,
                    route('assignments.show', [$assignment->course, $assignment]),
                    'activity-'.$assignment->id
                ));
            }
        }

        if (in_array('quiz', $types, true)) {
            $quizzes = Quiz::whereIn('course_id', $courseIds)
                ->where('status', 'active')
                ->whereNotNull('available_from')
                ->whereBetween('available_from', [$from, $to])
                ->with('course')
                ->get();

            foreach ($quizzes as $quiz) {
                $url = $user->isStudent()
                    ? route('quiz-attempts.take', [$quiz->course, $quiz])
                    : route('quizzes.show', [$quiz->course, $quiz]);

                $items->push($this->item(
                    'quiz',
                    $quiz->title,
                    $quiz->course,
                    $quiz->available_from,
                    $quiz->available_until,
                    null,
                    $url,
                    'quiz-'.$quiz->id
                ));
            }
        }

        $eventTypes = array_values(array_intersect($types, ['exam', 'event', 'personal']));

        if (! empty($eventTypes)) {
            $events = CalendarEvent::whereIn('type', $eventTypes)
                ->whereBetween('starts_at', [$from, $to])
                ->with('course')
                ->get();

            foreach ($events as $event) {
                if (! $event->isVisibleTo($user)) {
                    continue;
                }

                if ($courseId && (int) $event->course_id !== (int) $courseId) {
                    continue;
                }

                $items->push($this->item(
                    $event->type,
                    $event->title,
                    $event->course,
                    $event->starts_at,
                    $event->ends_at,
                    $event->location,
                    route('calendar.index', ['view' => 'day', 'date' => $event->starts_at->toDateString()]),
                    $event->type.'-'.$event->id,
                    $event
                ));
            }
        }

        return $items->sortBy('starts_at')->values();
    }

    public function upcomingDeadlines(User $user, int $limit = 5): Collection
    {
        return $this->eventsFor($user, now(), now()->addYear(), null, ['activity', 'quiz', 'exam'])
            ->take($limit);
    }

    public function todaysSchedule(User $user): Collection
    {
        return $this->eventsFor($user, now()->startOfDay(), now()->endOfDay(), null, self::TYPES);
    }

    /**
     * @return array<string, array{label: string, count: int, next: ?Carbon}>
     */
    public function overview(User $user): array
    {
        $weekStart = now()->startOfWeek(Carbon::MONDAY);
        $weekEnd = now()->endOfWeek(Carbon::SUNDAY);
        $horizon = now()->addYear();

        $stats = [];

        foreach (['activity', 'quiz', 'exam', 'event'] as $type) {
            $weekCount = $this->eventsFor($user, $weekStart, $weekEnd, null, [$type])->count();
            $next = $this->eventsFor($user, now(), $horizon, null, [$type])->first();

            $stats[$type] = [
                'label' => self::LABELS[$type],
                'count' => $weekCount,
                'next' => $next ? $next['starts_at'] : null,
            ];
        }

        return $stats;
    }

    private function item(
        string $type,
        string $title,
        ?Course $course,
        Carbon $startsAt,
        ?Carbon $endsAt,
        ?string $location,
        string $url,
        string $key,
        ?CalendarEvent $model = null
    ): array {
        return [
            'key' => $key,
            'type' => $type,
            'color' => self::COLORS[$type],
            'title' => $title,
            'course' => $course,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'location' => $location,
            'url' => $url,
            'model' => $model,
        ];
    }
}

<x-app-layout>

    @php
        $typeStyles = [
            'activity' => ['dot' => 'bg-green-500', 'chip' => 'bg-green-50 text-green-700 border-green-200', 'accent' => 'text-green-600', 'filter' => 'bg-green-50 text-green-700 border-green-300 has-[:checked]:bg-green-100'],
            'quiz' => ['dot' => 'bg-purple-500', 'chip' => 'bg-purple-50 text-purple-700 border-purple-200', 'accent' => 'text-purple-600', 'filter' => 'bg-purple-50 text-purple-700 border-purple-300 has-[:checked]:bg-purple-100'],
            'exam' => ['dot' => 'bg-red-500', 'chip' => 'bg-red-50 text-red-700 border-red-200', 'accent' => 'text-red-600', 'filter' => 'bg-red-50 text-red-700 border-red-300 has-[:checked]:bg-red-100'],
            'event' => ['dot' => 'bg-orange-500', 'chip' => 'bg-orange-50 text-orange-700 border-orange-200', 'accent' => 'text-orange-600', 'filter' => 'bg-orange-50 text-orange-700 border-orange-300 has-[:checked]:bg-orange-100'],
            'personal' => ['dot' => 'bg-gray-500', 'chip' => 'bg-gray-50 text-gray-700 border-gray-200', 'accent' => 'text-gray-600', 'filter' => 'bg-gray-50 text-gray-700 border-gray-300 has-[:checked]:bg-gray-100'],
        ];

        $baseParams = array_filter(['course_id' => $courseId, 'types' => $types]);

        $prevDate = match ($view) {
            'week' => $anchor->copy()->subWeek(),
            'day' => $anchor->copy()->subDay(),
            'agenda' => $anchor->copy()->subDays(30),
            default => $anchor->copy()->subMonth(),
        };

        $nextDate = match ($view) {
            'week' => $anchor->copy()->addWeek(),
            'day' => $anchor->copy()->addDay(),
            'agenda' => $anchor->copy()->addDays(30),
            default => $anchor->copy()->addMonth(),
        };
    @endphp

    <div class="bg-white rounded-xl shadow-lg p-6 lg:p-8">

        <div class="flex flex-col md:flex-row md:items-start md:justify-between gap-4 mb-6">
            <div>
                <h3 class="text-xl font-bold text-gray-800">Calendar</h3>
                <p class="text-sm text-gray-500 mt-1">View your {{ auth()->user()->isFaculty() ? 'classes, activities, deadlines, and important events.' : 'due dates, quizzes, exams, and course events.' }}</p>
            </div>

            @if(auth()->user()->isFaculty())
                <a href="{{ route('calendar.events.create', ['date' => $anchor->toDateString()]) }}"
                    class="shrink-0 bg-gradient-to-r from-green-500 to-blue-500 text-white px-4 py-2 rounded-lg shadow hover:opacity-90 text-sm font-medium">
                    + Create Event
                </a>
            @endif
        </div>

        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 mb-6">
            <div class="flex gap-1 bg-gray-100 rounded-lg p-1 w-fit">
                @foreach(['month' => 'Month', 'week' => 'Week', 'day' => 'Day', 'agenda' => 'Agenda'] as $key => $label)
                    <a href="{{ route('calendar.index', $baseParams + ['view' => $key, 'date' => $anchor->toDateString()]) }}"
                        class="px-3 py-1.5 rounded-md text-sm font-medium {{ $view === $key ? 'bg-white shadow text-gray-800' : 'text-gray-500 hover:text-gray-700' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </div>

            <form method="GET" action="{{ route('calendar.index') }}" class="flex flex-wrap items-center gap-3">
                <input type="hidden" name="view" value="{{ $view }}">
                <input type="hidden" name="date" value="{{ $anchor->toDateString() }}">

                <select name="course_id" onchange="this.form.submit()" class="rounded-lg border-gray-300 text-sm focus:ring-green-500 focus:border-green-500">
                    <option value="">All Courses</option>
                    @foreach($courses as $course)
                        <option value="{{ $course->id }}" {{ (string) $courseId === (string) $course->id ? 'selected' : '' }}>{{ $course->code }}</option>
                    @endforeach
                </select>

                @foreach(\App\Services\CalendarService::TYPES as $type)
                    <label class="flex items-center gap-1.5 text-sm px-2.5 py-1 rounded-full border cursor-pointer transition {{ $typeStyles[$type]['filter'] }}">
                        <input type="checkbox" name="types[]" value="{{ $type }}" onchange="this.form.submit()"
                            {{ in_array($type, $types, true) ? 'checked' : '' }}
                            class="rounded border-current {{ $typeStyles[$type]['accent'] }} focus:ring-0 focus:ring-offset-0">
                        {{ \App\Services\CalendarService::LABELS[$type] }}
                    </label>
                @endforeach
            </form>
        </div>

        <div class="flex flex-col xl:flex-row gap-6">

            <!-- MAIN PANEL -->
            <div class="flex-1 min-w-0">

                <div class="flex items-center justify-between mb-4">
                    <div class="flex items-center gap-2">
                        <a href="{{ route('calendar.index', $baseParams + ['view' => $view, 'date' => $prevDate->toDateString()]) }}"
                            class="w-8 h-8 flex items-center justify-center rounded-lg border hover:bg-gray-50 text-gray-600">‹</a>
                        <a href="{{ route('calendar.index', $baseParams + ['view' => $view, 'date' => $nextDate->toDateString()]) }}"
                            class="w-8 h-8 flex items-center justify-center rounded-lg border hover:bg-gray-50 text-gray-600">›</a>
                        <h4 class="font-semibold text-gray-800 ml-2">{{ $mainData['label'] }}</h4>
                    </div>
                    <a href="{{ route('calendar.index', $baseParams + ['view' => $view]) }}"
                        class="text-sm border rounded-lg px-3 py-1.5 hover:bg-gray-50 text-gray-600">Today</a>
                </div>

                @if($view === 'month')
                    <div class="border rounded-lg overflow-hidden">
                        <div class="grid grid-cols-7 bg-gray-50 border-b text-xs font-semibold text-gray-500 uppercase">
                            @foreach(['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'] as $d)
                                <div class="px-2 py-2 text-center">{{ $d }}</div>
                            @endforeach
                        </div>
                        @foreach($mainData['weeks'] as $week)
                            <div class="grid grid-cols-7 border-b last:border-b-0">
                                @foreach($week as $day)
                                    <div class="min-h-[100px] border-r last:border-r-0 p-1.5 {{ $day['inCurrentMonth'] ? '' : 'bg-gray-50/60' }}">
                                        <div class="text-xs mb-1 {{ $day['isToday'] ? 'inline-flex items-center justify-center w-5 h-5 rounded-full bg-green-600 text-white font-semibold' : ($day['inCurrentMonth'] ? 'text-gray-700' : 'text-gray-300') }}">
                                            {{ $day['date']->day }}
                                        </div>
                                        <div class="space-y-0.5">
                                            @foreach($day['events']->take(3) as $event)
                                                <a href="{{ $event['url'] }}" class="block text-[11px] px-1 py-0.5 rounded border truncate {{ $typeStyles[$event['type']]['chip'] }}">
                                                    <span class="inline-block w-1.5 h-1.5 rounded-full {{ $typeStyles[$event['type']]['dot'] }} mr-1"></span>{{ $event['starts_at']->format('g:ia') }} {{ $event['title'] }}
                                                </a>
                                            @endforeach
                                            @if($day['events']->count() > 3)
                                                <a href="{{ route('calendar.index', $baseParams + ['view' => 'day', 'date' => $day['date']->toDateString()]) }}" class="block text-[11px] text-blue-600 hover:underline px-1">
                                                    +{{ $day['events']->count() - 3 }} more
                                                </a>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                @elseif($view === 'week')
                    <div class="grid grid-cols-7 gap-2">
                        @foreach($mainData['days'] as $day)
                            <div class="border rounded-lg p-2 min-h-[220px] {{ $day['isToday'] ? 'border-green-400 bg-green-50/40' : '' }}">
                                <div class="text-xs font-semibold text-gray-500 mb-1">{{ $day['date']->format('D') }}</div>
                                <div class="text-sm mb-2 {{ $day['isToday'] ? 'text-green-700 font-bold' : 'text-gray-700' }}">{{ $day['date']->format('M j') }}</div>
                                <div class="space-y-1">
                                    @forelse($day['events'] as $event)
                                        <a href="{{ $event['url'] }}" class="block text-[11px] px-1.5 py-1 rounded border {{ $typeStyles[$event['type']]['chip'] }}">
                                            <span class="font-medium">{{ $event['starts_at']->format('g:ia') }}</span> {{ $event['title'] }}
                                        </a>
                                    @empty
                                        <p class="text-[11px] text-gray-300">—</p>
                                    @endforelse
                                </div>
                            </div>
                        @endforeach
                    </div>
                @elseif($view === 'day')
                    <div class="space-y-2">
                        @forelse($mainData['events'] as $event)
                            <a href="{{ $event['url'] }}" class="flex items-start gap-3 border rounded-lg p-3 hover:bg-gray-50 {{ $typeStyles[$event['type']]['chip'] }}">
                                <span class="inline-block w-2.5 h-2.5 rounded-full mt-1.5 {{ $typeStyles[$event['type']]['dot'] }}"></span>
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm font-semibold">{{ $event['title'] }}</p>
                                    <p class="text-xs mt-0.5">
                                        {{ $event['starts_at']->format('g:i A') }}{{ $event['ends_at'] ? ' – '.$event['ends_at']->format('g:i A') : '' }}
                                        @if($event['course']) &middot; {{ $event['course']->code }} @endif
                                        @if($event['location']) &middot; {{ $event['location'] }} @endif
                                    </p>
                                </div>
                            </a>
                        @empty
                            <p class="text-gray-400 text-sm py-8 text-center">Nothing scheduled for this day.</p>
                        @endforelse
                    </div>
                @else
                    <div class="space-y-5">
                        @forelse($mainData['days'] as $day)
                            <div>
                                <p class="text-xs font-semibold text-gray-500 uppercase mb-2">
                                    {{ $day['date']->isToday() ? 'Today · ' : '' }}{{ $day['date']->format('l, F j') }}
                                </p>
                                <div class="space-y-1.5">
                                    @foreach($day['events'] as $event)
                                        <a href="{{ $event['url'] }}" class="flex items-center gap-2 border rounded-lg px-3 py-2 hover:bg-gray-50 text-sm {{ $typeStyles[$event['type']]['chip'] }}">
                                            <span class="inline-block w-2 h-2 rounded-full {{ $typeStyles[$event['type']]['dot'] }}"></span>
                                            <span class="font-medium">{{ $event['starts_at']->format('g:ia') }}</span>
                                            <span>{{ $event['title'] }}</span>
                                            @if($event['course'])<span class="text-xs opacity-70">{{ $event['course']->code }}</span>@endif
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @empty
                            <p class="text-gray-400 text-sm py-8 text-center">Nothing scheduled in the next 30 days.</p>
                        @endforelse
                    </div>
                @endif

                <div class="flex flex-wrap gap-4 mt-4 pt-4 border-t">
                    @foreach($typeStyles as $type => $style)
                        <div class="flex items-center gap-1.5 text-xs text-gray-500">
                            <span class="inline-block w-2 h-2 rounded-full {{ $style['dot'] }}"></span>
                            {{ \App\Services\CalendarService::LABELS[$type] }}
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- SIDEBAR -->
            <div class="xl:w-80 shrink-0 space-y-6">

                <div class="border rounded-lg p-4">
                    <div class="flex items-center justify-between mb-3">
                        <p class="text-sm font-semibold text-gray-800">{{ $anchor->format('F Y') }}</p>
                        <div class="flex gap-1">
                            <a href="{{ route('calendar.index', $baseParams + ['view' => $view, 'date' => $anchor->copy()->subMonth()->toDateString()]) }}"
                                class="w-6 h-6 flex items-center justify-center rounded hover:bg-gray-100 text-gray-500 text-xs">‹</a>
                            <a href="{{ route('calendar.index', $baseParams + ['view' => $view, 'date' => $anchor->copy()->addMonth()->toDateString()]) }}"
                                class="w-6 h-6 flex items-center justify-center rounded hover:bg-gray-100 text-gray-500 text-xs">›</a>
                        </div>
                    </div>
                    <div class="grid grid-cols-7 gap-y-1 text-center text-[11px]">
                        @foreach(['S', 'M', 'T', 'W', 'T', 'F', 'S'] as $d)
                            <div class="text-gray-400 font-medium">{{ $d }}</div>
                        @endforeach
                        @foreach($miniGrid['weeks'] as $week)
                            @foreach($week as $day)
                                <a href="{{ route('calendar.index', $baseParams + ['view' => 'day', 'date' => $day['date']->toDateString()]) }}"
                                    class="relative py-1 rounded-full {{ $day['isToday'] ? 'bg-green-600 text-white font-semibold' : ($day['inCurrentMonth'] ? 'text-gray-700 hover:bg-gray-100' : 'text-gray-300') }}">
                                    {{ $day['date']->day }}
                                    @if($day['events']->isNotEmpty() && ! $day['isToday'])
                                        <span class="absolute bottom-0 left-1/2 -translate-x-1/2 w-1 h-1 rounded-full {{ $typeStyles[$day['events']->first()['type']]['dot'] }}"></span>
                                    @endif
                                </a>
                            @endforeach
                        @endforeach
                    </div>
                </div>

                <div class="border rounded-lg p-4">
                    <div class="flex items-center justify-between mb-3">
                        <p class="text-sm font-semibold text-gray-800">Today's Schedule</p>
                        <span class="text-xs text-gray-400">{{ now()->format('l, M j') }}</span>
                    </div>
                    @forelse($todaysSchedule as $event)
                        <a href="{{ $event['url'] }}" class="flex items-start gap-2 py-1.5 border-b last:border-b-0">
                            <span class="inline-block w-2 h-2 rounded-full mt-1.5 {{ $typeStyles[$event['type']]['dot'] }}"></span>
                            <div class="min-w-0">
                                <p class="text-xs font-medium text-gray-800">
                                    {{ $event['starts_at']->format('g:i A') }}{{ $event['ends_at'] ? ' – '.$event['ends_at']->format('g:i A') : '' }}
                                </p>
                                <p class="text-sm text-gray-700 truncate">{{ $event['title'] }}</p>
                                @if($event['location'])<p class="text-xs text-gray-400">{{ $event['location'] }}</p>@endif
                            </div>
                        </a>
                    @empty
                        <p class="text-sm text-gray-400">Nothing scheduled today.</p>
                    @endforelse
                    <a href="{{ route('calendar.index', $baseParams + ['view' => 'agenda']) }}" class="block text-xs text-blue-600 hover:underline mt-2">View full agenda →</a>
                </div>

                <div class="border rounded-lg p-4">
                    <div class="flex items-center justify-between mb-3">
                        <p class="text-sm font-semibold text-gray-800">Upcoming Deadlines</p>
                        <a href="{{ route('calendar.index', $baseParams + ['view' => 'agenda']) }}" class="text-xs text-blue-600 hover:underline">View all</a>
                    </div>
                    @forelse($upcomingDeadlines as $event)
                        <a href="{{ $event['url'] }}" class="flex items-center gap-2 py-1.5 border-b last:border-b-0">
                            <span class="inline-block w-2 h-2 rounded-full shrink-0 {{ $typeStyles[$event['type']]['dot'] }}"></span>
                            <div class="min-w-0 flex-1">
                                <p class="text-sm text-gray-700 truncate">{{ $event['title'] }}</p>
                                @if($event['course'])<p class="text-xs text-gray-400">{{ $event['course']->code }}</p>@endif
                            </div>
                            @php($daysLeft = now()->startOfDay()->diffInDays($event['starts_at']->copy()->startOfDay()))
                            <div class="text-right shrink-0">
                                <p class="text-xs font-medium text-gray-700">{{ $event['starts_at']->format('M j') }}</p>
                                <p class="text-[11px] {{ $daysLeft <= 2 ? 'text-red-500' : 'text-gray-400' }}">
                                    {{ $daysLeft === 0 ? 'Today' : $daysLeft.' '.\Illuminate\Support\Str::plural('day', $daysLeft).' left' }}
                                </p>
                            </div>
                        </a>
                    @empty
                        <p class="text-sm text-gray-400">No upcoming deadlines.</p>
                    @endforelse
                </div>

            </div>
        </div>

        <div class="mt-6 pt-6 border-t">
            <p class="text-sm font-semibold text-gray-800 mb-3">Calendar Overview</p>
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                @foreach($overview as $type => $stat)
                    <div class="border rounded-lg p-4 {{ $typeStyles[$type]['chip'] }}">
                        <p class="text-xs font-medium opacity-80">{{ $stat['label'] }}</p>
                        <p class="text-2xl font-bold mt-1">{{ $stat['count'] }}</p>
                        <p class="text-xs mt-1 opacity-70">{{ $stat['next'] ? 'Next: '.$stat['next']->format('D, M j') : 'None upcoming' }}</p>
                    </div>
                @endforeach
            </div>
        </div>

    </div>
</x-app-layout>

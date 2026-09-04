<x-app-layout>

    {{--
        Tailwind only scans .blade.php files — these status-badge classes are
        also built as PHP template strings in ActivityController::STUDENT_STATUS_META,
        so list them here to guarantee they're compiled in.
        bg-blue-100 text-blue-700 bg-amber-100 text-amber-700 bg-green-100
        text-green-700 bg-red-100 text-red-700 bg-pink-100 text-pink-600
        bg-purple-100 text-purple-700 bg-purple-100 text-purple-600
    --}}

    @php
        $categories = [
            'assessment' => ['label' => '📝 Assessments', 'types' => []],
            'learning' => ['label' => '📚 Learning Activities', 'types' => []],
            'participation' => ['label' => '💬 Participation', 'types' => []],
            'other' => ['label' => '📑 Other', 'types' => []],
        ];

        $tabs = [['key' => '', 'icon' => '📋', 'label' => 'All']];
        foreach (\App\Models\Quiz::TYPES as $t) {
            $tabs[] = ['key' => $t] + \App\Models\Quiz::TYPE_META[$t];
        }
        foreach (\App\Models\Assignment::ESSENTIAL_TYPES as $t) {
            $tabs[] = ['key' => $t] + \App\Models\Assignment::TYPE_META[$t];
        }

        $flowSteps = [
            ['key' => 'hub', 'icon' => '📋', 'label' => 'My Activities'],
            ['key' => 'find', 'icon' => '🔍', 'label' => 'Find'],
            ['key' => 'submit', 'icon' => '📤', 'label' => 'Submit'],
            ['key' => 'track', 'icon' => '⏳', 'label' => 'Track'],
            ['key' => 'grade', 'icon' => '🏆', 'label' => 'Receive Grade'],
        ];
        $flowCurrent = (request('search') || request('course_id') || $selectedType) ? 'find' : 'hub';
    @endphp

    <x-flow-stepper :steps="$flowSteps" :current="$flowCurrent" />

    <div class="bg-white rounded-xl shadow-lg p-6 lg:p-8 mt-6">

        <div class="flex flex-col md:flex-row md:items-start md:justify-between gap-4 mb-2">
            <div>
                <h3 class="text-xl font-bold text-gray-800">Assessments &amp; Activities</h3>
                <p class="text-sm text-gray-500 mt-1">Every assignment, quiz, and exam across your courses, in one place.</p>
            </div>
        </div>

        @if($attention->isNotEmpty())
            <div class="mt-4 border border-amber-200 bg-amber-50/60 rounded-xl p-4">
                <p class="text-sm font-semibold text-amber-800 mb-2">⚠️ Due Soon — {{ $attention->count() }} {{ Str::plural('item', $attention->count()) }} need your attention</p>
                <div class="space-y-2">
                    @foreach($attention as $entry)
                        <a href="{{ $entry['url'] }}" class="flex items-start gap-2 text-sm hover:underline">
                            <span>🔴</span>
                            <span>
                                <span class="text-gray-800">{{ $entry['message'] }}</span>
                                <span class="block text-xs text-gray-500">{{ $entry['subject'] }}</span>
                            </span>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif

        <form method="GET" action="{{ route('activities.index') }}" class="flex flex-col sm:flex-row gap-3 mt-6">
            <input type="hidden" name="type" value="{{ $selectedType }}">

            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search title..."
                class="flex-1 rounded-lg border-gray-300 text-sm focus:ring-green-500 focus:border-green-500">

            <select name="course_id" onchange="this.form.submit()"
                class="rounded-lg border-gray-300 text-sm focus:ring-green-500 focus:border-green-500">
                <option value="">All Courses</option>
                @foreach($courses as $course)
                    <option value="{{ $course->id }}" {{ (string) request('course_id') === (string) $course->id ? 'selected' : '' }}>{{ $course->code }}</option>
                @endforeach
            </select>

            <button type="submit" class="text-sm font-medium text-gray-700 border rounded-lg px-4 py-2 hover:bg-gray-50 transition">
                Search
            </button>

            @if(request('search') || request('course_id'))
                <a href="{{ route('activities.index', ['type' => $selectedType]) }}" class="text-sm font-medium text-blue-600 hover:text-blue-800 hover:underline px-2 py-2">
                    Clear
                </a>
            @endif
        </form>

        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mt-6">
            <div class="border rounded-xl p-4 text-center">
                <p class="text-2xl font-bold text-gray-800">{{ $stats['total'] }}</p>
                <p class="text-xs text-gray-500 uppercase tracking-wide">Total Activities</p>
            </div>
            <div class="border rounded-xl p-4 text-center">
                <p class="text-2xl font-bold text-blue-600">{{ $stats['assessments'] }}</p>
                <p class="text-xs text-gray-500 uppercase tracking-wide">Assessments</p>
            </div>
            <div class="border rounded-xl p-4 text-center">
                <p class="text-2xl font-bold text-purple-600">{{ $stats['quizzes'] }}</p>
                <p class="text-xs text-gray-500 uppercase tracking-wide">Quiz / Exam</p>
            </div>
            <div class="border rounded-xl p-4 text-center">
                <p class="text-2xl font-bold {{ $stats['todo'] > 0 ? 'text-orange-600' : 'text-gray-800' }}">{{ $stats['todo'] }}</p>
                <p class="text-xs text-gray-500 uppercase tracking-wide">To Do</p>
            </div>
        </div>

        @if($items->isNotEmpty())
            <p class="text-xs text-gray-400 mt-3">
                @foreach(['todo', 'submitted', 'graded', 'missed'] as $s)
                    @if($statusCounts->get($s))
                        {{ \App\Http\Controllers\ActivityController::STUDENT_STATUS_META[$s]['label'] }} {{ $statusCounts->get($s) }}@if(! $loop->last) &middot; @endif
                    @endif
                @endforeach
            </p>
        @endif

        <div class="flex gap-1 bg-gray-100 rounded-lg p-1 mt-6 overflow-x-auto">
            @foreach($tabs as $tab)
                <a href="{{ route('activities.index', array_filter(['type' => $tab['key'], 'course_id' => request('course_id'), 'search' => request('search')])) }}"
                    class="px-3 py-1.5 rounded-md text-sm font-medium whitespace-nowrap {{ $selectedType === $tab['key'] ? 'bg-white shadow text-gray-800' : 'text-gray-500 hover:text-gray-700' }}">
                    {{ $tab['icon'] }} {{ $tab['label'] }} ({{ $tabCounts[$tab['key'] ?: 'all'] }})
                </a>
            @endforeach
        </div>

        <div class="mt-6 pt-6 border-t">
            @if($items->isEmpty())
                <p class="text-gray-500 text-sm">No assignments, quizzes, or exams match your filters.</p>
            @else
                <div class="space-y-2">
                    @foreach($items as $item)
                        @php($statusMeta = \App\Http\Controllers\ActivityController::STUDENT_STATUS_META[$item->myStatus])
                        <a href="{{ $item->url }}" class="flex items-start gap-3 border rounded-lg p-3 hover:shadow-sm hover:bg-gray-50 transition">
                            <span class="w-9 h-9 rounded-lg flex items-center justify-center text-base shrink-0 {{ $item->iconBox }}">{{ $item->icon }}</span>

                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-medium text-gray-800 truncate">{{ $item->title }}</p>
                                <p class="text-xs text-gray-400 mt-0.5">
                                    {{ $item->course->code }}
                                    @if($item->module) &middot; {{ $item->module }} @endif
                                </p>
                                <p class="text-xs text-gray-400 mt-0.5">
                                    @if($item->due_at)
                                        📅 {{ $item->due_at->format('M d, Y · g:i A') }} &middot;
                                    @endif
                                    🎯 {{ rtrim(rtrim(number_format($item->points, 2), '0'), '.') }} Points
                                    @if($item->score !== null)
                                        &middot; Score: {{ rtrim(rtrim(number_format((float) $item->score, 2), '0'), '.') }}/{{ rtrim(rtrim(number_format($item->points, 2), '0'), '.') }}
                                    @endif
                                </p>
                            </div>

                            <div class="flex flex-col items-end gap-1 shrink-0">
                                <span class="text-xs font-semibold px-2 py-0.5 rounded-full {{ $statusMeta['badge'] }}">{{ $statusMeta['icon'] }} {{ $statusMeta['label'] }}</span>
                                <span class="text-xs font-semibold px-2 py-0.5 rounded-full {{ $item->badge }}">{{ $item->type }}</span>
                            </div>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>

    </div>
</x-app-layout>

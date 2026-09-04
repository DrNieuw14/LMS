<x-app-layout>

    {{--
        Tailwind only scans .blade.php files, not app/**/*.php — these class
        strings are built in AssessmentStatus::META and ActivityController's
        item badges/iconBoxes, so they'd otherwise get purged from the build.
        bg-gray-100 text-gray-600 bg-amber-100 text-amber-700 bg-green-100
        text-green-700 bg-gray-200 text-gray-700 bg-orange-100 text-orange-700
        bg-blue-100 text-blue-700 bg-gray-100 text-gray-500 bg-pink-100
        text-pink-600 bg-purple-100 text-purple-700 bg-purple-100 text-purple-600
    --}}

    @php
        $categories = [
            'assessment' => ['label' => '📝 Assessments', 'types' => []],
            'learning' => ['label' => '📚 Learning Activities', 'types' => []],
            'participation' => ['label' => '💬 Participation', 'types' => []],
            'other' => ['label' => '📑 Other', 'types' => []],
        ];

        foreach (\App\Models\Quiz::TYPE_META as $key => $meta) {
            $categories[$meta['category']]['types'][] = ['key' => $key, 'engine' => 'quiz', 'enabled' => true] + $meta;
        }
        foreach (\App\Models\Assignment::TYPE_META as $key => $meta) {
            $enabled = in_array($key, \App\Models\Assignment::ESSENTIAL_TYPES, true);
            $categories[$meta['category']]['types'][] = ['key' => $key, 'engine' => 'assignment', 'enabled' => $enabled] + $meta;
        }

        $tabs = [['key' => '', 'icon' => '📋', 'label' => 'All']];
        foreach (\App\Models\Quiz::TYPES as $t) {
            $tabs[] = ['key' => $t] + \App\Models\Quiz::TYPE_META[$t];
        }
        foreach (\App\Models\Assignment::ESSENTIAL_TYPES as $t) {
            $tabs[] = ['key' => $t] + \App\Models\Assignment::TYPE_META[$t];
        }

        $flowSteps = [
            ['key' => 'hub', 'icon' => '📋', 'label' => 'Assessments & Activities'],
            ['key' => 'create', 'icon' => '✏️', 'label' => 'Create'],
            ['key' => 'publish', 'icon' => '🚀', 'label' => 'Publish'],
            ['key' => 'monitor', 'icon' => '👀', 'label' => 'Monitor'],
            ['key' => 'grade', 'icon' => '✅', 'label' => 'Grade'],
            ['key' => 'analyze', 'icon' => '📊', 'label' => 'Analyze'],
        ];
        $flowCurrent = (request('search') || request('course_id') || $selectedType) ? 'monitor' : 'hub';
    @endphp

    <x-flow-stepper :steps="$flowSteps" :current="$flowCurrent" />

    <div class="bg-white rounded-xl shadow-lg p-6 lg:p-8 mt-6">

        <div class="flex flex-col md:flex-row md:items-start md:justify-between gap-4 mb-2">
            <div>
                <h3 class="text-xl font-bold text-gray-800">Assessments &amp; Activities</h3>
                <p class="text-sm text-gray-500 mt-1">Every assessment and quiz across all your courses, in one place.</p>
            </div>

            @if($courses->isNotEmpty())
                <div x-data="{
                        open: false,
                        courseId: '{{ $courses->first()->id }}',
                        courseLabels: @js($courses->mapWithKeys(fn ($c) => [(string) $c->id => $c->code.' — '.$c->title])),
                    }" class="relative shrink-0" @click.outside="open = false">
                    <button @click="open = !open" type="button"
                        class="bg-gradient-to-r from-green-500 to-blue-500 text-white px-4 py-2 rounded-lg shadow hover:opacity-90 text-sm font-medium">
                        + Create
                    </button>

                    <div :class="open ? '' : 'hidden'" class="absolute right-0 mt-2 w-[30rem] max-w-[calc(100vw-2rem)] bg-white border rounded-lg shadow-xl z-10 overflow-hidden">

                        <div class="p-3 bg-gray-50 border-b">
                            <label class="block text-xs font-bold text-gray-500 uppercase mb-2">1. Choose a course</label>
                            <div class="flex flex-wrap gap-1.5">
                                @foreach($courses as $course)
                                    <button type="button" @click="courseId = '{{ $course->id }}'"
                                        class="px-3 py-1.5 rounded-lg text-xs font-semibold border transition"
                                        :class="courseId === '{{ $course->id }}' ? 'bg-green-600 border-green-600 text-white' : 'bg-white border-gray-300 text-gray-600 hover:bg-gray-100'">
                                        {{ $course->code }}
                                    </button>
                                @endforeach
                            </div>
                            <p class="text-xs text-gray-500 mt-2" x-text="courseLabels[courseId]"></p>
                        </div>

                        <div class="p-3 space-y-3 max-h-[24rem] overflow-y-auto">
                            <p class="text-xs font-bold text-gray-500 uppercase">2. Pick a type</p>

                            @foreach($categories as $category)
                                @if(count($category['types']))
                                    <div>
                                        <p class="text-xs font-semibold text-gray-400 uppercase mb-1">{{ $category['label'] }}</p>
                                        <div class="space-y-1.5">
                                            @foreach($category['types'] as $t)
                                                @if($t['enabled'] && $t['engine'] === 'quiz')
                                                    <a :href="'{{ url('courses') }}/' + courseId + '/quizzes/create?type={{ $t['key'] }}'"
                                                        class="flex items-center gap-2 bg-purple-50 text-purple-700 border border-purple-200 rounded-lg px-3 py-2 text-sm hover:bg-purple-100">
                                                        {{ $t['icon'] }} {{ $t['label'] }}
                                                    </a>
                                                @elseif($t['enabled'] && $t['key'] === 'performance_task')
                                                    <a :href="'{{ url('courses') }}/' + courseId + '/performance-tasks/create'"
                                                        class="flex items-center gap-2 bg-blue-50 text-blue-700 border border-blue-200 rounded-lg px-3 py-2 text-sm hover:bg-blue-100">
                                                        {{ $t['icon'] }} {{ $t['label'] }}
                                                    </a>
                                                @elseif($t['enabled'] && $t['key'] === 'problem_set')
                                                    <a :href="'{{ url('courses') }}/' + courseId + '/problem-sets/create'"
                                                        class="flex items-center gap-2 bg-blue-50 text-blue-700 border border-blue-200 rounded-lg px-3 py-2 text-sm hover:bg-blue-100">
                                                        {{ $t['icon'] }} {{ $t['label'] }}
                                                    </a>
                                                @elseif($t['enabled'] && $t['key'] === 'recitation')
                                                    <a :href="'{{ url('courses') }}/' + courseId + '/recitations/create'"
                                                        class="flex items-center gap-2 bg-blue-50 text-blue-700 border border-blue-200 rounded-lg px-3 py-2 text-sm hover:bg-blue-100">
                                                        {{ $t['icon'] }} {{ $t['label'] }}
                                                    </a>
                                                @elseif($t['enabled'] && $t['key'] === 'case_study')
                                                    <a :href="'{{ url('courses') }}/' + courseId + '/case-studies/create'"
                                                        class="flex items-center gap-2 bg-blue-50 text-blue-700 border border-blue-200 rounded-lg px-3 py-2 text-sm hover:bg-blue-100">
                                                        {{ $t['icon'] }} {{ $t['label'] }}
                                                    </a>
                                                @elseif($t['enabled'] && $t['key'] === 'survey')
                                                    <a :href="'{{ url('courses') }}/' + courseId + '/surveys/create'"
                                                        class="flex items-center gap-2 bg-blue-50 text-blue-700 border border-blue-200 rounded-lg px-3 py-2 text-sm hover:bg-blue-100">
                                                        {{ $t['icon'] }} {{ $t['label'] }}
                                                    </a>
                                                @elseif($t['enabled'])
                                                    <a :href="'{{ url('courses') }}/' + courseId + '/assignments/create?type={{ $t['key'] }}'"
                                                        class="flex items-center gap-2 bg-blue-50 text-blue-700 border border-blue-200 rounded-lg px-3 py-2 text-sm hover:bg-blue-100">
                                                        {{ $t['icon'] }} {{ $t['label'] }}
                                                    </a>
                                                @else
                                                    <span class="flex items-center justify-between gap-2 bg-gray-50 text-gray-400 border border-gray-200 rounded-lg px-3 py-2 text-sm cursor-not-allowed">
                                                        <span>{{ $t['icon'] }} {{ $t['label'] }}</span>
                                                        <span class="text-[10px] uppercase font-semibold">Soon</span>
                                                    </span>
                                                @endif
                                            @endforeach
                                        </div>
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif
        </div>

        @if($attention->isNotEmpty())
            <div class="mt-4 border border-amber-200 bg-amber-50/60 rounded-xl p-4">
                <p class="text-sm font-semibold text-amber-800 mb-2">⚠️ Requires Attention — {{ $attention->count() }} {{ Str::plural('item', $attention->count()) }} need your attention</p>
                <div class="space-y-2">
                    @foreach($attention as $entry)
                        @php($dot = ['red' => '🔴', 'orange' => '🟠', 'yellow' => '🟡'][$entry['level']])
                        <a href="{{ $entry['url'] }}" class="flex items-start gap-2 text-sm hover:underline">
                            <span>{{ $dot }}</span>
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
                <p class="text-2xl font-bold {{ $stats['pending'] > 0 ? 'text-orange-600' : 'text-gray-800' }}">{{ $stats['pending'] }}</p>
                <p class="text-xs text-gray-500 uppercase tracking-wide">To Grade</p>
            </div>
        </div>

        @if($items->isNotEmpty())
            <p class="text-xs text-gray-400 mt-3">
                @foreach(['draft', 'scheduled', 'ongoing', 'closed', 'grading', 'completed', 'archived'] as $s)
                    @if($statusCounts->get($s))
                        {{ \App\Support\AssessmentStatus::meta($s)['label'] }} {{ $statusCounts->get($s) }}@if(! $loop->last) &middot; @endif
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
                <p class="text-gray-500 text-sm">No assessments or quizzes match your filters.</p>
            @else
                <div class="space-y-2">
                    @foreach($items as $item)
                        <div class="border rounded-lg p-3 hover:shadow-sm transition">
                            <a href="{{ $item->url }}" class="flex items-start gap-3">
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
                                        👥 {{ $item->total ?? 0 }} Students &middot; {{ $item->submitted }} Submitted &middot; 🎯 {{ rtrim(rtrim(number_format($item->points, 2), '0'), '.') }} Points
                                    </p>
                                </div>

                                <div class="flex flex-col items-end gap-1 shrink-0">
                                    <span class="text-xs font-semibold px-2 py-0.5 rounded-full {{ $item->statusMeta['badge'] }}">{{ $item->statusMeta['icon'] }} {{ $item->statusMeta['label'] }}</span>
                                    @if($item->pending > 0)
                                        <span class="text-xs font-semibold px-2 py-0.5 rounded-full bg-orange-100 text-orange-700">{{ $item->pending }} to grade</span>
                                    @endif
                                    <span class="text-xs font-semibold px-2 py-0.5 rounded-full {{ $item->badge }}">{{ $item->type }}</span>
                                </div>
                            </a>

                            <div class="flex items-center gap-3 mt-2 pt-2 border-t text-xs">
                                <a href="{{ $item->url }}" class="text-blue-600 hover:underline font-medium">View</a>

                                @if($item->rawStatus === 'draft' && $item->previewUrl)
                                    <a href="{{ $item->previewUrl }}" class="text-green-600 hover:underline font-medium">Preview &amp; Publish</a>
                                @elseif($item->rawStatus === 'draft')
                                    <form method="POST" action="{{ $item->publishUrl }}">
                                        @csrf
                                        <button type="submit" class="text-green-600 hover:underline font-medium">Publish</button>
                                    </form>
                                @elseif($item->rawStatus === 'archived')
                                    <form method="POST" action="{{ $item->restoreUrl }}">
                                        @csrf
                                        <button type="submit" class="text-gray-600 hover:underline font-medium">Restore</button>
                                    </form>
                                @else
                                    <form method="POST" action="{{ $item->archiveUrl }}">
                                        @csrf
                                        <button type="submit" class="text-gray-500 hover:underline font-medium">Archive</button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

    </div>
</x-app-layout>

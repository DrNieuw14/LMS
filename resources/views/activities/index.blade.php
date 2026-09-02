<x-app-layout>

    <div class="bg-white rounded-xl shadow-lg p-6 lg:p-8">

        <div class="flex flex-col md:flex-row md:items-start md:justify-between gap-4 mb-2">
            <div>
                <h3 class="text-xl font-bold text-gray-800">Assessments &amp; Activities</h3>
                <p class="text-sm text-gray-500 mt-1">Every assessment and quiz across all your courses, in one place.</p>
            </div>

            @if($courses->isNotEmpty())
                <div x-data="{ open: false, courseId: '{{ $courses->first()->id }}' }" class="relative shrink-0">
                    <button @click="open = !open" @click.outside="open = false" type="button"
                        class="bg-gradient-to-r from-green-500 to-blue-500 text-white px-4 py-2 rounded-lg shadow hover:opacity-90 text-sm font-medium">
                        + Create
                    </button>

                    <div :class="open ? '' : 'hidden'" class="absolute right-0 mt-2 w-72 bg-white border rounded-lg shadow-xl z-10 p-3 space-y-3 max-h-96 overflow-y-auto">
                        <div>
                            <label class="block text-xs font-medium text-gray-700 mb-1">Course</label>
                            <select x-model="courseId" class="border-gray-300 rounded-md shadow-sm block w-full text-sm">
                                @foreach($courses as $course)
                                    <option value="{{ $course->id }}">{{ $course->code }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <p class="text-xs font-semibold text-gray-400 uppercase mb-1">Essential</p>
                            <div class="space-y-1.5">
                                @foreach(\App\Models\Quiz::TYPES as $t)
                                    @php($meta = \App\Models\Quiz::TYPE_META[$t])
                                    <a :href="'{{ url('courses') }}/' + courseId + '/quizzes/create?type={{ $t }}'"
                                        class="flex items-center gap-2 bg-purple-50 text-purple-700 border border-purple-200 rounded-lg px-3 py-2 text-sm hover:bg-purple-100">
                                        {{ $meta['icon'] }} {{ $meta['label'] }}
                                    </a>
                                @endforeach
                                @foreach(\App\Models\Assignment::ESSENTIAL_TYPES as $t)
                                    @php($meta = \App\Models\Assignment::TYPE_META[$t])
                                    <a :href="'{{ url('courses') }}/' + courseId + '/assignments/create?type={{ $t }}'"
                                        class="flex items-center gap-2 bg-blue-50 text-blue-700 border border-blue-200 rounded-lg px-3 py-2 text-sm hover:bg-blue-100">
                                        {{ $meta['icon'] }} {{ $meta['label'] }}
                                    </a>
                                @endforeach
                            </div>
                        </div>

                        <div>
                            <p class="text-xs font-semibold text-gray-400 uppercase mb-1">Coming Soon</p>
                            <div class="space-y-1.5">
                                @foreach(\App\Models\Assignment::ADVANCED_TYPES as $t)
                                    @php($meta = \App\Models\Assignment::TYPE_META[$t])
                                    <span class="flex items-center gap-2 bg-gray-50 text-gray-400 border border-gray-200 rounded-lg px-3 py-2 text-sm cursor-not-allowed">
                                        {{ $meta['icon'] }} {{ $meta['label'] }}
                                    </span>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        </div>

        <form method="GET" action="{{ route('activities.index') }}" class="flex flex-col sm:flex-row gap-3 mt-6">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search title..."
                class="flex-1 rounded-lg border-gray-300 text-sm focus:ring-green-500 focus:border-green-500">

            <select name="course_id" onchange="this.form.submit()"
                class="rounded-lg border-gray-300 text-sm focus:ring-green-500 focus:border-green-500">
                <option value="">All Courses</option>
                @foreach($courses as $course)
                    <option value="{{ $course->id }}" {{ (string) request('course_id') === (string) $course->id ? 'selected' : '' }}>{{ $course->code }}</option>
                @endforeach
            </select>

            <select name="type" onchange="this.form.submit()"
                class="rounded-lg border-gray-300 text-sm focus:ring-green-500 focus:border-green-500">
                <option value="">All Types</option>
                @foreach(\App\Models\Quiz::TYPES as $t)
                    @php($meta = \App\Models\Quiz::TYPE_META[$t])
                    <option value="{{ $t }}" {{ $selectedType === $t ? 'selected' : '' }}>{{ $meta['icon'] }} {{ $meta['label'] }}</option>
                @endforeach
                @foreach(\App\Models\Assignment::ESSENTIAL_TYPES as $t)
                    @php($meta = \App\Models\Assignment::TYPE_META[$t])
                    <option value="{{ $t }}" {{ $selectedType === $t ? 'selected' : '' }}>{{ $meta['icon'] }} {{ $meta['label'] }}</option>
                @endforeach
            </select>

            <button type="submit" class="text-sm font-medium text-gray-700 border rounded-lg px-4 py-2 hover:bg-gray-50 transition">
                Search
            </button>

            @if(request('search') || request('course_id') || request('type'))
                <a href="{{ route('activities.index') }}" class="text-sm font-medium text-blue-600 hover:text-blue-800 hover:underline px-2 py-2">
                    Clear
                </a>
            @endif
        </form>

        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mt-6 pt-6 border-t">
            <div class="border rounded-xl p-4 text-center">
                <p class="text-2xl font-bold text-gray-800">{{ $stats['total'] }}</p>
                <p class="text-xs text-gray-500 uppercase tracking-wide">Total</p>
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

        <div class="mt-6 pt-6 border-t">
            @if($items->isEmpty())
                <p class="text-gray-500 text-sm">No assessments or quizzes match your filters.</p>
            @else
                <div class="space-y-2">
                    @foreach($items as $item)
                        <a href="{{ $item->url }}" class="flex items-center gap-3 border rounded-lg p-3 hover:bg-gray-50 hover:shadow-sm transition">
                            <span class="w-9 h-9 rounded-lg flex items-center justify-center text-base shrink-0 {{ $item->iconBox }}">{{ $item->icon }}</span>

                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-medium text-gray-800 truncate">{{ $item->title }}</p>
                                <p class="text-xs text-gray-400">
                                    {{ $item->course->code }}
                                    @if($item->due_at)
                                        &middot; Due {{ $item->due_at->format('M d, Y g:i A') }}
                                    @endif
                                    &middot; {{ $item->submitted }}@if($item->total !== null)/{{ $item->total }}@endif submitted
                                </p>
                            </div>

                            @if(!$item->posted)
                                <span class="text-xs font-semibold px-2 py-0.5 rounded-full shrink-0 bg-amber-100 text-amber-700">Scheduled</span>
                            @endif

                            @if($item->pending > 0)
                                <span class="text-xs font-semibold px-2 py-0.5 rounded-full shrink-0 bg-orange-100 text-orange-700">{{ $item->pending }} to grade</span>
                            @endif

                            <span class="text-xs font-semibold px-2 py-0.5 rounded-full shrink-0 {{ $item->badge }}">{{ $item->type }}</span>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>

    </div>
</x-app-layout>

<x-app-layout>

    @php
        $hour = now()->hour;
        $greeting = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');
        $firstName = explode(' ', auth()->user()->name)[0];
        $courseColors = ['bg-green-100 text-green-700', 'bg-blue-100 text-blue-700', 'bg-purple-100 text-purple-700', 'bg-orange-100 text-orange-700'];
    @endphp

    <div class="space-y-6">

        <div class="relative overflow-hidden rounded-xl shadow-lg text-white p-6 lg:p-8"
            style="background: linear-gradient(rgba(20,83,45,.85), rgba(20,83,45,.85)), url('{{ asset('images/cvsucarmona.jpeg') }}') center/cover;">
            <div class="relative z-10 flex flex-col md:flex-row md:items-start md:justify-between gap-4">
                <div>
                    <p class="text-sm text-green-100">{{ $greeting }}, {{ $firstName }}!</p>
                    <h3 class="text-2xl font-bold mt-1">Welcome back to your Student Dashboard</h3>
                    <p class="text-sm text-green-100 mt-1">{{ now()->format('l, F j, Y') }}</p>

                    <div class="flex flex-wrap gap-x-6 gap-y-1 mt-4 text-sm text-green-50">
                        <span>{{ $kpis['pendingActivities'] }} pending {{ Str::plural('activity', $kpis['pendingActivities']) }}</span>
                        <span>{{ $announcements->count() }} recent {{ Str::plural('announcement', $announcements->count()) }}</span>
                    </div>
                </div>
                <a href="{{ route('courses.join') }}"
                    class="inline-flex items-center gap-2 bg-white text-green-700 hover:bg-gray-100 px-4 py-2.5 rounded-lg text-sm font-semibold transition shrink-0 shadow">
                    🔑 Join a Course
                </a>
            </div>
        </div>

        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <a href="{{ route('courses.index') }}" class="bg-white rounded-xl shadow-lg p-5 hover:shadow-xl transition">
                <div class="w-11 h-11 rounded-full bg-green-100 flex items-center justify-center text-lg mb-2">📘</div>
                <p class="text-2xl font-bold text-gray-800">{{ $kpis['enrolledCourses'] }}</p>
                <p class="text-xs text-gray-500">Enrolled Courses</p>
                <p class="text-xs text-blue-600 font-medium mt-2">View all courses &rarr;</p>
            </a>
            <a href="#upcoming-deadlines" class="bg-white rounded-xl shadow-lg p-5 hover:shadow-xl transition">
                <div class="w-11 h-11 rounded-full bg-purple-100 flex items-center justify-center text-lg mb-2">📋</div>
                <p class="text-2xl font-bold text-gray-800">{{ $kpis['pendingActivities'] }}</p>
                <p class="text-xs text-gray-500">Pending Activities</p>
                <p class="text-xs text-blue-600 font-medium mt-2">View tasks &rarr;</p>
            </a>
            <a href="#upcoming-deadlines" class="bg-white rounded-xl shadow-lg p-5 hover:shadow-xl transition">
                <div class="w-11 h-11 rounded-full bg-orange-100 flex items-center justify-center text-lg mb-2">⏰</div>
                <p class="text-2xl font-bold text-gray-800">{{ $kpis['dueSoon'] }}</p>
                <p class="text-xs text-gray-500">Due Soon</p>
                <p class="text-xs text-blue-600 font-medium mt-2">View deadlines &rarr;</p>
            </a>
            <a href="{{ route('gradebook.index') }}" class="bg-white rounded-xl shadow-lg p-5 hover:shadow-xl transition">
                <div class="w-11 h-11 rounded-full bg-blue-100 flex items-center justify-center text-lg mb-2">📊</div>
                <p class="text-2xl font-bold text-gray-800">{{ $kpis['overallProgress'] ?? '—' }}{{ $kpis['overallProgress'] !== null ? '%' : '' }}</p>
                <p class="text-xs text-gray-500">Overall Progress</p>
                @if($kpis['overallProgress'] !== null)
                    <div class="h-1.5 bg-gray-100 rounded-full overflow-hidden mt-2">
                        <div class="h-full bg-blue-500" style="width: {{ $kpis['overallProgress'] }}%"></div>
                    </div>
                @endif
                <p class="text-xs text-blue-600 font-medium mt-2">View grades &rarr;</p>
            </a>
        </div>

        <div class="grid lg:grid-cols-2 gap-6">

            <div id="upcoming-deadlines" class="bg-white rounded-xl shadow-lg p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-semibold text-gray-800">Upcoming Deadlines</h3>
                    <a href="#" class="text-xs text-blue-600 hover:underline font-medium">View all &rarr;</a>
                </div>

                @if($upcomingDeadlines->isEmpty())
                    <div class="text-center py-10">
                        <p class="text-gray-500 text-sm">Nothing due right now. 🎉</p>
                    </div>
                @else
                    <div class="space-y-2">
                        @foreach($upcomingDeadlines as $item)
                            @php
                                $isToday = $item->due_at->isToday();
                                $isTomorrow = $item->due_at->isTomorrow();
                                $borderColor = $isToday ? 'border-l-red-500' : ($isTomorrow ? 'border-l-orange-500' : 'border-l-blue-400');
                                $labelColor = $isToday ? 'text-red-600' : ($isTomorrow ? 'text-orange-600' : 'text-gray-500');
                            @endphp
                            <a href="{{ $item->url }}" class="flex items-center justify-between gap-3 border border-l-4 {{ $borderColor }} rounded-lg p-3 hover:bg-gray-50 hover:shadow-sm transition text-sm">
                                <span class="min-w-0">
                                    <span class="font-medium text-gray-800 block truncate">{{ $item->title }}</span>
                                    <span class="text-xs text-gray-400">{{ $item->course->code }} &middot; {{ $item->type }}</span>
                                </span>
                                <span class="text-right shrink-0">
                                    <span class="block text-xs font-bold uppercase {{ $labelColor }}">
                                        {{ $isToday ? 'Due Today' : ($isTomorrow ? 'Due Tomorrow' : 'Due '.$item->due_at->format('M d, Y')) }}
                                    </span>
                                    <span class="block text-xs text-gray-400">{{ $item->due_at->format('g:i A') }}</span>
                                </span>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="bg-white rounded-xl shadow-lg p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-semibold text-gray-800">Today's Schedule</h3>
                    <a href="{{ route('calendar.index') }}" class="text-xs text-blue-600 hover:underline font-medium">View Calendar &rarr;</a>
                </div>
                <p class="text-xs text-gray-400 mb-3">{{ now()->format('l, F j, Y') }}</p>

                @if($todaysSchedule->isEmpty())
                    <div class="text-center py-10">
                        <p class="text-gray-500 text-sm">Nothing scheduled today.</p>
                    </div>
                @else
                    <div class="space-y-2">
                        @foreach($todaysSchedule as $item)
                            @php($colorClass = ['red' => 'border-l-red-500 bg-red-50', 'orange' => 'border-l-orange-500 bg-orange-50', 'green' => 'border-l-green-500 bg-green-50'][$item->color])
                            <div class="flex items-center gap-3 border border-l-4 {{ $colorClass }} rounded-lg p-3 text-sm">
                                <span class="text-xs font-semibold text-gray-600 w-16 shrink-0">{{ $item->time->format('g:i A') }}</span>
                                <span class="flex-1 min-w-0">
                                    <span class="font-medium text-gray-800 block truncate">{{ $item->title }}</span>
                                    <span class="text-xs text-gray-500">{{ $item->subtitle }}</span>
                                </span>
                                <span class="text-xs text-gray-400 shrink-0">{{ $item->meta }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

        </div>

        <div class="grid lg:grid-cols-3 gap-6">

            <div class="bg-white rounded-xl shadow-lg p-6 lg:col-span-1">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-semibold text-gray-800">My Courses</h3>
                    <a href="{{ route('courses.index') }}" class="text-xs text-blue-600 hover:underline font-medium">View all courses &rarr;</a>
                </div>

                @if($courses->isEmpty())
                    <div class="text-center py-10">
                        <p class="text-gray-500 text-sm mb-4">You're not enrolled in any courses yet.</p>
                        <a href="{{ route('courses.join') }}" class="inline-flex items-center gap-1 bg-gradient-to-r from-green-500 to-blue-500 text-white text-sm font-medium px-4 py-2 rounded-lg shadow hover:opacity-90 transition">
                            🔑 Join a Course
                        </a>
                    </div>
                @else
                    <div class="space-y-3">
                        @foreach($courses as $i => $course)
                            @php($stats = $courseStats[$course->id])
                            <div class="border rounded-lg p-3">
                                <div class="flex items-center gap-2">
                                    <span class="w-8 h-8 rounded-lg {{ $courseColors[$i % 4] }} flex items-center justify-center text-sm font-bold shrink-0">{{ strtoupper(substr($course->code, 0, 2)) }}</span>
                                    <div class="min-w-0">
                                        <p class="font-medium text-gray-800 text-sm truncate">{{ $course->code }}</p>
                                        <p class="text-xs text-gray-400 truncate">{{ $course->title }}</p>
                                    </div>
                                </div>

                                @if($stats['progress'] !== null)
                                    <div class="mt-3">
                                        <div class="flex justify-between text-xs text-gray-500 mb-1">
                                            <span>Progress</span>
                                            <span class="font-semibold">{{ $stats['progress'] }}%</span>
                                        </div>
                                        <div class="h-1.5 bg-gray-100 rounded-full overflow-hidden">
                                            <div class="h-full bg-green-500" style="width: {{ $stats['progress'] }}%"></div>
                                        </div>
                                    </div>
                                @endif

                                <div class="flex items-center gap-3 mt-3 text-xs">
                                    @if($stats['pending'] > 0)
                                        <span class="text-orange-600 font-medium">🕐 {{ $stats['pending'] }} Pending</span>
                                    @endif
                                    @if($stats['dueSoon'] > 0)
                                        <span class="text-blue-600 font-medium">📅 {{ $stats['dueSoon'] }} Upcoming</span>
                                    @endif
                                </div>

                                <a href="{{ route('courses.show', $course) }}"
                                    class="inline-block mt-3 text-xs font-semibold bg-green-700 text-white px-3 py-1.5 rounded-lg hover:bg-green-800 transition">
                                    Open Course &rarr;
                                </a>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="bg-white rounded-xl shadow-lg p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-semibold text-gray-800">Announcements</h3>
                    <a href="#" class="text-xs text-blue-600 hover:underline font-medium">View all &rarr;</a>
                </div>

                @if($announcements->isEmpty())
                    <div class="text-center py-10">
                        <p class="text-gray-500 text-sm">No announcements posted yet.</p>
                    </div>
                @else
                    <div class="space-y-2">
                        @foreach($announcements as $announcement)
                            <a href="{{ route('courses.show', $announcement->course) }}" class="block border rounded-lg p-3 hover:bg-gray-50 hover:shadow-sm transition text-sm">
                                <span class="font-medium text-gray-800 block">{{ $announcement->title }}</span>
                                <span class="block text-xs text-gray-400 mt-0.5">{{ $announcement->course->code }} &middot; {{ $announcement->created_at->diffForHumans() }}</span>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="bg-white rounded-xl shadow-lg p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-semibold text-gray-800">Recent Grades</h3>
                    <a href="{{ route('gradebook.index') }}" class="text-xs text-blue-600 hover:underline font-medium">View all grades &rarr;</a>
                </div>

                @if($recentGrades->isEmpty())
                    <div class="text-center py-10">
                        <p class="text-gray-500 text-sm">No graded work yet.</p>
                    </div>
                @else
                    <div class="space-y-2">
                        @foreach($recentGrades as $submission)
                            @php($percent = (float) $submission->assignment->max_score > 0 ? round(((float) $submission->score / (float) $submission->assignment->max_score) * 100) : null)
                            <div class="border rounded-lg p-3 text-sm">
                                <div class="flex items-start justify-between gap-2">
                                    <span class="min-w-0">
                                        <span class="font-medium text-gray-800 block truncate">{{ $submission->assignment->title }}</span>
                                        <span class="text-xs text-gray-400">{{ $submission->assignment->course->code }}</span>
                                    </span>
                                    @if($percent !== null)
                                        <span class="text-xs font-semibold px-2 py-0.5 rounded-full shrink-0 {{ $percent >= 75 ? 'bg-green-100 text-green-700' : 'bg-amber-100 text-amber-700' }}">{{ $percent }}%</span>
                                    @endif
                                </div>
                                <div class="flex items-center justify-between mt-1.5">
                                    <span class="text-xs text-gray-400">Graded: {{ $submission->graded_at?->format('M d, Y') }}</span>
                                    <span class="font-semibold text-gray-700">{{ rtrim(rtrim(number_format((float) $submission->score, 2), '0'), '.') }} / {{ rtrim(rtrim(number_format((float) $submission->assignment->max_score, 2), '0'), '.') }}</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

        </div>

    </div>
</x-app-layout>

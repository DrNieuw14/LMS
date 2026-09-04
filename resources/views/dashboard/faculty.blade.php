<x-app-layout>

    @php
        $hour = now()->hour;
        $greeting = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');
        $firstName = explode(' ', auth()->user()->name)[0];

        $totalStudents = $courses->sum('students_count');
        $pendingTotal = $ungradedSubmissions->count() + $pendingQuizAttempts->count();

        $pendingItems = $ungradedSubmissions
            ->map(fn ($s) => (object) [
                'type' => 'Assignment',
                'badge' => 'bg-blue-100 text-blue-700',
                'time' => $s->submitted_at,
                'student' => $s->student->name,
                'title' => $s->assignment->title,
                'code' => $s->assignment->course->code,
                'due' => $s->assignment->due_at,
                'url' => route('assignments.show', [$s->assignment->course, $s->assignment]),
            ])
            ->concat($pendingQuizAttempts->map(fn ($a) => (object) [
                'type' => 'Quiz',
                'badge' => 'bg-purple-100 text-purple-700',
                'time' => $a->submitted_at ?? $a->created_at,
                'student' => $a->student->name,
                'title' => $a->quiz->title,
                'code' => $a->quiz->course->code,
                'due' => null,
                'url' => route('quizzes.show', [$a->quiz->course, $a->quiz]),
            ]))
            ->sortByDesc('time')
            ->values();
    @endphp

    <div class="space-y-6">

        <div class="relative overflow-hidden rounded-xl shadow-lg text-white p-6 lg:p-8"
            style="background: linear-gradient(rgba(20,83,45,.85), rgba(20,83,45,.85)), url('{{ asset('images/cvsucarmona.jpeg') }}') center/cover;">
            <div class="relative z-10 flex flex-col md:flex-row md:items-start md:justify-between gap-4">
                <div>
                    <p class="text-sm text-green-100">{{ $greeting }}, {{ $firstName }}!</p>
                    <h3 class="text-2xl font-bold mt-1">Welcome back to your Faculty Dashboard</h3>
                    <p class="text-sm text-green-100 mt-1">{{ now()->format('l, F j, Y') }}</p>

                    <div class="flex flex-wrap gap-x-6 gap-y-1 mt-4 text-sm text-green-50">
                        <span>{{ $pendingTotal }} {{ Str::plural('submission', $pendingTotal) }} to grade</span>
                        <span>{{ $announcements->count() }} recent {{ Str::plural('announcement', $announcements->count()) }}</span>
                    </div>
                </div>
                <a href="{{ route('courses.create') }}"
                    class="inline-flex items-center gap-2 bg-white text-green-700 hover:bg-gray-100 px-4 py-2.5 rounded-lg text-sm font-semibold transition shrink-0 shadow">
                    + New Course
                </a>
            </div>
        </div>

        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <a href="{{ route('courses.index') }}" class="bg-white rounded-xl shadow-lg p-5 hover:shadow-xl transition">
                <p class="text-2xl font-bold text-gray-800">{{ $courses->count() }}</p>
                <p class="text-xs text-gray-500 uppercase tracking-wide">My Courses</p>
                <p class="text-xs text-blue-600 font-medium mt-2">View all courses &rarr;</p>
            </a>
            <a href="{{ route('students.index') }}" class="bg-white rounded-xl shadow-lg p-5 hover:shadow-xl transition">
                <p class="text-2xl font-bold text-gray-800">{{ $totalStudents }}</p>
                <p class="text-xs text-gray-500 uppercase tracking-wide">My Students</p>
                <p class="text-xs text-blue-600 font-medium mt-2">View all students &rarr;</p>
            </a>
            <a href="#pending-grading" class="bg-white rounded-xl shadow-lg p-5 hover:shadow-xl transition">
                <p class="text-2xl font-bold {{ $pendingTotal > 0 ? 'text-orange-600' : 'text-gray-800' }}">{{ $pendingTotal }}</p>
                <p class="text-xs text-gray-500 uppercase tracking-wide">To Grade</p>
                <p class="text-xs text-orange-600 font-medium mt-2">View submissions &rarr;</p>
            </a>
            <a href="{{ route('calendar.index') }}" class="bg-white rounded-xl shadow-lg p-5 hover:shadow-xl transition">
                <p class="text-2xl font-bold text-gray-800">{{ $dueThisWeekCount }}</p>
                <p class="text-xs text-gray-500 uppercase tracking-wide">Due This Week</p>
                <p class="text-xs text-purple-600 font-medium mt-2">View calendar &rarr;</p>
            </a>
        </div>

        <div class="bg-white rounded-xl shadow-lg p-5">
            <p class="text-xs font-bold text-gray-400 uppercase tracking-wide mb-3">Quick Actions</p>
            <div class="flex flex-wrap gap-3">
                <a href="{{ route('courses.create') }}"
                    class="inline-flex items-center gap-1 text-sm font-medium text-gray-700 border rounded-lg px-3 py-2 hover:bg-gray-50 transition">
                    + Create Course
                </a>
                <a href="{{ route('courses.index') }}"
                    class="inline-flex items-center gap-1 text-sm font-medium text-gray-700 border rounded-lg px-3 py-2 hover:bg-gray-50 transition">
                    + Add Lesson
                </a>
                <a href="{{ route('courses.index') }}"
                    class="inline-flex items-center gap-1 text-sm font-medium text-gray-700 border rounded-lg px-3 py-2 hover:bg-gray-50 transition">
                    + Create Activity
                </a>
                <a href="#pending-grading"
                    class="inline-flex items-center gap-1 text-sm font-medium text-gray-700 border rounded-lg px-3 py-2 hover:bg-gray-50 transition">
                    Grade Submissions
                </a>
                <a href="{{ route('courses.index') }}"
                    class="inline-flex items-center gap-1 text-sm font-medium text-gray-700 border rounded-lg px-3 py-2 hover:bg-gray-50 transition">
                    Post Announcement
                </a>
                <a href="{{ route('gradebook.index') }}"
                    class="inline-flex items-center gap-1 text-sm font-medium text-gray-700 border rounded-lg px-3 py-2 hover:bg-gray-50 transition">
                    View Gradebook
                </a>
            </div>
        </div>

        <div class="grid lg:grid-cols-3 gap-6">

            <div class="bg-white rounded-xl shadow-lg p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-semibold text-gray-800">My Courses</h3>
                    <a href="{{ route('courses.index') }}" class="text-xs text-blue-600 hover:underline font-medium">View all &rarr;</a>
                </div>

                @if($courses->isEmpty())
                    <div class="text-center py-10">
                        <p class="text-gray-500 text-sm mb-4">You haven't created any courses yet.</p>
                        <a href="{{ route('courses.create') }}"
                            class="inline-flex items-center gap-1 bg-gradient-to-r from-green-500 to-blue-500 text-white text-sm font-medium px-4 py-2 rounded-lg shadow hover:opacity-90 transition">
                            + Create your first course
                        </a>
                    </div>
                @else
                    <div class="space-y-3">
                        @foreach($courses as $course)
                            <div class="border rounded-lg overflow-hidden">
                                <div class="p-3">
                                    <span class="text-xs font-semibold text-blue-700 bg-blue-50 px-2 py-0.5 rounded">{{ $course->code }}</span>
                                    <p class="font-medium text-gray-800 mt-2">{{ $course->title }}</p>
                                    <p class="text-xs text-gray-400">{{ $course->term }} {{ $course->school_year }}</p>
                                    <p class="text-xs text-gray-500 mt-2">
                                        {{ $course->students_count }} {{ Str::plural('student', $course->students_count) }}
                                        &middot; {{ $course->lessons_count }} {{ Str::plural('lesson', $course->lessons_count) }}
                                        &middot; {{ $course->assignments_count + $course->quizzes_count }} {{ Str::plural('activity', $course->assignments_count + $course->quizzes_count) }}
                                    </p>
                                    <a href="{{ route('courses.show', $course) }}"
                                        class="inline-block mt-3 text-xs font-semibold bg-green-700 text-white px-3 py-1.5 rounded-lg hover:bg-green-800 transition">
                                        Open Course &rarr;
                                    </a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="bg-white rounded-xl shadow-lg p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-semibold text-gray-800">Today's Schedule</h3>
                    <a href="{{ route('calendar.index') }}" class="text-xs text-blue-600 hover:underline font-medium">View calendar &rarr;</a>
                </div>

                @if($todaysSchedule->isEmpty())
                    <div class="text-center py-10">
                        <p class="text-gray-500 text-sm">No classes scheduled today.</p>
                    </div>
                @else
                    <div class="space-y-2">
                        @foreach($todaysSchedule as $schedule)
                            <a href="{{ route('courses.show', $schedule->course) }}"
                                class="flex items-center justify-between gap-2 border rounded-lg p-3 hover:bg-gray-50 hover:shadow-sm transition text-sm">
                                <span class="min-w-0">
                                    <span class="font-medium text-gray-800 block truncate">{{ $schedule->course->code }} &middot; {{ $schedule->course->title }}</span>
                                    <span class="text-xs text-gray-400">{{ $schedule->timeRangeLabel() ?: 'Time TBA' }}@if($schedule->room) &middot; {{ $schedule->room }} @endif</span>
                                </span>
                                <span class="text-xs font-semibold px-2 py-1 rounded-full shrink-0 {{ $schedule->session_type === 'Laboratory' ? 'bg-orange-100 text-orange-700' : 'bg-blue-100 text-blue-700' }}">
                                    {{ $schedule->session_type === 'Laboratory' ? '🔬 Lab' : '🎓 Lecture' }}
                                </span>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>

            <div id="pending-grading" class="bg-white rounded-xl shadow-lg p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-semibold text-gray-800">Pending Grading</h3>
                    <a href="{{ route('gradebook.index') }}" class="text-xs text-blue-600 hover:underline font-medium">View all &rarr;</a>
                </div>

                @if($pendingItems->isEmpty())
                    <div class="text-center py-10">
                        <p class="text-gray-500 text-sm">Nothing needs grading right now.</p>
                    </div>
                @else
                    <div class="space-y-2">
                        @foreach($pendingItems->take(6) as $item)
                            <a href="{{ $item->url }}"
                                class="flex items-center justify-between gap-2 border rounded-lg p-3 hover:bg-gray-50 hover:shadow-sm transition text-sm">
                                <span class="min-w-0">
                                    <span class="font-medium text-gray-800 block truncate">{{ $item->title }}</span>
                                    <span class="text-xs text-gray-400">{{ $item->code }} &middot; {{ $item->student }}</span>
                                </span>
                                <span class="text-xs font-semibold px-2 py-1 rounded-full shrink-0 {{ $item->badge }}">Grade</span>
                            </a>
                        @endforeach
                    </div>

                    <a href="{{ route('gradebook.index') }}"
                        class="block text-center mt-4 bg-green-700 text-white text-sm font-semibold py-2 rounded-lg hover:bg-green-800 transition">
                        Grade Now &rarr;
                    </a>
                @endif
            </div>

        </div>

        <div class="grid lg:grid-cols-3 gap-6">

            <div class="bg-white rounded-xl shadow-lg p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-semibold text-gray-800">Student Progress</h3>
                    <a href="{{ route('analytics.index') }}" class="text-xs text-blue-600 hover:underline font-medium">View analytics &rarr;</a>
                </div>

                @if($progressSnapshot['averageScore'] === null)
                    <div class="text-center py-10">
                        <p class="text-gray-500 text-sm">No graded work yet — scores will appear here once you start grading.</p>
                    </div>
                @else
                    <div class="grid grid-cols-2 gap-4 mb-4">
                        <div class="border rounded-lg p-4 text-center">
                            <p class="text-2xl font-bold text-gray-800">{{ $progressSnapshot['averageScore'] }}%</p>
                            <p class="text-xs text-gray-500 uppercase tracking-wide mt-1">Average Score</p>
                        </div>
                        <div class="border rounded-lg p-4 text-center">
                            <p class="text-2xl font-bold text-gray-800">{{ $progressSnapshot['gradedThisWeek'] }}</p>
                            <p class="text-xs text-gray-500 uppercase tracking-wide mt-1">Graded This Week</p>
                        </div>
                    </div>
                    <a href="{{ route('analytics.index') }}"
                        class="block text-center bg-gray-50 border text-gray-700 text-sm font-medium py-2 rounded-lg hover:bg-gray-100 transition">
                        See at-risk students &amp; per-course breakdown →
                    </a>
                @endif
            </div>

            <div class="bg-white rounded-xl shadow-lg p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-semibold text-gray-800">Recent Announcements</h3>
                    <a href="{{ route('announce.index') }}" class="text-xs text-blue-600 hover:underline font-medium">View all &rarr;</a>
                </div>

                @if($announcements->isEmpty())
                    <div class="text-center py-10">
                        <p class="text-gray-500 text-sm">No announcements posted yet.</p>
                    </div>
                @else
                    <div class="space-y-2">
                        @foreach($announcements as $announcement)
                            <a href="{{ route('courses.show', $announcement->course) }}"
                                class="block border rounded-lg p-3 hover:bg-gray-50 hover:shadow-sm transition text-sm">
                                <span class="font-medium text-gray-800">{{ $announcement->title }}</span>
                                <span class="block text-xs text-gray-400 mt-0.5">{{ $announcement->course->code }} &middot; {{ $announcement->created_at->diffForHumans() }}</span>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="bg-white rounded-xl shadow-lg p-6">
                <h3 class="text-lg font-semibold text-gray-800 mb-4">Recent Activity</h3>

                @if($notifications->isEmpty())
                    <div class="text-center py-10">
                        <p class="text-gray-500 text-sm">No recent activity.</p>
                    </div>
                @else
                    <div class="space-y-2">
                        @foreach($notifications->take(6) as $notif)
                            <div class="border rounded-lg p-3 text-sm {{ $notif->is_read ? '' : 'bg-blue-50/50 border-blue-100' }}">
                                <span class="font-medium text-gray-800">{{ $notif->title }}</span>
                                <span class="block text-xs text-gray-500 mt-0.5">{{ $notif->message }}</span>
                                <span class="block text-xs text-gray-400 mt-0.5">{{ $notif->created_at->diffForHumans() }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

        </div>

        <div class="bg-white rounded-xl shadow-lg p-6 lg:p-8">
            <h3 class="text-lg font-semibold text-gray-800 mb-4">Upcoming Assignment Due Dates</h3>

            @if($upcomingAssignments->isEmpty())
                <div class="text-center py-10">
                    <p class="text-gray-500 text-sm">No upcoming due dates.</p>
                </div>
            @else
                <div class="space-y-2">
                    @foreach($upcomingAssignments as $assignment)
                        @php
                            $hoursLeft = now()->diffInHours($assignment->due_at, false);
                            $urgency = $hoursLeft <= 24 ? 'bg-red-500' : ($hoursLeft <= 72 ? 'bg-amber-500' : 'bg-gray-300');
                            $urgencyText = $hoursLeft <= 24 ? 'text-red-600' : ($hoursLeft <= 72 ? 'text-amber-600' : 'text-gray-500');
                        @endphp
                        <a href="{{ route('assignments.show', [$assignment->course, $assignment]) }}"
                            class="flex items-center gap-3 border rounded-lg p-3 hover:bg-gray-50 hover:shadow-sm transition text-sm">
                            <span class="w-2 h-2 rounded-full shrink-0 {{ $urgency }}"></span>
                            <span class="flex-1 min-w-0">
                                <span class="font-medium text-gray-800">{{ $assignment->title }}</span>
                                <span class="text-xs text-gray-400 ml-1">{{ $assignment->course->code }}</span>
                            </span>
                            <span class="text-right shrink-0">
                                <span class="block text-gray-700">{{ $assignment->due_at->format('M d, g:i A') }}</span>
                                <span class="block text-xs font-medium {{ $urgencyText }}">{{ $assignment->due_at->diffForHumans() }}</span>
                            </span>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>

    </div>
</x-app-layout>

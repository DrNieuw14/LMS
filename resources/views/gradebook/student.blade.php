<x-app-layout>

    <div class="bg-white rounded-xl shadow-lg p-6 lg:p-8">

        <div class="flex flex-col md:flex-row md:items-start md:justify-between gap-4 mb-6">
            <div>
                <h3 class="text-xl font-bold text-gray-800">My Grades</h3>
                <p class="text-sm text-gray-500 mt-1">Scores for the course you're viewing.</p>
            </div>

            @if($courses->isNotEmpty())
                <div class="flex items-center gap-3 shrink-0">
                    @if($courseAverage !== null)
                        <div class="border rounded-xl p-3 text-center">
                            <p class="text-xl font-bold {{ $courseAverage >= 75 ? 'text-green-600' : 'text-amber-600' }}">{{ $courseAverage }}%</p>
                            <p class="text-xs text-gray-500 uppercase tracking-wide">Course Average</p>
                        </div>
                    @endif

                    <form method="GET" action="{{ route('gradebook.index') }}">
                        <select name="course_id" onchange="this.form.submit()"
                            class="rounded-lg border-gray-300 text-sm focus:ring-green-500 focus:border-green-500">
                            @foreach($courses as $c)
                                <option value="{{ $c->id }}" {{ $course && $course->id === $c->id ? 'selected' : '' }}>
                                    {{ $c->code }} &mdash; {{ $c->title }}
                                </option>
                            @endforeach
                        </select>
                    </form>
                </div>
            @endif
        </div>

        @if($courses->isEmpty())
            <p class="text-gray-500 text-sm">You are not enrolled in any courses yet.</p>
        @elseif(!$course)
            <p class="text-gray-500 text-sm">Select a course above to view your grades.</p>
        @elseif($activities->isEmpty())
            <p class="text-gray-500 text-sm">No activities in {{ $course->code }} yet.</p>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm border-collapse">
                    <thead>
                        <tr class="text-left text-xs font-bold text-gray-400 uppercase border-b">
                            <th class="py-2 pr-4">Activity</th>
                            <th class="py-2 pr-4">Type</th>
                            <th class="py-2 pr-4">Score</th>
                            <th class="py-2 pr-4">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($activities as $activity)
                            <tr class="border-b hover:bg-gray-50">
                                <td class="py-2 pr-4">
                                    <p class="font-medium text-gray-800">{{ $activity->title }}</p>
                                    @if($activity->feedback)
                                        <p class="text-xs text-gray-400">&ldquo;{{ $activity->feedback }}&rdquo;</p>
                                    @endif
                                </td>
                                <td class="py-2 pr-4">
                                    <span class="text-xs font-semibold px-2 py-0.5 rounded-full {{ $activity->badge }}">{{ $activity->type }}</span>
                                </td>
                                <td class="py-2 pr-4">
                                    @if($activity->status === 'missing')
                                        <span class="text-gray-300">&mdash;</span>
                                    @elseif($activity->status === 'pending')
                                        <span class="text-xs text-amber-600">Pending</span>
                                    @else
                                        <span class="font-semibold {{ $activity->autoScored ? 'text-red-600' : (($activity->max > 0 ? ($activity->score / $activity->max) * 100 : 0) >= 75 ? 'text-green-600' : 'text-amber-600') }}">
                                            {{ rtrim(rtrim(number_format($activity->score, 2), '0'), '.') }}/{{ rtrim(rtrim(number_format($activity->max, 2), '0'), '.') }}
                                        </span>
                                    @endif
                                </td>
                                <td class="py-2 pr-4">
                                    @if($activity->status === 'missing')
                                        <span class="text-xs font-semibold px-2 py-0.5 rounded-full bg-red-100 text-red-700">Missing</span>
                                    @elseif($activity->status === 'pending')
                                        <span class="text-xs font-semibold px-2 py-0.5 rounded-full bg-amber-100 text-amber-700">Pending</span>
                                    @elseif($activity->autoScored)
                                        <span class="text-xs font-semibold px-2 py-0.5 rounded-full bg-red-100 text-red-700">⏰ Missed Deadline</span>
                                    @else
                                        <span class="text-xs font-semibold px-2 py-0.5 rounded-full bg-green-100 text-green-700">Graded</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

    </div>

    @if($recentGrades->isNotEmpty())
        <div class="bg-white rounded-xl shadow-lg p-6 lg:p-8 mt-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4">Recent Grades — All Courses</h3>

            <div class="space-y-2">
                @foreach($recentGrades as $grade)
                    <div class="flex items-center gap-3 border rounded-lg p-3">
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-medium text-gray-800 truncate">{{ $grade->title }}</p>
                            <p class="text-xs text-gray-400">
                                {{ $grade->course->code }}
                                @if($grade->graded_at)
                                    &middot; {{ $grade->graded_at->format('M d, Y') }}
                                @endif
                            </p>
                        </div>

                        <span class="text-sm font-semibold {{ $grade->autoScored ? 'text-red-600' : (($grade->max > 0 ? ($grade->score / $grade->max) * 100 : 0) >= 75 ? 'text-green-600' : 'text-amber-600') }} shrink-0">
                            {{ rtrim(rtrim(number_format($grade->score, 2), '0'), '.') }}/{{ rtrim(rtrim(number_format($grade->max, 2), '0'), '.') }}
                        </span>

                        <span class="text-xs font-semibold px-2 py-0.5 rounded-full shrink-0 {{ $grade->badge }}">{{ $grade->type }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

</x-app-layout>

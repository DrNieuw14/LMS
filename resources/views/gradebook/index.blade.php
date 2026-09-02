<x-app-layout>

    <div class="bg-white rounded-xl shadow-lg p-6 lg:p-8">

        <div class="flex flex-col md:flex-row md:items-start md:justify-between gap-4 mb-6">
            <div>
                <h3 class="text-xl font-bold text-gray-800">Gradebook</h3>
                <p class="text-sm text-gray-500 mt-1">
                    @if(auth()->user()->isAdmin())
                        Scores for every course on the platform.
                    @else
                        Scores across every course you teach.
                    @endif
                </p>
            </div>

            @if($courses->isNotEmpty())
                <form method="GET" action="{{ route('gradebook.index') }}">
                    <select name="course_id" onchange="this.form.submit()"
                        class="rounded-lg border-gray-300 text-sm focus:ring-green-500 focus:border-green-500">
                        @foreach($courses as $c)
                            <option value="{{ $c->id }}" {{ $course && $course->id === $c->id ? 'selected' : '' }}>
                                {{ $c->code }} &mdash; {{ $c->title }}@if(auth()->user()->isAdmin()) ({{ $c->faculty->name }})@endif
                            </option>
                        @endforeach
                    </select>
                </form>
            @endif
        </div>

        @if($courses->isEmpty())
            <p class="text-gray-500 text-sm">
                @if(auth()->user()->isAdmin())
                    No courses exist yet.
                @else
                    You haven't created any courses yet.
                @endif
            </p>
        @elseif(!$course)
            <p class="text-gray-500 text-sm">Select a course above to view its gradebook.</p>
        @elseif($course->students->isEmpty())
            <p class="text-gray-500 text-sm">No students enrolled in {{ $course->code }} yet.</p>
        @elseif($course->assignments->isEmpty() && $course->quizzes->isEmpty())
            <p class="text-gray-500 text-sm">No activities to grade in {{ $course->code }} yet.</p>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm border-collapse">
                    <thead>
                        <tr class="text-left text-xs font-bold text-gray-400 uppercase border-b">
                            <th class="py-2 pr-4 sticky left-0 bg-white">Student</th>
                            @foreach($course->assignments as $assignment)
                                <th class="py-2 px-3 whitespace-nowrap">{{ $assignment->title }}</th>
                            @endforeach
                            @foreach($course->quizzes as $quiz)
                                <th class="py-2 px-3 whitespace-nowrap">{{ $quiz->title }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($course->students as $student)
                            <tr class="border-b hover:bg-gray-50">
                                <td class="py-2 pr-4 font-medium sticky left-0 bg-white">{{ $student->name }}</td>

                                @foreach($course->assignments as $assignment)
                                    @php $submission = $assignment->submissions->firstWhere('student_id', $student->id); @endphp
                                    <td class="py-2 px-3 text-center">
                                        @if(!$submission)
                                            <span class="text-gray-300">&mdash;</span>
                                        @elseif(is_null($submission->score))
                                            <span class="text-xs text-amber-600">Pending</span>
                                        @else
                                            {{ rtrim(rtrim(number_format((float) $submission->score, 2), '0'), '.') }}/{{ rtrim(rtrim(number_format((float) $assignment->max_score, 2), '0'), '.') }}
                                        @endif
                                    </td>
                                @endforeach

                                @foreach($course->quizzes as $quiz)
                                    @php $bestAttempt = $quiz->attempts->where('student_id', $student->id)->sortByDesc('score')->first(); @endphp
                                    <td class="py-2 px-3 text-center">
                                        @if(!$bestAttempt)
                                            <span class="text-gray-300">&mdash;</span>
                                        @elseif($bestAttempt->needs_manual_grading)
                                            <span class="text-xs text-amber-600">Pending</span>
                                        @else
                                            {{ rtrim(rtrim(number_format((float) $bestAttempt->score, 2), '0'), '.') }}/{{ rtrim(rtrim(number_format((float) $bestAttempt->max_possible_score, 2), '0'), '.') }}
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

    </div>
</x-app-layout>

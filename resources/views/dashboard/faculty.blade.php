<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Faculty Dashboard
        </h2>
    </x-slot>

    <div class="space-y-6">

        <div class="bg-white rounded-xl shadow-lg p-6 lg:p-8">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold text-gray-800">My Courses</h3>
                <a href="{{ route('courses.create') }}" class="text-sm text-blue-600 hover:underline">+ New Course</a>
            </div>

            @if($courses->isEmpty())
                <p class="text-gray-500 text-sm">You haven't created any courses yet.</p>
            @else
                <div class="grid md:grid-cols-2 gap-4">
                    @foreach($courses as $course)
                        <a href="{{ route('courses.show', $course) }}" class="border rounded-lg p-4 hover:bg-gray-50">
                            <p class="font-medium text-gray-800">{{ $course->code }} — {{ $course->title }}</p>
                            <p class="text-xs text-gray-400">{{ $course->term }} {{ $course->school_year }} · {{ $course->students_count }} students</p>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="bg-white rounded-xl shadow-lg p-6 lg:p-8">
            <h3 class="text-lg font-semibold text-gray-800 mb-4">
                Pending Grading ({{ $ungradedSubmissions->count() + $pendingQuizAttempts->count() }})
            </h3>

            @if($ungradedSubmissions->isEmpty() && $pendingQuizAttempts->isEmpty())
                <p class="text-gray-500 text-sm">Nothing needs grading right now.</p>
            @else
                <div class="space-y-2">
                    @foreach($ungradedSubmissions as $submission)
                        <a href="{{ route('assignments.show', [$submission->assignment->course, $submission->assignment]) }}"
                            class="block border rounded-lg p-3 hover:bg-gray-50 text-sm">
                            <span class="font-medium">{{ $submission->student->name }}</span>
                            submitted <span class="font-medium">{{ $submission->assignment->title }}</span>
                            <span class="text-xs text-gray-400">({{ $submission->assignment->course->code }})</span>
                        </a>
                    @endforeach

                    @foreach($pendingQuizAttempts as $attempt)
                        <a href="{{ route('quizzes.show', [$attempt->quiz->course, $attempt->quiz]) }}"
                            class="block border rounded-lg p-3 hover:bg-gray-50 text-sm">
                            <span class="font-medium">{{ $attempt->student->name }}</span>
                            took <span class="font-medium">{{ $attempt->quiz->title }}</span>
                            <span class="text-xs text-gray-400">({{ $attempt->quiz->course->code }})</span>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="bg-white rounded-xl shadow-lg p-6 lg:p-8">
            <h3 class="text-lg font-semibold text-gray-800 mb-4">Upcoming Assignment Due Dates</h3>

            @if($upcomingAssignments->isEmpty())
                <p class="text-gray-500 text-sm">No upcoming due dates.</p>
            @else
                <div class="space-y-2">
                    @foreach($upcomingAssignments as $assignment)
                        <a href="{{ route('assignments.show', [$assignment->course, $assignment]) }}" class="flex justify-between border rounded-lg p-3 hover:bg-gray-50 text-sm">
                            <span>{{ $assignment->title }} <span class="text-xs text-gray-400">({{ $assignment->course->code }})</span></span>
                            <span class="text-gray-500">{{ $assignment->due_at->format('M d, g:i A') }}</span>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>

    </div>
</x-app-layout>

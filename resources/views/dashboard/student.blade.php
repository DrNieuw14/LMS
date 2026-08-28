<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Student Dashboard
        </h2>
    </x-slot>

    <div class="space-y-6">

        <div class="bg-white rounded-xl shadow-lg p-6 lg:p-8">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold text-gray-800">My Courses</h3>
                <a href="{{ route('courses.join') }}" class="text-sm text-blue-600 hover:underline">🔑 Join a Course</a>
            </div>

            @if($courses->isEmpty())
                <p class="text-gray-500 text-sm">You are not enrolled in any courses yet. Ask your instructor for a class code, or contact your registrar.</p>
            @else
                <div class="grid md:grid-cols-2 gap-4">
                    @foreach($courses as $course)
                        <a href="{{ route('courses.show', $course) }}" class="border rounded-lg p-4 hover:bg-gray-50">
                            <p class="font-medium text-gray-800">{{ $course->code }} — {{ $course->title }}</p>
                            <p class="text-xs text-gray-400">{{ $course->faculty->name }} · {{ $course->term }} {{ $course->school_year }}</p>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="bg-white rounded-xl shadow-lg p-6 lg:p-8">
            <h3 class="text-lg font-semibold text-gray-800 mb-4">Upcoming Deadlines</h3>

            @if($upcomingAssignments->isEmpty() && $openQuizzes->isEmpty())
                <p class="text-gray-500 text-sm">Nothing due right now.</p>
            @else
                <div class="space-y-2">
                    @foreach($upcomingAssignments as $assignment)
                        <a href="{{ route('assignments.show', [$assignment->course, $assignment]) }}" class="flex justify-between border rounded-lg p-3 hover:bg-gray-50 text-sm">
                            <span>📝 {{ $assignment->title }} <span class="text-xs text-gray-400">({{ $assignment->course->code }})</span></span>
                            <span class="text-gray-500">{{ $assignment->due_at->format('M d, g:i A') }}</span>
                        </a>
                    @endforeach

                    @foreach($openQuizzes as $quiz)
                        <a href="{{ route('quiz-attempts.take', [$quiz->course, $quiz]) }}" class="flex justify-between border rounded-lg p-3 hover:bg-gray-50 text-sm">
                            <span>🧠 {{ $quiz->title }} <span class="text-xs text-gray-400">({{ $quiz->course->code }})</span></span>
                            <span class="text-gray-500">Open now</span>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="bg-white rounded-xl shadow-lg p-6 lg:p-8">
            <h3 class="text-lg font-semibold text-gray-800 mb-4">Recent Grades</h3>

            @if($recentGrades->isEmpty())
                <p class="text-gray-500 text-sm">No graded work yet.</p>
            @else
                <div class="space-y-2">
                    @foreach($recentGrades as $submission)
                        <div class="flex justify-between border rounded-lg p-3 text-sm">
                            <span>{{ $submission->assignment->title }} <span class="text-xs text-gray-400">({{ $submission->assignment->course->code }})</span></span>
                            <span class="font-semibold text-green-700">{{ $submission->score }} / {{ $submission->assignment->max_score }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

    </div>
</x-app-layout>

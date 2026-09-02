<x-app-layout>
    <x-slot name="header">
        <div>
            <a href="{{ route('quizzes.show', [$course, $quiz]) }}" class="text-sm text-blue-600 hover:text-blue-800 hover:underline">
                ← Back to {{ $quiz->typeMeta()['label'] }}
            </a>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight mt-1">
                {{ $quiz->typeMeta()['icon'] }} {{ $quiz->title }}
            </h2>
            <p class="text-sm text-gray-500">
                {{ $quiz->typeMeta()['label'] }} · {{ $course->code }} · Preview
                @if($quiz->time_limit_minutes) · Time limit: {{ $quiz->time_limit_minutes }} min @endif
            </p>
        </div>
    </x-slot>

    <div class="bg-white rounded-xl shadow-lg p-6 lg:p-8 max-w-3xl">

        <div class="mb-6 p-3 bg-blue-50 border border-blue-200 rounded-lg text-sm text-blue-800">
            @if($quiz->status === 'draft')
                🔍 Review before publishing — this is how students will see it. Nothing here can be submitted or saved.
            @else
                🔍 Preview Mode — this is how students will see it. Nothing here can be submitted or saved.
            @endif
        </div>

        @if($quiz->description)
            <p class="text-gray-600 mb-6">{{ $quiz->description }}</p>
        @endif

        @php($number = 0)
        @foreach($groupedQuestions as $section)
            <div class="mb-2 mt-6 first:mt-0">
                <p class="text-xs font-semibold text-gray-500 uppercase tracking-wide">{{ $section['intro'] }}</p>
            </div>

            @foreach($section['questions'] as $question)
                @php($number++)
                <div class="border rounded-lg p-4 mb-4 opacity-90">
                    @include('quiz_attempts.partials.question', ['question' => $question, 'number' => $number, 'quiz' => $quiz, 'readonly' => true])
                </div>
            @endforeach
        @endforeach

        <div class="flex gap-3">
            <a href="{{ route('quizzes.show', [$course, $quiz]) }}"
                class="inline-block border px-6 py-2 rounded-lg text-gray-600 hover:bg-gray-50">
                {{ $quiz->status === 'draft' ? '← Back (not ready yet)' : 'Exit Preview' }}
            </a>

            @if($quiz->status === 'draft')
                <form method="POST" action="{{ route('quizzes.publish', [$course, $quiz]) }}">
                    @csrf
                    <button type="submit" class="bg-gradient-to-r from-green-500 to-blue-500 text-white px-6 py-2 rounded-lg shadow hover:opacity-90">
                        ✅ Confirm &amp; Publish
                    </button>
                </form>
            @endif
        </div>

    </div>
</x-app-layout>

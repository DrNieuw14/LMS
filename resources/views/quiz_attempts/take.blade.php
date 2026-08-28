<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ $quiz->title }}
        </h2>
        <p class="text-sm text-gray-500">
            {{ $course->code }} · Attempt {{ $attempt->attempt_number }} of {{ $quiz->max_attempts }}
            @if($quiz->time_limit_minutes) · Time limit: {{ $quiz->time_limit_minutes }} min @endif
        </p>
    </x-slot>

    <div class="bg-white rounded-xl shadow-lg p-6 lg:p-8 max-w-3xl">

        @if($quiz->description)
            <p class="text-gray-600 mb-6">{{ $quiz->description }}</p>
        @endif

        <form method="POST" action="{{ route('quiz-attempts.submit', [$course, $quiz, $attempt]) }}"
            onsubmit="return lmsConfirm(event, 'Submit your answers? You cannot change them after submitting.')">
            @csrf

            @foreach($quiz->questions as $i => $question)
                <div class="border rounded-lg p-4 mb-4">
                    <p class="font-medium text-gray-800 mb-3">
                        {{ $i + 1 }}. {{ $question->question_text }}
                        <span class="text-xs text-gray-400 font-normal">({{ $question->points }} pts)</span>
                    </p>

                    @if($question->type === 'multiple_choice' || $question->type === 'true_false')
                        <div class="space-y-2">
                            @foreach($question->options as $option)
                                <label class="flex items-center gap-2 text-sm">
                                    <input type="radio" name="answers[{{ $question->id }}]" value="{{ $option->id }}">
                                    {{ $option->option_text }}
                                </label>
                            @endforeach
                        </div>
                    @else
                        <textarea name="answers[{{ $question->id }}]" rows="{{ $question->type === 'essay' ? 5 : 2 }}"
                            class="border-gray-300 rounded-md shadow-sm block w-full text-sm"
                            placeholder="{{ $question->type === 'essay' ? 'Write your essay answer...' : 'Your answer...' }}"></textarea>
                    @endif
                </div>
            @endforeach

            <button type="submit" class="bg-gradient-to-r from-green-500 to-blue-500 text-white px-6 py-2 rounded-lg shadow hover:opacity-90">
                Submit Quiz
            </button>
        </form>

    </div>
</x-app-layout>

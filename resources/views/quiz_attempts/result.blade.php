<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ $quiz->title }} — Result
        </h2>
        <p class="text-sm text-gray-500">
            {{ $course->code }} · Attempt {{ $attempt->attempt_number }} · {{ $attempt->student->name }}
        </p>
    </x-slot>

    <div class="bg-white rounded-xl shadow-lg p-6 lg:p-8 max-w-3xl">

        @if(session('status'))
            <div class="mb-4 p-3 bg-yellow-100 text-yellow-800 rounded-lg text-sm">
                {{ session('status') }}
            </div>
        @endif

        <div class="mb-6 p-4 rounded-lg {{ $attempt->needs_manual_grading ? 'bg-yellow-50 border border-yellow-200' : 'bg-green-50 border border-green-200' }}">
            @if($attempt->needs_manual_grading)
                <p class="font-semibold text-yellow-800">⏳ Pending manual grading</p>
                <p class="text-sm text-yellow-700">Some answers still need to be reviewed by your instructor.</p>
            @else
                <p class="font-semibold text-green-800 text-lg">
                    Score: {{ $attempt->score }} / {{ $attempt->max_possible_score }}
                    ({{ $attempt->max_possible_score > 0 ? round(($attempt->score / $attempt->max_possible_score) * 100) : 0 }}%)
                </p>
            @endif
        </div>

        <div class="space-y-3">
            @foreach($attempt->answers as $answer)
                <div class="border rounded-lg p-4">
                    <p class="font-medium text-gray-800">{{ $answer->question->question_text }}</p>

                    @if($answer->question->isObjective())
                        <p class="text-sm mt-1 {{ $answer->is_correct ? 'text-green-700' : 'text-red-600' }}">
                            Your answer: {{ $answer->selectedOption->option_text ?? '(no answer)' }}
                            {{ $answer->is_correct ? '✓' : '✗' }}
                        </p>
                    @else
                        <p class="text-sm text-gray-600 mt-1 whitespace-pre-line">{{ $answer->answer_text ?: '(no answer)' }}</p>
                    @endif

                    <p class="text-xs text-gray-400 mt-2">
                        @if(is_null($answer->points_awarded))
                            Pending review
                        @else
                            {{ $answer->points_awarded }} / {{ $answer->question->points }} pts
                        @endif
                    </p>
                </div>
            @endforeach
        </div>

    </div>
</x-app-layout>

<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ $quiz->typeMeta()['icon'] }} {{ $quiz->title }}
        </h2>
        <p class="text-sm text-gray-500">
            {{ $quiz->typeMeta()['label'] }} · {{ $course->code }} · Attempt {{ $attempt->attempt_number }} of {{ $quiz->max_attempts }}
            @if($quiz->time_limit_minutes) · Time limit: {{ $quiz->time_limit_minutes }} min @endif
        </p>
    </x-slot>

    <div class="bg-white rounded-xl shadow-lg p-6 lg:p-8 max-w-3xl">

        @if($quiz->description)
            <p class="text-gray-600 mb-6">{{ $quiz->description }}</p>
        @endif

        <form method="POST" action="{{ route('quiz-attempts.submit', [$course, $quiz, $attempt]) }}"
            onsubmit="return lmsConfirm(event, 'Submit your answers? You cannot change them after submitting.')"
            @if($quiz->one_question_per_page)
                x-data="{ step: 0, total: {{ $questions->count() }} }"
            @endif>
            @csrf

            @if($quiz->one_question_per_page)
                <div class="mb-4">
                    <div class="flex justify-between text-xs text-gray-500 mb-1">
                        <span>Question <span x-text="step + 1"></span> of {{ $questions->count() }}</span>
                        <span x-text="Math.round(((step + 1) / total) * 100) + '%'"></span>
                    </div>
                    <div class="h-1.5 bg-gray-100 rounded-full overflow-hidden">
                        <div class="h-full bg-gradient-to-r from-green-500 to-blue-500" :style="'width: ' + (((step + 1) / total) * 100) + '%'"></div>
                    </div>
                </div>

                @foreach($questions as $i => $question)
                    <div :class="step === {{ $i }} ? '' : 'hidden'" class="border rounded-lg p-4 mb-4">
                        <p class="text-xs font-semibold text-gray-500 uppercase tracking-wide mb-2">
                            {{ \App\Models\QuizQuestion::SECTION_INTRO[$question->type] ?? '' }}
                        </p>
                        @include('quiz_attempts.partials.question', ['question' => $question, 'number' => $i + 1, 'quiz' => $quiz])
                    </div>
                @endforeach

                <div class="flex justify-between items-center">
                    @if($quiz->allow_backtracking)
                        <button type="button" x-show="step > 0" @click="step--"
                            class="border px-4 py-2 rounded-lg text-gray-600 hover:bg-gray-50">← Previous</button>
                        <span x-show="step === 0"></span>
                    @else
                        <span></span>
                    @endif

                    <button type="button" x-show="step < total - 1" @click="step++"
                        class="bg-gradient-to-r from-green-500 to-blue-500 text-white px-6 py-2 rounded-lg shadow hover:opacity-90">
                        Next →
                    </button>

                    <button type="submit" x-show="step === total - 1"
                        class="bg-gradient-to-r from-green-500 to-blue-500 text-white px-6 py-2 rounded-lg shadow hover:opacity-90">
                        Submit {{ $quiz->typeMeta()['label'] }}
                    </button>
                </div>
            @else
                @php($number = 0)
                @foreach($groupedQuestions as $section)
                    <div class="mb-2 mt-6 first:mt-0">
                        <p class="text-xs font-semibold text-gray-500 uppercase tracking-wide">{{ $section['intro'] }}</p>
                    </div>

                    @foreach($section['questions'] as $question)
                        @php($number++)
                        <div class="border rounded-lg p-4 mb-4">
                            @include('quiz_attempts.partials.question', ['question' => $question, 'number' => $number, 'quiz' => $quiz])
                        </div>
                    @endforeach
                @endforeach

                <button type="submit" class="bg-gradient-to-r from-green-500 to-blue-500 text-white px-6 py-2 rounded-lg shadow hover:opacity-90">
                    Submit {{ $quiz->typeMeta()['label'] }}
                </button>
            @endif
        </form>

    </div>
</x-app-layout>

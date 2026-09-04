<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ $quiz->typeMeta()['icon'] }} {{ $quiz->title }} — Result
        </h2>
        <p class="text-sm text-gray-500">
            {{ $course->code }} · Attempt {{ $attempt->attempt_number }} · {{ $attempt->student->name }}
        </p>
    </x-slot>

    @unless($isFaculty)
        <x-flow-stepper :steps="[
            ['key' => 'hub', 'icon' => '📋', 'label' => 'My Activities'],
            ['key' => 'find', 'icon' => '🔍', 'label' => 'Find'],
            ['key' => 'submit', 'icon' => '📤', 'label' => 'Submit'],
            ['key' => 'track', 'icon' => '⏳', 'label' => 'Track'],
            ['key' => 'grade', 'icon' => '🏆', 'label' => 'Receive Grade'],
        ]" :current="$attempt->needs_manual_grading ? 'track' : 'grade'" class="max-w-3xl mb-6" />
    @endunless

    <div class="bg-white rounded-xl shadow-lg p-6 lg:p-8 max-w-3xl">

        @if(session('status'))
            <div class="mb-4 p-3 bg-yellow-100 text-yellow-800 rounded-lg text-sm">
                {{ session('status') }}
            </div>
        @endif

        @if($attempt->is_auto_submitted)
            <div class="mb-4 p-3 rounded-lg bg-red-50 border border-red-200">
                <p class="font-semibold text-red-700 text-sm">⏰ Missed Deadline</p>
                <p class="text-xs text-red-600">This attempt was automatically submitted because the deadline passed{{ $attempt->answers->isEmpty() || $attempt->answers->every(fn ($a) => is_null($a->answer_text) && is_null($a->selected_option_id)) ? ' — no answers were recorded' : '' }}.</p>
            </div>
        @endif

        @if(! $isFaculty && ! $quiz->show_results)
            <div class="mb-6 p-4 rounded-lg bg-blue-50 border border-blue-200">
                <p class="font-semibold text-blue-800">✅ Submitted</p>
                <p class="text-sm text-blue-700">Your answers were recorded. Your instructor will share your results.</p>
            </div>
        @else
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
        @endif

        @if($isFaculty || ($quiz->show_results && $quiz->show_correct_answers))
        <div class="space-y-3">
            @foreach($attempt->answers as $answer)
                @php($question = $answer->question)
                <div class="border rounded-lg p-4">
                    <p class="font-medium text-gray-800">{{ $question->question_text }}</p>

                    @if($question->isSingleSelect())
                        <p class="text-sm mt-1 {{ $answer->is_correct ? 'text-green-700' : 'text-red-600' }}">
                            Your answer: {{ $answer->selectedOption->option_text ?? '(no answer)' }}
                            {{ $answer->is_correct ? '✓' : '✗' }}
                        </p>
                    @elseif($question->isMultiSelect())
                        <ul class="text-sm mt-1 space-y-0.5">
                            @foreach($question->options as $option)
                                @php($selection = $answer->selections->firstWhere('quiz_question_option_id', $option->id))
                                <li class="{{ $option->is_correct ? 'text-green-700' : ($selection ? 'text-red-600' : 'text-gray-400') }}">
                                    {{ $selection ? '☑' : '☐' }} {{ $option->option_text }}
                                    @if($option->is_correct) <span class="text-xs">(correct)</span> @endif
                                </li>
                            @endforeach
                        </ul>
                        <p class="text-xs mt-1 {{ $answer->is_correct ? 'text-green-700' : 'text-red-600' }}">
                            {{ $answer->is_correct ? 'All correct ✓' : 'Not fully correct ✗' }}
                        </p>
                    @elseif($question->isMatching())
                        <ul class="text-sm mt-1 space-y-0.5">
                            @foreach($question->options as $option)
                                @php($selection = $answer->selections->firstWhere('quiz_question_option_id', $option->id))
                                <li class="{{ $selection?->is_correct ? 'text-green-700' : 'text-red-600' }}">
                                    {{ $option->option_text }} → {{ $selection->response_text ?: '(no answer)' }}
                                    {{ $selection?->is_correct ? '✓' : '✗ (correct: '.$option->match_text.')' }}
                                </li>
                            @endforeach
                        </ul>
                    @elseif($question->isNumerical() || $question->isFillBlank())
                        <p class="text-sm mt-1 {{ $answer->is_correct ? 'text-green-700' : 'text-red-600' }}">
                            Your answer: {{ $answer->answer_text ?: '(no answer)' }}
                            {{ $answer->is_correct ? '✓' : '✗' }}
                        </p>
                        @if(! $answer->is_correct && $question->isNumerical())
                            <p class="text-xs text-gray-400">Correct answer: {{ $question->correct_answer }}</p>
                        @elseif(! $answer->is_correct && $question->isFillBlank())
                            <p class="text-xs text-gray-400">Accepted: {{ implode(', ', $question->accepted_answers ?? []) }}</p>
                        @endif
                    @else
                        <p class="text-sm text-gray-600 mt-1 whitespace-pre-line">{{ $answer->answer_text ?: '(no answer)' }}</p>
                    @endif

                    <p class="text-xs text-gray-400 mt-2">
                        @if(is_null($answer->points_awarded))
                            Pending review
                        @else
                            {{ $answer->points_awarded }} / {{ $quiz->pointsFor($question) }} pts
                        @endif
                    </p>
                </div>
            @endforeach
        </div>
        @endif

    </div>
</x-app-layout>

@php
    $existingAnswers = $myResponse?->answers->keyBy('survey_question_id');
@endphp

<x-app-layout>
    <x-slot name="header">
        <a href="{{ route('courses.show', $course) }}" class="text-sm text-blue-600 hover:text-blue-800 hover:underline">
            ← Back to Course
        </a>
    </x-slot>

    <x-flow-stepper :steps="[
        ['key' => 'hub', 'icon' => '📋', 'label' => 'My Activities'],
        ['key' => 'find', 'icon' => '🔍', 'label' => 'Find'],
        ['key' => 'submit', 'icon' => '📤', 'label' => 'Submit'],
        ['key' => 'track', 'icon' => '⏳', 'label' => 'Track'],
        ['key' => 'grade', 'icon' => '🏆', 'label' => 'Receive Grade'],
    ]" :current="$myResponse ? 'grade' : 'submit'" class="mb-6" />

    <div class="max-w-3xl mx-auto space-y-6">

        @if(session('status'))
            <div class="p-3 bg-green-100 text-green-800 rounded-lg text-sm">{{ session('status') }}</div>
        @endif
        @if($errors->any())
            <div class="p-3 bg-red-100 text-red-800 rounded-lg text-sm">{{ $errors->first() }}</div>
        @endif

        <div class="bg-white rounded-xl shadow-lg p-6">
            <div class="flex items-center gap-3 mb-2">
                <span class="w-11 h-11 rounded-full bg-purple-50 flex items-center justify-center text-xl shrink-0">📊</span>
                <div>
                    <h3 class="text-xl font-bold text-gray-800">{{ $assignment->title }}</h3>
                    <p class="text-sm text-gray-500">{{ $course->code }} &ndash; {{ $course->title }}</p>
                </div>
            </div>
            @if($assignment->description)
                <p class="text-gray-700 mt-3">{{ $assignment->description }}</p>
            @endif
            <p class="text-xs text-gray-400 mt-3">Open until {{ $assignment->due_at->format('M d, Y g:i A') }}</p>
        </div>

        @if($myResponse)
            <div class="bg-green-50 border border-green-200 rounded-xl p-4 text-sm text-green-800">
                ✅ You already responded on {{ $myResponse->submitted_at->format('M d, Y g:i A') }}.
                @if($isOpen) You can update your response below until the survey closes. @endif
            </div>
        @endif

        @if($isOpen)
            @php
                $initialAnswers = [];
                foreach ($questions as $question) {
                    $existing = $existingAnswers?->get($question->id);
                    $initialAnswers[$question->id] = $question->allow_multiple
                        ? ($existing?->selected_options ?? [])
                        : ($existing?->answer_text ?? '');
                }
            @endphp

            <form method="POST" action="{{ route('survey.respond', [$course, $assignment]) }}" class="space-y-6"
                x-data="{
                    answers: @js($initialAnswers),
                    total: {{ $questions->count() }},
                    filled() {
                        return Object.values(this.answers).filter(v => Array.isArray(v) ? v.length > 0 : v !== '' && v !== null).length;
                    },
                }">
                @csrf

                @if($assignment->show_progress_bar)
                    <div class="bg-white rounded-xl shadow-lg p-4">
                        <div class="flex justify-between text-xs text-gray-500 mb-1">
                            <span>Progress</span>
                            <span x-text="filled() + ' / ' + total"></span>
                        </div>
                        <div class="h-2 bg-gray-100 rounded-full overflow-hidden">
                            <div class="h-full bg-gradient-to-r from-green-500 to-blue-500 transition-all" :style="'width:' + Math.round((filled() / total) * 100) + '%'"></div>
                        </div>
                    </div>
                @endif

                @foreach($questions as $question)
                    <div class="bg-white rounded-xl shadow-lg p-6">
                        <p class="font-medium text-gray-800 mb-3">
                            {{ $question->question_text }}
                            @if($question->required) <span class="text-red-500">*</span> @endif
                        </p>

                        @if($question->type === 'rating_scale')
                            <div class="flex gap-2">
                                @foreach($question->choices() as $choice)
                                    <label class="flex-1 text-center border rounded-lg py-3 cursor-pointer"
                                        :class="answers[{{ $question->id }}] == '{{ $choice }}' ? 'border-indigo-500 bg-indigo-50 font-semibold text-indigo-700' : 'border-gray-200 text-gray-600'">
                                        <input type="radio" name="answers[{{ $question->id }}]" value="{{ $choice }}" x-model="answers[{{ $question->id }}]" class="hidden">
                                        {{ $choice }}
                                    </label>
                                @endforeach
                            </div>

                        @elseif($question->type === 'likert_scale')
                            <div class="grid grid-cols-1 sm:grid-cols-5 gap-2">
                                @foreach($question->choices() as $choice)
                                    <label class="text-center border rounded-lg py-2 px-1 text-xs cursor-pointer"
                                        :class="answers[{{ $question->id }}] == '{{ $choice }}' ? 'border-indigo-500 bg-indigo-50 font-semibold text-indigo-700' : 'border-gray-200 text-gray-600'">
                                        <input type="radio" name="answers[{{ $question->id }}]" value="{{ $choice }}" x-model="answers[{{ $question->id }}]" class="hidden">
                                        {{ $choice }}
                                    </label>
                                @endforeach
                            </div>

                        @elseif($question->type === 'multiple_choice')
                            <div class="space-y-2">
                                @foreach($question->choices() as $choice)
                                    <label class="flex items-center gap-2 border rounded-lg p-2 cursor-pointer">
                                        @if($question->allow_multiple)
                                            <input type="checkbox" name="answers[{{ $question->id }}][]" value="{{ $choice }}" x-model="answers[{{ $question->id }}]">
                                        @else
                                            <input type="radio" name="answers[{{ $question->id }}]" value="{{ $choice }}" x-model="answers[{{ $question->id }}]">
                                        @endif
                                        <span class="text-sm text-gray-700">{{ $choice }}</span>
                                    </label>
                                @endforeach
                            </div>

                        @else
                            <textarea name="answers[{{ $question->id }}]" x-model="answers[{{ $question->id }}]" rows="3" placeholder="Type your answer..."
                                class="border-gray-300 rounded-md shadow-sm block w-full text-sm"></textarea>
                        @endif
                    </div>
                @endforeach

                <div class="flex justify-end">
                    <button type="submit" class="bg-gradient-to-r from-green-500 to-blue-500 text-white px-6 py-2.5 rounded-lg shadow hover:opacity-90 text-sm font-medium">
                        {{ $myResponse ? '➤ Update Response' : '➤ Submit Response' }}
                    </button>
                </div>
            </form>
        @else
            <div class="bg-gray-50 border rounded-xl p-6 text-center text-gray-500 text-sm">
                This survey is closed.
            </div>
        @endif

    </div>
</x-app-layout>

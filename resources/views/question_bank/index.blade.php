<x-app-layout>

    <div class="bg-white rounded-xl shadow-lg p-6 lg:p-8">

        <div class="flex flex-col md:flex-row md:items-start md:justify-between gap-4 mb-6">
            <div>
                <h3 class="text-xl font-bold text-gray-800">Question Bank — {{ $course->code }}</h3>
                <p class="text-sm text-gray-500 mt-1">Reusable questions you can pull into any quiz for this course.</p>
            </div>

            <a href="{{ route('question-bank.create', $course) }}"
                class="shrink-0 bg-gradient-to-r from-green-500 to-blue-500 text-white px-4 py-2 rounded-lg shadow hover:opacity-90 text-sm font-medium">
                + Add Question
            </a>
        </div>

        @if(session('status'))
            <div class="mb-4 text-sm text-green-700 bg-green-50 border border-green-200 rounded-lg px-4 py-2">{{ session('status') }}</div>
        @endif
        @if(session('error'))
            <div class="mb-4 text-sm text-red-700 bg-red-50 border border-red-200 rounded-lg px-4 py-2">{{ session('error') }}</div>
        @endif

        <form method="GET" action="{{ route('question-bank.index', $course) }}" class="flex flex-col sm:flex-row gap-3 mb-6">
            <input type="text" name="search" value="{{ $search }}" placeholder="Search question text..."
                class="flex-1 rounded-lg border-gray-300 text-sm focus:ring-green-500 focus:border-green-500">

            <select name="type" onchange="this.form.submit()" class="rounded-lg border-gray-300 text-sm focus:ring-green-500 focus:border-green-500">
                <option value="">All Types</option>
                @foreach(\App\Models\QuizQuestion::TYPES as $t)
                    <option value="{{ $t }}" {{ $type === $t ? 'selected' : '' }}>{{ ucfirst(str_replace('_', ' ', $t)) }}</option>
                @endforeach
            </select>

            <button type="submit" class="text-sm font-medium text-gray-700 border rounded-lg px-4 py-2 hover:bg-gray-50 transition">Search</button>

            @if($search || $type)
                <a href="{{ route('question-bank.index', $course) }}" class="text-sm font-medium text-blue-600 hover:text-blue-800 hover:underline px-2 py-2">Clear</a>
            @endif
        </form>

        @if($questions->isEmpty())
            <p class="text-gray-500 text-sm py-8 text-center">No questions in the bank yet.</p>
        @else
            <div class="space-y-3">
                @foreach($questions as $question)
                    <div class="border rounded-lg p-4">
                        <div class="flex justify-between items-start gap-3">
                            <div class="min-w-0">
                                <div class="flex items-center gap-2 flex-wrap mb-1">
                                    <span class="text-[10px] font-semibold text-blue-700 bg-blue-50 px-2 py-0.5 rounded uppercase">{{ str_replace('_', ' ', $question->type) }}</span>
                                    <span class="text-xs text-gray-400">{{ $question->points }} pts</span>
                                    @if($question->quizzes_count > 0)
                                        <span class="text-xs text-gray-400">· used in {{ $question->quizzes_count }} {{ Str::plural('quiz', $question->quizzes_count) }}</span>
                                    @endif
                                </div>
                                <p class="text-sm text-gray-800">{{ $question->question_text }}</p>

                                @if(in_array($question->type, array_merge(\App\Models\QuizQuestion::SINGLE_SELECT_TYPES, \App\Models\QuizQuestion::MULTI_SELECT_TYPES), true))
                                    <ul class="mt-2 space-y-0.5">
                                        @foreach($question->options as $option)
                                            <li class="text-xs {{ $option->is_correct ? 'text-green-700 font-medium' : 'text-gray-400' }}">
                                                {{ $option->is_correct ? '✓' : '·' }} {{ $option->option_text }}
                                            </li>
                                        @endforeach
                                    </ul>
                                @elseif($question->type === 'matching')
                                    <ul class="mt-2 space-y-0.5">
                                        @foreach($question->options as $option)
                                            <li class="text-xs text-gray-500">{{ $option->option_text }} ↔ {{ $option->match_text }}</li>
                                        @endforeach
                                    </ul>
                                @elseif($question->type === 'numerical')
                                    <p class="text-xs text-gray-400 mt-1">Answer: {{ $question->correct_answer }} @if($question->tolerance) (± {{ $question->tolerance }}) @endif</p>
                                @elseif($question->type === 'fill_blank')
                                    <p class="text-xs text-gray-400 mt-1">Accepted: {{ implode(', ', $question->accepted_answers ?? []) }}</p>
                                @endif
                            </div>

                            <div class="flex gap-3 shrink-0 text-xs">
                                <a href="{{ route('question-bank.edit', [$course, $question]) }}" class="text-blue-600 hover:underline">Edit</a>
                                <form method="POST" action="{{ route('question-bank.destroy', [$course, $question]) }}"
                                    onsubmit="return lmsConfirm(event, 'Delete this question from the bank?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-red-600 hover:underline">Delete</button>
                                </form>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

    </div>
</x-app-layout>

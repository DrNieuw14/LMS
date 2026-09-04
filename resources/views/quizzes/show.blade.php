<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <a href="{{ route('courses.show', $course) }}#activities" class="text-sm text-blue-600 hover:text-blue-800 hover:underline">
                    &larr; {{ $course->code }} &middot; Activities
                </a>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight mt-1">
                    {{ $quiz->typeMeta()['icon'] }} {{ $quiz->title }}
                    @php($statusMeta = $quiz->statusMeta())
                    <span class="text-xs font-semibold px-2 py-0.5 rounded-full align-middle {{ $statusMeta['badge'] }}">{{ $statusMeta['icon'] }} {{ $statusMeta['label'] }}</span>
                </h2>
                <p class="text-sm text-gray-500">
                    {{ $quiz->typeMeta()['label'] }} · {{ $course->code }} · {{ $quiz->questions->count() }} questions · {{ $quiz->totalPoints() }} pts total · Max attempts: {{ $quiz->max_attempts }}
                </p>
            </div>

            <div class="flex gap-2">
                <a href="{{ route('quizzes.preview', [$course, $quiz]) }}"
                    class="bg-white border px-4 py-2 rounded-lg shadow-sm hover:bg-gray-50 text-sm text-gray-700">
                    🔍 Preview
                </a>

                @if($quiz->status === 'draft')
                    <a href="{{ route('quizzes.preview', [$course, $quiz]) }}"
                        class="bg-green-600 text-white px-4 py-2 rounded-lg shadow-sm hover:bg-green-700 text-sm">
                        🚀 Preview &amp; Publish
                    </a>
                @elseif($quiz->status === 'archived')
                    <form method="POST" action="{{ route('quizzes.restore', [$course, $quiz]) }}">
                        @csrf
                        <button type="submit" class="bg-white border px-4 py-2 rounded-lg shadow-sm hover:bg-gray-50 text-sm text-gray-700">
                            ♻️ Restore
                        </button>
                    </form>
                @else
                    <form method="POST" action="{{ route('quizzes.archive', [$course, $quiz]) }}">
                        @csrf
                        <button type="submit" class="bg-white border px-4 py-2 rounded-lg shadow-sm hover:bg-gray-50 text-sm text-gray-700">
                            📦 Archive
                        </button>
                    </form>
                @endif

                <form method="POST" action="{{ route('quizzes.destroy', [$course, $quiz]) }}"
                    onsubmit="return lmsConfirm(event, 'Delete this quiz and all attempts?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="bg-white border px-4 py-2 rounded-lg shadow-sm hover:bg-gray-50 text-sm text-red-600">
                        🗑 Delete
                    </button>
                </form>
            </div>
        </div>
    </x-slot>

    <x-flow-stepper :steps="[
        ['key' => 'hub', 'icon' => '📋', 'label' => 'Assessments & Activities'],
        ['key' => 'create', 'icon' => '✏️', 'label' => 'Create'],
        ['key' => 'publish', 'icon' => '🚀', 'label' => 'Publish'],
        ['key' => 'monitor', 'icon' => '👀', 'label' => 'Monitor'],
        ['key' => 'grade', 'icon' => '✅', 'label' => 'Grade'],
        ['key' => 'analyze', 'icon' => '📊', 'label' => 'Analyze'],
    ]" :current="$quiz->status === 'draft' ? 'publish' : ($pendingAttempts->count() > 0 ? 'grade' : 'monitor')" />

    <div class="bg-white rounded-xl shadow-lg p-6 lg:p-8 mt-6">

        @if(session('status'))
            <div class="mb-4 p-3 bg-green-100 text-green-800 rounded-lg text-sm">
                {{ session('status') }}
            </div>
        @endif

        <h3 class="font-semibold text-gray-800 mb-3">Questions</h3>
        <div class="space-y-2 mb-8">
            @foreach($quiz->questions as $i => $question)
                <div class="border rounded-lg p-3 text-sm">
                    <span class="font-medium">{{ $i + 1 }}. {{ $question->question_text }}</span>
                    <span class="text-xs text-gray-400 ml-2">({{ ucfirst(str_replace('_', ' ', $question->type)) }}, {{ $quiz->pointsFor($question) }} pts)</span>
                </div>
            @endforeach
        </div>

        <h3 class="font-semibold text-gray-800 mb-3">
            Pending Manual Grading ({{ $pendingAttempts->count() }})
        </h3>

        @if($pendingAttempts->isEmpty())
            <p class="text-gray-500 text-sm">No attempts awaiting manual grading.</p>
        @else
            <div class="space-y-4">
                @foreach($pendingAttempts as $attempt)
                    <div class="border rounded-lg p-4">
                        <p class="font-medium text-gray-800 mb-2">
                            {{ $attempt->student->name }} — Attempt {{ $attempt->attempt_number }}
                        </p>

                        <form method="POST" action="{{ route('quiz-attempts.grade', [$course, $quiz, $attempt]) }}" class="space-y-3">
                            @csrf

                            @foreach($attempt->answers->whereNull('points_awarded') as $answer)
                                <div class="bg-gray-50 rounded p-3">
                                    <p class="text-sm font-medium text-gray-700">{{ $answer->question->question_text }}</p>
                                    <p class="text-sm text-gray-600 mt-1 whitespace-pre-line">{{ $answer->answer_text ?: '(no answer)' }}</p>

                                    <div class="flex items-center gap-2 mt-2">
                                        <label class="text-xs text-gray-500">Score (max {{ $quiz->pointsFor($answer->question) }}):</label>
                                        <input type="number" step="0.01" min="0" max="{{ $quiz->pointsFor($answer->question) }}"
                                            name="scores[{{ $answer->id }}]" class="border-gray-300 rounded-md shadow-sm text-sm w-24">
                                    </div>
                                </div>
                            @endforeach

                            <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-lg text-sm">Save Grades</button>
                        </form>
                    </div>
                @endforeach
            </div>
        @endif

    </div>
</x-app-layout>

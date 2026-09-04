<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <a href="{{ route('courses.show', $course) }}#activities" class="text-sm text-blue-600 hover:text-blue-800 hover:underline">
                    &larr; {{ $course->code }} &middot; Activities
                </a>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight mt-1">
                    📊 {{ $assignment->title }}
                    @php($statusMeta = $assignment->statusMeta())
                    <span class="text-xs font-semibold px-2 py-0.5 rounded-full align-middle {{ $statusMeta['badge'] }}">{{ $statusMeta['icon'] }} {{ $statusMeta['label'] }}</span>
                </h2>
                <p class="text-sm text-gray-500">Survey · {{ $course->code }} · {{ $responses->count() }} of {{ $totalStudents }} responded</p>
            </div>

            <div class="flex gap-2">
                @if($assignment->status === 'draft')
                    <form method="POST" action="{{ route('assignments.publish', [$course, $assignment]) }}">
                        @csrf
                        <button type="submit" class="bg-green-600 text-white px-4 py-2 rounded-lg shadow-sm hover:bg-green-700 text-sm">🚀 Publish</button>
                    </form>
                @endif
                <form method="POST" action="{{ route('assignments.destroy', [$course, $assignment]) }}"
                    onsubmit="return lmsConfirm(event, 'Delete this survey and all responses?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="bg-white border px-4 py-2 rounded-lg shadow-sm hover:bg-gray-50 text-sm text-red-600">🗑 Delete</button>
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
    ]" current="analyze" />

    <div class="bg-white rounded-xl shadow-lg p-6 lg:p-8 mt-6">

        @if(session('status'))
            <div class="mb-4 p-3 bg-green-100 text-green-800 rounded-lg text-sm">{{ session('status') }}</div>
        @endif

        @if($assignment->description)
            <p class="text-gray-700 mb-6">{{ $assignment->description }}</p>
        @endif

        @if($responses->isEmpty())
            <p class="text-gray-500 text-sm">No responses yet.</p>
        @else
            <div class="space-y-6 mb-8">
                @foreach($questionSummaries as $summary)
                    <div class="border rounded-lg p-4">
                        <p class="font-medium text-gray-800 mb-1">{{ $summary->question->question_text }}</p>
                        <p class="text-xs text-gray-400 mb-3">{{ $summary->question->typeLabel() }} · {{ $summary->responseCount }} {{ Str::plural('response', $summary->responseCount) }}</p>

                        @if($summary->counts)
                            <div class="space-y-1.5">
                                @foreach($summary->counts as $choice => $count)
                                    <div class="flex items-center gap-2 text-xs">
                                        <span class="w-32 text-gray-600 truncate shrink-0">{{ $choice }}</span>
                                        <div class="flex-1 h-3 bg-gray-100 rounded-full overflow-hidden">
                                            <div class="h-full bg-indigo-500" style="width: {{ round(($count / $summary->maxCount) * 100) }}%"></div>
                                        </div>
                                        <span class="text-gray-500 w-6 text-right shrink-0">{{ $count }}</span>
                                    </div>
                                @endforeach
                            </div>
                        @elseif($summary->openAnswers->isEmpty())
                            <p class="text-gray-400 text-xs italic">No responses yet.</p>
                        @else
                            <div class="space-y-2">
                                @foreach($summary->openAnswers as $answer)
                                    <div class="bg-gray-50 border rounded-lg p-3 text-sm">
                                        <p class="text-gray-700">{{ $answer->text }}</p>
                                        <p class="text-xs text-gray-400 mt-1">— {{ $answer->respondent }}</p>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif

        <h3 class="font-semibold text-gray-800 mb-3">Respondents ({{ $responses->count() }} / {{ $totalStudents }})</h3>

        @if($responses->isEmpty())
            <p class="text-gray-500 text-sm">No students have responded yet.</p>
        @else
            <div class="space-y-2">
                @foreach($responses->sortByDesc('submitted_at') as $response)
                    <div class="flex items-center justify-between border rounded-lg p-3">
                        <p class="font-medium text-gray-800 text-sm">{{ $response->student->name }}</p>
                        <p class="text-xs text-gray-400">{{ $response->submitted_at->diffForHumans() }}</p>
                    </div>
                @endforeach
            </div>
        @endif

    </div>
</x-app-layout>

<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <a href="{{ route('courses.show', $course) }}#activities" class="text-sm text-blue-600 hover:text-blue-800 hover:underline">
                    &larr; {{ $course->code }} &middot; Activities
                </a>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight mt-1">
                    {{ $assignment->typeMeta()['icon'] }} {{ $assignment->title }}
                    @php($statusMeta = $assignment->statusMeta())
                    <span class="text-xs font-semibold px-2 py-0.5 rounded-full align-middle {{ $statusMeta['badge'] }}">{{ $statusMeta['icon'] }} {{ $statusMeta['label'] }}</span>
                </h2>
                <p class="text-sm text-gray-500">
                    {{ $assignment->typeMeta()['label'] }} · {{ $course->code }} · Due {{ $assignment->due_at->format('M d, Y g:i A') }} · {{ $assignment->max_score }} pts
                </p>
            </div>

            <div class="flex gap-2">
                @if($assignment->status === 'draft')
                    <form method="POST" action="{{ route('assignments.publish', [$course, $assignment]) }}">
                        @csrf
                        <button type="submit" class="bg-green-600 text-white px-4 py-2 rounded-lg shadow-sm hover:bg-green-700 text-sm">
                            🚀 Publish
                        </button>
                    </form>
                @elseif($assignment->status === 'archived')
                    <form method="POST" action="{{ route('assignments.restore', [$course, $assignment]) }}">
                        @csrf
                        <button type="submit" class="bg-white border px-4 py-2 rounded-lg shadow-sm hover:bg-gray-50 text-sm text-gray-700">
                            ♻️ Restore
                        </button>
                    </form>
                @else
                    <form method="POST" action="{{ route('assignments.archive', [$course, $assignment]) }}">
                        @csrf
                        <button type="submit" class="bg-white border px-4 py-2 rounded-lg shadow-sm hover:bg-gray-50 text-sm text-gray-700">
                            📦 Archive
                        </button>
                    </form>
                @endif

                <form method="POST" action="{{ route('assignments.destroy', [$course, $assignment]) }}"
                    onsubmit="return lmsConfirm(event, 'Delete this assignment and all submissions?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="bg-white border px-4 py-2 rounded-lg shadow-sm hover:bg-gray-50 text-sm text-red-600">
                        🗑 Delete
                    </button>
                </form>
            </div>
        </div>
    </x-slot>

    <div class="bg-white rounded-xl shadow-lg p-6 lg:p-8">

        @if(session('status'))
            <div class="mb-4 p-3 bg-green-100 text-green-800 rounded-lg text-sm">
                {{ session('status') }}
            </div>
        @endif

        @if($assignment->description)
            <p class="text-gray-700 mb-4">{{ $assignment->description }}</p>
        @endif

        @if($assignment->instructions)
            <div class="bg-gray-50 border rounded-lg p-4 mb-6 text-sm text-gray-600 whitespace-pre-line">
                {{ $assignment->instructions }}
            </div>
        @endif

        <h3 class="font-semibold text-gray-800 mb-3">
            Submissions ({{ $assignment->submissions->count() }} / {{ $course->students->count() }})
        </h3>

        @if($assignment->submissions->isEmpty())
            <p class="text-gray-500 text-sm">No submissions yet.</p>
        @else
            <div class="space-y-3">
                @foreach($assignment->submissions as $submission)
                    <div class="border rounded-lg p-4" x-data="{ open: false }">
                        <div class="flex justify-between items-start">
                            <div>
                                <p class="font-medium text-gray-800">
                                    {{ $submission->student->name }}
                                    @if($submission->is_late)
                                        <span class="text-xs bg-red-100 text-red-700 px-2 py-0.5 rounded-full ml-1">Late</span>
                                    @endif
                                </p>
                                <p class="text-xs text-gray-400">Submitted {{ $submission->submitted_at->diffForHumans() }}</p>

                                @if($submission->text_content)
                                    <p class="text-sm text-gray-600 mt-2 whitespace-pre-line">{{ $submission->text_content }}</p>
                                @endif

                                @if($submission->file_path)
                                    <a href="{{ route('submissions.download', [$course, $assignment, $submission]) }}" class="text-blue-600 hover:underline text-sm">⬇ Download File</a>
                                @endif
                            </div>

                            <div class="text-right shrink-0 ml-4">
                                @if($submission->isGraded())
                                    <p class="font-semibold text-green-700">{{ $submission->score }} / {{ $assignment->max_score }}</p>
                                    <button @click="open = !open" type="button" class="text-blue-600 hover:underline text-xs">Edit Grade</button>
                                @else
                                    <button @click="open = !open" type="button" class="bg-blue-600 text-white px-3 py-1 rounded text-sm">Grade</button>
                                @endif
                            </div>
                        </div>

                        <form :class="open ? '' : 'hidden'" method="POST" action="{{ route('submissions.grade', [$course, $assignment, $submission]) }}"
                            class="mt-3 pt-3 border-t flex items-end gap-3">
                            @csrf

                            <div>
                                <label class="block text-xs font-medium text-gray-700 mb-1">Score</label>
                                <input type="number" step="0.01" min="0" max="{{ $assignment->max_score }}" name="score"
                                    value="{{ $submission->score }}" required class="border-gray-300 rounded-md shadow-sm w-24">
                            </div>

                            <div class="flex-1">
                                <label class="block text-xs font-medium text-gray-700 mb-1">Feedback (optional)</label>
                                <input type="text" name="feedback" value="{{ $submission->feedback }}" class="border-gray-300 rounded-md shadow-sm block w-full">
                            </div>

                            <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-lg text-sm">Save</button>
                        </form>
                    </div>
                @endforeach
            </div>
        @endif

    </div>
</x-app-layout>

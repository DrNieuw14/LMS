<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ $assignment->title }}
        </h2>
        <p class="text-sm text-gray-500">
            {{ $course->code }} · Due {{ $assignment->due_at->format('M d, Y g:i A') }} · {{ $assignment->max_score }} pts
        </p>
    </x-slot>

    <div class="bg-white rounded-xl shadow-lg p-6 lg:p-8 max-w-2xl">

        @if(session('status'))
            <div class="mb-4 p-3 bg-green-100 text-green-800 rounded-lg text-sm">
                {{ session('status') }}
            </div>
        @endif

        @if($errors->any())
            <div class="mb-4 p-3 bg-red-100 text-red-800 rounded-lg text-sm">
                {{ $errors->first() }}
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

        @if($assignment->isPastDue() && ! $assignment->allow_late)
            <p class="text-red-600 text-sm font-medium mb-4">This assignment is past due and no longer accepts submissions.</p>
        @elseif($assignment->isPastDue())
            <p class="text-yellow-700 text-sm font-medium mb-4">⚠ This assignment is past due — your submission will be marked late.</p>
        @endif

        @if($submission)
            <div class="border rounded-lg p-4 mb-6 bg-gray-50">
                <p class="text-sm font-medium text-gray-700">
                    Your submission
                    @if($submission->is_late) <span class="text-xs bg-red-100 text-red-700 px-2 py-0.5 rounded-full">Late</span> @endif
                </p>
                <p class="text-xs text-gray-400">Submitted {{ $submission->submitted_at->diffForHumans() }}</p>

                @if($submission->isGraded())
                    <p class="mt-2 font-semibold text-green-700">Score: {{ $submission->score }} / {{ $assignment->max_score }}</p>
                    @if($submission->feedback)
                        <p class="text-sm text-gray-600 mt-1">Feedback: {{ $submission->feedback }}</p>
                    @endif
                @else
                    <p class="mt-2 text-sm text-gray-500 italic">Not graded yet.</p>
                @endif

                @if($submission->file_path)
                    <a href="{{ route('submissions.download', [$course, $assignment, $submission]) }}" class="text-blue-600 hover:underline text-sm block mt-2">⬇ View my uploaded file</a>
                @endif
            </div>
        @endif

        @if(! $assignment->isPastDue() || $assignment->allow_late)
            <form method="POST" action="{{ route('submissions.store', [$course, $assignment]) }}" enctype="multipart/form-data" class="space-y-4">
                @csrf

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Text Submission (optional)</label>
                    <textarea name="text_content" rows="4" class="border-gray-300 rounded-md shadow-sm block w-full">{{ old('text_content', $submission?->text_content) }}</textarea>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">File (optional)</label>
                    <input type="file" name="file" class="block w-full text-sm">
                </div>

                <button type="submit" class="bg-gradient-to-r from-green-500 to-blue-500 text-white px-4 py-2 rounded-lg shadow hover:opacity-90">
                    {{ $submission ? 'Resubmit' : 'Submit' }}
                </button>
            </form>
        @endif

    </div>
</x-app-layout>

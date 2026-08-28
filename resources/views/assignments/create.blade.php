<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            New Assignment — {{ $course->code }}
        </h2>
    </x-slot>

    <div class="bg-white rounded-xl shadow-lg p-6 lg:p-8 max-w-2xl">

        <form method="POST" action="{{ route('assignments.store', $course) }}" class="space-y-4">
            @csrf

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Title</label>
                <input type="text" name="title" value="{{ old('title') }}" required class="border-gray-300 rounded-md shadow-sm block w-full">
                @error('title') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Description</label>
                <textarea name="description" rows="2" class="border-gray-300 rounded-md shadow-sm block w-full">{{ old('description') }}</textarea>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Instructions</label>
                <textarea name="instructions" rows="3" class="border-gray-300 rounded-md shadow-sm block w-full">{{ old('instructions') }}</textarea>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Due Date/Time</label>
                    <input type="datetime-local" name="due_at" value="{{ old('due_at') }}" required class="border-gray-300 rounded-md shadow-sm block w-full">
                    @error('due_at') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Max Score</label>
                    <input type="number" step="0.01" min="0" name="max_score" value="{{ old('max_score', 100) }}" required class="border-gray-300 rounded-md shadow-sm block w-full">
                    @error('max_score') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            <label class="flex items-center gap-2 text-sm text-gray-700">
                <input type="checkbox" name="allow_late" value="1" checked>
                Allow late submissions
            </label>

            <div class="flex justify-end gap-3 pt-2">
                <a href="{{ route('courses.show', $course) }}" class="px-4 py-2 rounded-lg border text-gray-600 hover:bg-gray-50">Cancel</a>
                <button type="submit" class="bg-gradient-to-r from-green-500 to-blue-500 text-white px-4 py-2 rounded-lg shadow hover:opacity-90">
                    Post Assignment
                </button>
            </div>
        </form>

    </div>
</x-app-layout>

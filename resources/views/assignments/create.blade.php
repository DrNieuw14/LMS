<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            New Assessment — {{ $course->code }}
        </h2>
    </x-slot>

    <div class="bg-white rounded-xl shadow-lg p-6 lg:p-8 max-w-2xl">

        <form method="POST" action="{{ route('assignments.store', $course) }}" class="space-y-4" x-data="{ draft: false }">
            @csrf

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Type</label>
                <select name="type" required class="border-gray-300 rounded-md shadow-sm block w-full">
                    <optgroup label="Essential">
                        @foreach(\App\Models\Assignment::ESSENTIAL_TYPES as $t)
                            @php($meta = \App\Models\Assignment::TYPE_META[$t])
                            <option value="{{ $t }}" {{ old('type', $presetType ?? 'assignment') === $t ? 'selected' : '' }}>
                                {{ $meta['icon'] }} {{ $meta['label'] }} — {{ $meta['description'] }}
                            </option>
                        @endforeach
                    </optgroup>
                    <optgroup label="Coming soon">
                        @foreach(\App\Models\Assignment::ADVANCED_TYPES as $t)
                            @php($meta = \App\Models\Assignment::TYPE_META[$t])
                            <option value="{{ $t }}" disabled>
                                {{ $meta['icon'] }} {{ $meta['label'] }} — soon to development
                            </option>
                        @endforeach
                    </optgroup>
                </select>
                @error('type') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
            </div>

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
                    <label class="block text-sm font-medium text-gray-700 mb-1">Post Date/Time (optional)</label>
                    <input type="text" data-flatpickr name="available_from" value="{{ old('available_from') }}"
                        placeholder="Posted immediately" autocomplete="off"
                        class="border-gray-300 rounded-md shadow-sm block w-full">
                    <p class="text-xs text-gray-400 mt-1">Leave blank to make this visible to students right away — or schedule it to appear later.</p>
                    @error('available_from') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Due Date/Time</label>
                    <input type="text" data-flatpickr name="due_at" value="{{ old('due_at') }}" required autocomplete="off"
                        class="border-gray-300 rounded-md shadow-sm block w-full">
                    @error('due_at') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Max Score</label>
                <input type="number" step="0.01" min="0" name="max_score" value="{{ old('max_score', 100) }}" required class="border-gray-300 rounded-md shadow-sm block w-full max-w-xs">
                @error('max_score') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Module (optional)</label>
                <select name="course_module_id" class="border-gray-300 rounded-md shadow-sm block w-full">
                    <option value="">No module</option>
                    @foreach($modules as $module)
                        <option value="{{ $module->id }}" {{ (string) old('course_module_id') === (string) $module->id ? 'selected' : '' }}>{{ $module->title }}</option>
                    @endforeach
                </select>
            </div>

            <label class="flex items-center gap-2 text-sm text-gray-700">
                <input type="checkbox" name="allow_late" value="1" checked>
                Allow late submissions
            </label>

            <label class="flex items-center gap-2 text-sm text-gray-700">
                <input type="checkbox" name="save_as_draft" value="1" x-model="draft">
                Save as draft (hidden from students until you publish it)
            </label>

            <div class="flex justify-end gap-3 pt-2">
                <a href="{{ route('courses.show', $course) }}" class="px-4 py-2 rounded-lg border text-gray-600 hover:bg-gray-50">Cancel</a>
                <button type="submit" class="bg-gradient-to-r from-green-500 to-blue-500 text-white px-4 py-2 rounded-lg shadow hover:opacity-90">
                    <span x-text="draft ? 'Save Draft' : 'Post Assessment'"></span>
                </button>
            </div>
        </form>

    </div>
</x-app-layout>

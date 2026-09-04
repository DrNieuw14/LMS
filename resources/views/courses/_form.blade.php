@php $course = $course ?? null; @endphp

<div>
    <label class="block text-sm font-medium text-gray-700 mb-1">Course Code</label>
    <input type="text" name="code" value="{{ old('code', $course?->code) }}" required
        class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm block w-full">
    @error('code') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
</div>

<div>
    <label class="block text-sm font-medium text-gray-700 mb-1">Title</label>
    <input type="text" name="title" value="{{ old('title', $course?->title) }}" required
        class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm block w-full">
    @error('title') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
</div>

<div>
    <label class="block text-sm font-medium text-gray-700 mb-1">Description</label>
    <textarea name="description" rows="3"
        class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm block w-full">{{ old('description', $course?->description) }}</textarea>
    @error('description') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
</div>

<div class="grid grid-cols-2 gap-4">
    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Program</label>
        <input type="text" name="program" placeholder="e.g. BS Computer Engineering" value="{{ old('program', $course?->program) }}"
            class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm block w-full">
        @error('program') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
    </div>

    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Year Level</label>
        <select name="year_level" class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm block w-full">
            <option value="">Select year level...</option>
            @foreach(\App\Models\Course::YEAR_LEVELS as $yl)
                <option value="{{ $yl }}" @selected(old('year_level', $course?->year_level) === $yl)>{{ $yl }}</option>
            @endforeach
        </select>
        @error('year_level') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
    </div>
</div>

<div class="grid grid-cols-2 gap-4">
    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Section</label>
        <input type="text" name="section" placeholder="e.g. B" value="{{ old('section', $course?->section) }}"
            class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm block w-full">
        @error('section') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
    </div>

    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Units</label>
        <input type="number" name="units" min="1" max="12" placeholder="e.g. 3" value="{{ old('units', $course?->units) }}"
            class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm block w-full">
        @error('units') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
    </div>
</div>

<div class="grid grid-cols-2 gap-4">
    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Semester</label>
        <select name="term" required class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm block w-full">
            <option value="">Select semester...</option>
            @foreach(\App\Models\Course::SEMESTERS as $sem)
                <option value="{{ $sem }}" @selected(old('term', $course?->term) === $sem)>{{ $sem }}</option>
            @endforeach
        </select>
        @error('term') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
    </div>

    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Academic Year</label>
        <input type="text" name="school_year" placeholder="e.g. 2026-2027" value="{{ old('school_year', $course?->school_year) }}" required
            class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm block w-full">
        @error('school_year') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
    </div>
</div>

<div>
    <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
    <select name="status" class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm block w-full">
        @foreach(['draft' => 'Draft', 'active' => 'Active', 'archived' => 'Archived'] as $value => $label)
            <option value="{{ $value }}" @selected(old('status', $course?->status ?? 'draft') === $value)>{{ $label }}</option>
        @endforeach
    </select>
    @error('status') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
</div>

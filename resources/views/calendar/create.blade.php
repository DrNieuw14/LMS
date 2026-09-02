<x-app-layout>

    <div class="bg-white rounded-xl shadow-lg p-6 lg:p-8 max-w-2xl mx-auto">

        <div class="flex items-center justify-between mb-6">
            <div>
                <h3 class="text-xl font-bold text-gray-800">{{ $event ? 'Edit Event' : 'Create Event' }}</h3>
                <p class="text-sm text-gray-500 mt-1">Add an exam, meeting, or personal reminder to your calendar.</p>
            </div>
            <a href="{{ route('calendar.index') }}" class="text-sm text-blue-600 hover:text-blue-800 hover:underline">← Back to Calendar</a>
        </div>

        <form id="event-form" method="POST" action="{{ $event ? route('calendar.events.update', $event) : route('calendar.events.store') }}" class="space-y-4">
            @csrf
            @if($event) @method('PUT') @endif

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Type</label>
                    <select name="type" required class="border-gray-300 rounded-md shadow-sm block w-full">
                        @foreach(\App\Models\CalendarEvent::TYPES as $type)
                            <option value="{{ $type }}" {{ old('type', $event->type ?? '') === $type ? 'selected' : '' }}>
                                {{ ucfirst($type) }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Course (optional)</label>
                    <select name="course_id" class="border-gray-300 rounded-md shadow-sm block w-full">
                        <option value="">No course</option>
                        @foreach($courses as $course)
                            <option value="{{ $course->id }}" {{ (string) old('course_id', $event->course_id ?? '') === (string) $course->id ? 'selected' : '' }}>
                                {{ $course->code }} &middot; {{ $course->title }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Title</label>
                <input type="text" name="title" value="{{ old('title', $event->title ?? '') }}" required
                    class="border-gray-300 rounded-md shadow-sm block w-full">
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Starts</label>
                    <input type="text" data-flatpickr name="starts_at" autocomplete="off" required
                        value="{{ old('starts_at', $event?->starts_at?->format('Y-m-d H:i') ?? $startsAt?->format('Y-m-d H:i')) }}"
                        class="border-gray-300 rounded-md shadow-sm block w-full">
                    @error('starts_at') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Ends (optional)</label>
                    <input type="text" data-flatpickr name="ends_at" autocomplete="off"
                        value="{{ old('ends_at', $event?->ends_at?->format('Y-m-d H:i')) }}"
                        class="border-gray-300 rounded-md shadow-sm block w-full">
                    @error('ends_at') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Location (optional)</label>
                <input type="text" name="location" value="{{ old('location', $event->location ?? '') }}"
                    class="border-gray-300 rounded-md shadow-sm block w-full">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Description (optional)</label>
                <textarea name="description" rows="4" class="border-gray-300 rounded-md shadow-sm block w-full">{{ old('description', $event->description ?? '') }}</textarea>
            </div>

        </form>

        <div class="flex gap-2 pt-4">
            <button type="submit" form="event-form" class="bg-gradient-to-r from-green-500 to-blue-500 text-white px-5 py-2 rounded-lg shadow hover:opacity-90 text-sm font-medium">
                {{ $event ? 'Save Changes' : 'Create Event' }}
            </button>
            @if($event)
                <form method="POST" action="{{ route('calendar.events.destroy', $event) }}" onsubmit="return lmsConfirm(event, 'Delete this event?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="border border-red-200 text-red-600 px-5 py-2 rounded-lg text-sm hover:bg-red-50">Delete</button>
                </form>
            @endif
            <a href="{{ route('calendar.index') }}" class="border px-5 py-2 rounded-lg text-sm text-gray-600 hover:bg-gray-50">Cancel</a>
        </div>

    </div>
</x-app-layout>

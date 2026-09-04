<x-app-layout>

    <div x-data="eventForm()">
    <div class="grid grid-cols-1 xl:grid-cols-[1fr_320px] gap-6 items-start">

        <div class="space-y-6">

            <!-- HEADER -->
            <div class="bg-white rounded-xl shadow-lg p-6 flex items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <div class="w-11 h-11 rounded-full bg-green-50 flex items-center justify-center text-xl shrink-0">📅</div>
                    <div>
                        <h3 class="text-xl font-bold text-gray-800">{{ $event ? 'Edit Event' : 'Create Event' }}</h3>
                        <p class="text-sm text-gray-500">Add an exam, meeting, or personal reminder to your calendar.</p>
                    </div>
                </div>
                <a href="{{ route('calendar.index') }}" class="text-sm text-blue-600 hover:text-blue-800 hover:underline whitespace-nowrap">← Back to Calendar</a>
            </div>

            <form id="event-form" method="POST" action="{{ $event ? route('calendar.events.update', $event) : route('calendar.events.store') }}" class="bg-white rounded-xl shadow-lg p-6 space-y-5">
                @csrf
                @if($event) @method('PUT') @endif

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Type <span class="text-red-500">*</span></label>
                        <select name="type" x-model="type" required class="border-gray-300 rounded-md shadow-sm block w-full">
                            @foreach(\App\Models\CalendarEvent::TYPES as $t)
                                <option value="{{ $t }}" {{ old('type', $event->type ?? '') === $t ? 'selected' : '' }}>
                                    {{ ucfirst($t) }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Course (optional)</label>
                        <select name="course_id" x-model="courseId" class="border-gray-300 rounded-md shadow-sm block w-full">
                            <option value="">No course</option>
                            @foreach($courses as $course)
                                <option value="{{ $course->id }}" {{ (string) old('course_id', $event->course_id ?? '') === (string) $course->id ? 'selected' : '' }}>
                                    {{ $course->code }} &middot; {{ $course->title }}
                                </option>
                            @endforeach
                        </select>
                        <p class="text-xs text-gray-400 mt-1">Select a course to make this event visible to students.</p>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Title <span class="text-red-500">*</span></label>
                    <div class="relative">
                        <input type="text" name="title" x-model="title" maxlength="150" required
                            value="{{ old('title', $event->title ?? '') }}"
                            class="border-gray-300 rounded-md shadow-sm block w-full pr-14">
                        <span class="absolute right-3 top-1/2 -translate-y-1/2 text-xs text-gray-400" x-text="title.length + ' / 150'"></span>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Starts <span class="text-red-500">*</span></label>
                        <input type="text" data-flatpickr name="starts_at" x-model="startsAt" autocomplete="off" required
                            value="{{ old('starts_at', $event?->starts_at?->format('Y-m-d H:i') ?? $startsAt?->format('Y-m-d H:i')) }}"
                            class="border-gray-300 rounded-md shadow-sm block w-full">
                        @error('starts_at') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Ends (optional)</label>
                        <input type="text" data-flatpickr name="ends_at" x-model="endsAt" autocomplete="off"
                            value="{{ old('ends_at', $event?->ends_at?->format('Y-m-d H:i')) }}"
                            class="border-gray-300 rounded-md shadow-sm block w-full">
                        @error('ends_at') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Location (optional)</label>
                    <div class="relative">
                        <input type="text" name="location" x-model="location"
                            value="{{ old('location', $event->location ?? '') }}"
                            class="border-gray-300 rounded-md shadow-sm block w-full pr-9">
                        <button type="button" x-show="location" @click="location = ''"
                            class="absolute right-2 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600">✕</button>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Description (optional)</label>
                    <div class="relative">
                        <textarea name="description" x-model="description" maxlength="1000" rows="4"
                            class="border-gray-300 rounded-md shadow-sm block w-full">{{ old('description', $event->description ?? '') }}</textarea>
                        <span class="absolute right-3 bottom-2 text-xs text-gray-400" x-text="description.length + ' / 1000'"></span>
                    </div>
                </div>

            </form>

            <div class="bg-white rounded-xl shadow-lg p-4 flex flex-wrap gap-2">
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

        <!-- SIDEBAR -->
        <div class="space-y-6 xl:sticky xl:top-6">

            <div class="bg-white rounded-xl shadow-lg p-5">
                <h4 class="font-semibold text-gray-800 mb-1">Event Visibility</h4>
                <p class="text-xs text-gray-500 mb-3">Who can see this event?</p>

                <div class="space-y-2">
                    <label class="flex items-start gap-3 p-2 rounded-lg cursor-pointer" :class="isPrivate() ? 'bg-green-50' : 'hover:bg-gray-50'">
                        <input type="radio" class="mt-1" :checked="isPrivate()" @change="courseId = ''">
                        <span>
                            <span class="block text-sm font-medium text-gray-800">Only me</span>
                            <span class="block text-xs text-gray-500">Private event</span>
                        </span>
                    </label>

                    <label class="flex items-start gap-3 p-2 rounded-lg" :class="[!isPrivate() ? 'bg-green-50' : (courses.length ? 'hover:bg-gray-50 cursor-pointer' : 'opacity-50 cursor-not-allowed')]">
                        <input type="radio" class="mt-1" :checked="!isPrivate()" :disabled="courses.length === 0"
                            @change="if (!courseId) courseId = String(courses[0]?.id ?? '')">
                        <span>
                            <span class="block text-sm font-medium text-gray-800">My students</span>
                            <span class="block text-xs text-gray-500" x-text="courseId ? 'Visible to students in ' + courseLabel(courseId) : 'Pick a course above to enable'"></span>
                        </span>
                    </label>
                </div>
            </div>

            <div class="bg-gray-50 border rounded-xl p-5">
                <h4 class="font-semibold text-gray-800 mb-3">Preview</h4>
                <div class="flex items-start gap-2 mb-2">
                    <span class="w-2.5 h-2.5 rounded-full mt-1.5 shrink-0" :class="typeDotClass()"></span>
                    <p class="text-sm font-semibold text-gray-800" x-text="title || 'Untitled event'"></p>
                </div>
                <p class="text-xs text-gray-500 flex items-center gap-1.5 mb-1">
                    📅 <span x-text="dateRangeLabel()"></span>
                </p>
                <p class="text-xs text-gray-500 flex items-center gap-1.5 mb-1" x-show="location">
                    📍 <span x-text="location"></span>
                </p>
                <p class="text-xs text-gray-500 flex items-center gap-1.5 mb-1" x-show="courseId">
                    📘 <span x-text="courseLabel(courseId)"></span>
                </p>
                <p class="text-xs font-medium flex items-center gap-1.5" :class="isPrivate() ? 'text-gray-500' : 'text-green-700'">
                    <span x-text="isPrivate() ? '🔒 Private — only visible to you' : '👥 Visible to my students'"></span>
                </p>
            </div>

        </div>

    </div>
    </div>

    <script>
        function eventForm() {
            return {
                type: '{{ old('type', $event->type ?? 'event') }}',
                courseId: '{{ old('course_id', $event->course_id ?? '') }}',
                title: @js(old('title', $event->title ?? '')),
                startsAt: @js(old('starts_at', $event?->starts_at?->format('Y-m-d H:i') ?? $startsAt?->format('Y-m-d H:i') ?? '')),
                endsAt: @js(old('ends_at', $event?->ends_at?->format('Y-m-d H:i') ?? '')),
                location: @js(old('location', $event->location ?? '')),
                description: @js(old('description', $event->description ?? '')),
                courses: @js($courses->map(fn ($c) => ['id' => $c->id, 'label' => $c->code.' · '.$c->title])),

                isPrivate() {
                    return this.type === 'personal' || !this.courseId;
                },
                courseLabel(id) {
                    return this.courses.find(c => String(c.id) === String(id))?.label || '';
                },
                typeDotClass() {
                    return { exam: 'bg-red-500', event: 'bg-blue-500', personal: 'bg-gray-400' }[this.type] || 'bg-gray-400';
                },
                dateRangeLabel() {
                    if (!this.startsAt) return 'Pick a start date';
                    const fmt = (v) => {
                        const d = new Date(v.replace(' ', 'T'));
                        return isNaN(d) ? v : d.toLocaleString('en-US', { month: 'long', day: 'numeric', year: 'numeric', hour: 'numeric', minute: '2-digit' });
                    };
                    if (!this.endsAt) return fmt(this.startsAt);
                    return fmt(this.startsAt) + ' – ' + fmt(this.endsAt);
                },
            }
        }
    </script>
</x-app-layout>

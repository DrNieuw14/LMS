<x-app-layout>

    <div class="bg-white rounded-xl shadow-lg p-6 lg:p-8 max-w-2xl mx-auto">

        <div class="flex items-center justify-between mb-6">
            <div>
                <h3 class="text-xl font-bold text-gray-800">New Message</h3>
                <p class="text-sm text-gray-500 mt-1">
                    {{ auth()->user()->isFaculty() ? 'Message a student enrolled in one of your courses.' : 'Message an instructor teaching one of your courses.' }}
                </p>
            </div>
            <a href="{{ route('messages.index') }}" class="text-sm text-blue-600 hover:text-blue-800 hover:underline">← Back to Messages</a>
        </div>

        @if($courses->isEmpty())
            <p class="text-gray-500 text-sm">
                {{ auth()->user()->isFaculty() ? 'You have no courses with enrolled students yet.' : 'You are not enrolled in any courses yet.' }}
            </p>
        @else
            <form method="POST" action="{{ route('messages.store') }}" class="space-y-4"
                x-data="{
                    contacts: @js($contactsByCourse),
                    courseId: '{{ old('course_id', $courses->first()->id) }}',
                    recipientId: '{{ old('recipient_id') }}',
                    submitting: false,
                }"
                @submit="if (submitting) { $event.preventDefault(); return; } submitting = true">
                @csrf

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Course</label>
                    <select name="course_id" x-model="courseId" @change="recipientId = ''"
                        class="border-gray-300 rounded-md shadow-sm block w-full">
                        @foreach($courses as $course)
                            <option value="{{ $course->id }}">{{ $course->code }} &middot; {{ $course->title }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">
                        To ({{ auth()->user()->isFaculty() ? 'student' : 'instructor' }})
                    </label>
                    <select name="recipient_id" x-model="recipientId" required class="border-gray-300 rounded-md shadow-sm block w-full">
                        <option value="">Select a recipient...</option>
                        @if(auth()->user()->isFaculty())
                            <option value="all">📢 All Students in this Course</option>
                        @endif
                        <template x-for="contact in (contacts[courseId] || [])" :key="contact.id">
                            <option :value="contact.id" x-text="contact.name"></option>
                        </template>
                    </select>
                    <p class="text-xs text-gray-400 mt-1" x-show="(contacts[courseId] || []).length === 0">
                        No {{ auth()->user()->isFaculty() ? 'students' : 'instructor' }} available for this course yet.
                    </p>
                    <p class="text-xs text-gray-400 mt-1" x-show="recipientId === 'all'">
                        Sends the same message as an individual conversation to every enrolled student.
                    </p>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Subject</label>
                    <input type="text" name="subject" value="{{ old('subject') }}" required
                        class="border-gray-300 rounded-md shadow-sm block w-full">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Message</label>
                    <textarea name="body" rows="6" required class="border-gray-300 rounded-md shadow-sm block w-full">{{ old('body') }}</textarea>
                </div>

                @error('recipient_id')
                    <p class="text-sm text-red-600">{{ $message }}</p>
                @enderror

                <div class="flex gap-2 pt-2">
                    <button type="submit" :disabled="submitting"
                        class="bg-gradient-to-r from-green-500 to-blue-500 text-white px-5 py-2 rounded-lg shadow hover:opacity-90 text-sm font-medium disabled:opacity-60 disabled:cursor-not-allowed">
                        <span x-text="submitting ? 'Sending…' : 'Send Message'"></span>
                    </button>
                    <a href="{{ route('messages.index') }}" class="border px-5 py-2 rounded-lg text-sm text-gray-600 hover:bg-gray-50">Cancel</a>
                </div>
            </form>
        @endif

    </div>
</x-app-layout>

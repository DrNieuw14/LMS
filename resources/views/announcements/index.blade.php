<x-app-layout>

    <div class="bg-white rounded-xl shadow-lg p-6 lg:p-8">

        <div class="flex flex-col md:flex-row md:items-start md:justify-between gap-4 mb-2">
            <div>
                <h3 class="text-xl font-bold text-gray-800">Announcements</h3>
                <p class="text-sm text-gray-500 mt-1">Every announcement you've posted, across all your courses.</p>
            </div>

            @if($courses->isNotEmpty())
                <div x-data="{ open: false }" class="shrink-0">
                    <button @click="open = !open" type="button"
                        class="bg-gradient-to-r from-green-500 to-blue-500 text-white px-4 py-2 rounded-lg shadow hover:opacity-90 text-sm">
                        + Post Announcement
                    </button>

                    <form :class="open ? '' : 'hidden'" method="POST"
                        x-data="{ courseId: '{{ $courses->first()->id }}' }"
                        :action="'{{ url('courses') }}/' + courseId + '/announcements'"
                        class="mt-4 border rounded-lg p-4 space-y-3 max-w-lg absolute right-6 bg-white shadow-xl z-10">
                        @csrf

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Course</label>
                            <select x-model="courseId" name="_course_id_display" class="border-gray-300 rounded-md shadow-sm block w-full">
                                @foreach($courses as $course)
                                    <option value="{{ $course->id }}">{{ $course->code }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Title</label>
                            <input type="text" name="title" required class="border-gray-300 rounded-md shadow-sm block w-full">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Message</label>
                            <textarea name="body" rows="3" required class="border-gray-300 rounded-md shadow-sm block w-full"></textarea>
                        </div>

                        <label class="flex items-center gap-2 text-sm text-gray-700">
                            <input type="checkbox" name="is_pinned" value="1">
                            Pin to top
                        </label>

                        <div class="flex gap-2">
                            <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-lg text-sm">Post</button>
                            <button type="button" @click="open = false" class="border px-4 py-2 rounded-lg text-sm text-gray-600">Cancel</button>
                        </div>
                    </form>
                </div>
            @endif
        </div>

        <form method="GET" action="{{ route('announce.index') }}" class="flex flex-col sm:flex-row gap-3 mt-6">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search title or message..."
                class="flex-1 rounded-lg border-gray-300 text-sm focus:ring-green-500 focus:border-green-500">

            <select name="course_id" onchange="this.form.submit()"
                class="rounded-lg border-gray-300 text-sm focus:ring-green-500 focus:border-green-500">
                <option value="">All Courses</option>
                @foreach($courses as $course)
                    <option value="{{ $course->id }}" {{ (string) request('course_id') === (string) $course->id ? 'selected' : '' }}>{{ $course->code }}</option>
                @endforeach
            </select>

            <button type="submit" class="text-sm font-medium text-gray-700 border rounded-lg px-4 py-2 hover:bg-gray-50 transition">
                Search
            </button>

            @if(request('search') || request('course_id'))
                <a href="{{ route('announce.index') }}" class="text-sm font-medium text-blue-600 hover:text-blue-800 hover:underline px-2 py-2">
                    Clear
                </a>
            @endif
        </form>

        <div class="mt-6 pt-6 border-t">
            @if($announcements->isEmpty())
                <p class="text-gray-500 text-sm">No announcements match your filters.</p>
            @else
                <div class="space-y-3">
                    @foreach($announcements as $announcement)
                        <div class="border rounded-lg p-4 {{ $announcement->is_pinned ? 'bg-yellow-50 border-yellow-200' : '' }}">
                            <div class="flex justify-between items-start gap-3">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="text-xs font-semibold text-blue-700 bg-blue-50 px-2 py-0.5 rounded">{{ $announcement->course->code }}</span>
                                        @if($announcement->is_pinned)
                                            <span class="text-xs">📌 Pinned</span>
                                        @endif
                                    </div>
                                    <p class="font-medium text-gray-800 mt-1">{{ $announcement->title }}</p>
                                    <p class="text-sm text-gray-600 mt-1 whitespace-pre-line">{{ $announcement->body }}</p>
                                    <p class="text-xs text-gray-400 mt-2">{{ $announcement->poster->name }} &middot; {{ $announcement->created_at->diffForHumans() }}</p>
                                </div>

                                <form method="POST" action="{{ route('announcements.destroy', [$announcement->course, $announcement]) }}"
                                    onsubmit="return lmsConfirm(event, 'Remove this announcement?')" class="shrink-0">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-red-600 hover:underline text-xs">Remove</button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

    </div>
</x-app-layout>

<x-app-layout>
    @if(auth()->user()->isAdmin())
        <x-slot name="header">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Course Catalog
            </h2>
        </x-slot>
    @endif

    @if(auth()->user()->isFaculty())

        <div class="bg-white rounded-xl shadow-lg p-6 lg:p-8">

            @if(session('status'))
                <div class="mb-4 p-3 bg-green-100 text-green-800 rounded-lg text-sm">
                    {{ session('status') }}
                </div>
            @endif

            <div class="flex flex-col md:flex-row md:items-start md:justify-between gap-4 mb-2">
                <div>
                    <h3 class="text-xl font-bold text-gray-800">My Courses</h3>
                    <p class="text-sm text-gray-500 mt-1">Manage your courses, learning materials, activities, and students.</p>
                </div>
                <a href="{{ route('courses.create') }}"
                    class="inline-flex items-center gap-1 bg-gradient-to-r from-green-500 to-blue-500 text-white px-4 py-2 rounded-lg shadow hover:opacity-90 transition text-sm font-semibold shrink-0">
                    + Create Course
                </a>
            </div>

            <form method="GET" action="{{ route('courses.index') }}" class="flex flex-col sm:flex-row gap-3 mt-6">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search courses..."
                    class="flex-1 rounded-lg border-gray-300 text-sm focus:ring-green-500 focus:border-green-500">

                <select name="term" onchange="this.form.submit()"
                    class="rounded-lg border-gray-300 text-sm focus:ring-green-500 focus:border-green-500">
                    <option value="">All Terms</option>
                    @foreach($terms as $term)
                        <option value="{{ $term }}" {{ request('term') === $term ? 'selected' : '' }}>{{ $term }}</option>
                    @endforeach
                </select>

                <select name="status" onchange="this.form.submit()"
                    class="rounded-lg border-gray-300 text-sm focus:ring-green-500 focus:border-green-500">
                    <option value="">All Status</option>
                    <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                    <option value="draft" {{ request('status') === 'draft' ? 'selected' : '' }}>Draft</option>
                    <option value="archived" {{ request('status') === 'archived' ? 'selected' : '' }}>Archived</option>
                </select>

                <button type="submit"
                    class="text-sm font-medium text-gray-700 border rounded-lg px-4 py-2 hover:bg-gray-50 transition">
                    Search
                </button>

                @if(request('search') || request('term') || request('status'))
                    <a href="{{ route('courses.index') }}"
                        class="text-sm font-medium text-blue-600 hover:text-blue-800 hover:underline px-2 py-2">
                        Clear
                    </a>
                @endif
            </form>

            <div class="flex flex-wrap gap-x-8 gap-y-2 mt-6 pt-6 border-t text-sm">
                <span><span class="font-bold text-gray-800">{{ $stats['total'] }}</span> <span class="text-gray-500">Courses</span></span>
                <span><span class="font-bold text-green-600">{{ $stats['active'] }}</span> <span class="text-gray-500">Active</span></span>
                <span><span class="font-bold text-yellow-600">{{ $stats['draft'] }}</span> <span class="text-gray-500">Draft</span></span>
                <span><span class="font-bold text-gray-500">{{ $stats['archived'] }}</span> <span class="text-gray-500">Archived</span></span>
            </div>

            <div class="mt-6 pt-6 border-t">
                @if($courses->isEmpty())
                    <div class="text-center py-10">
                        <p class="text-gray-500 text-sm mb-4">No courses match your filters.</p>
                        <a href="{{ route('courses.create') }}"
                            class="inline-flex items-center gap-1 bg-gradient-to-r from-green-500 to-blue-500 text-white text-sm font-medium px-4 py-2 rounded-lg shadow hover:opacity-90 transition">
                            + Create your first course
                        </a>
                    </div>
                @else
                    <div class="grid md:grid-cols-2 gap-4">
                        @foreach($courses as $course)
                            <div class="border rounded-lg p-4 relative" x-data="{ open: false }">
                                <div class="flex items-start justify-between gap-2">
                                    <div>
                                        <span class="text-xs font-semibold text-blue-700 bg-blue-50 px-2 py-0.5 rounded">📚 {{ $course->code }}</span>
                                        <p class="font-semibold text-gray-800 mt-2">{{ $course->title }}</p>
                                    </div>

                                    <span class="text-xs font-medium px-2 py-0.5 rounded-full shrink-0
                                        {{ $course->status === 'active' ? 'bg-green-100 text-green-700' : ($course->status === 'archived' ? 'bg-gray-100 text-gray-600' : 'bg-yellow-100 text-yellow-700') }}">
                                        {{ ucfirst($course->status) }}
                                    </span>
                                </div>

                                <p class="text-xs text-gray-400 mt-1">{{ $course->term }} {{ $course->school_year }}</p>

                                <p class="text-xs text-gray-500 mt-3">
                                    {{ $course->students_count }} {{ Str::plural('student', $course->students_count) }}
                                    &middot; {{ $course->lessons_count }} {{ Str::plural('lesson', $course->lessons_count) }}
                                    &middot; {{ $course->assignments_count + $course->quizzes_count }} {{ Str::plural('activity', $course->assignments_count + $course->quizzes_count) }}
                                </p>

                                <div class="flex items-center justify-between mt-4">
                                    <a href="{{ route('courses.show', $course) }}"
                                        class="text-xs font-semibold bg-green-700 text-white px-3 py-1.5 rounded-lg hover:bg-green-800 transition">
                                        Open Course &rarr;
                                    </a>

                                    <div class="relative">
                                        <button @click="open = !open" @click.outside="open = false" type="button"
                                            class="text-gray-400 hover:text-gray-700 px-2 text-lg leading-none">
                                            &#8942;
                                        </button>

                                        <div x-show="open" x-cloak
                                            class="absolute right-0 bottom-full mb-1 w-36 bg-white rounded-lg shadow-lg border text-sm z-10 overflow-hidden">
                                            <a href="{{ route('courses.edit', $course) }}" class="block px-3 py-2 hover:bg-gray-50">Edit Course</a>
                                            <form method="POST" action="{{ route('courses.destroy', $course) }}"
                                                onsubmit="return lmsConfirm(event, 'Delete this course? This cannot be undone.')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="w-full text-left px-3 py-2 text-red-600 hover:bg-red-50">Delete Course</button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

        </div>

    @elseif(auth()->user()->isStudent())

        @if($recommended->isNotEmpty())
            <div class="bg-white rounded-xl shadow-lg p-6 lg:p-8 mb-6">
                <h3 class="text-lg font-semibold text-gray-800">Recommended For You</h3>
                <p class="text-sm text-gray-500 mt-1 mb-4">Based on the courses you're enrolled in and what similar students have taken.</p>

                <div class="grid md:grid-cols-2 gap-4">
                    @foreach($recommended as $result)
                        <div class="border rounded-lg p-4">
                            <span class="text-xs font-semibold text-blue-700 bg-blue-50 px-2 py-0.5 rounded">{{ $result->course->code }}</span>
                            <p class="font-medium text-gray-800 mt-2">{{ $result->course->title }}</p>
                            <p class="text-xs text-gray-400 mt-1">{{ $result->course->term }} {{ $result->course->school_year }} &middot; {{ $result->course->faculty->name }}</p>
                            <p class="text-xs text-gray-500 mt-2">
                                @if($result->peer_count > 0)
                                    {{ $result->peer_count }} {{ Str::plural('classmate', $result->peer_count) }} from your other courses {{ $result->peer_count === 1 ? 'is' : 'are' }} also taking this
                                @else
                                    Similar to courses you're already enrolled in
                                @endif
                            </p>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="bg-white rounded-xl shadow-lg p-6 lg:p-8">

            @if(session('status'))
                <div class="mb-4 p-3 bg-green-100 text-green-800 rounded-lg text-sm">
                    {{ session('status') }}
                </div>
            @endif

            <div class="flex flex-col md:flex-row md:items-start md:justify-between gap-4 mb-2">
                <div>
                    <h3 class="text-xl font-bold text-gray-800">My Courses</h3>
                    <p class="text-sm text-gray-500 mt-1">Courses you're enrolled in this semester.</p>
                </div>
                <a href="{{ route('courses.join') }}"
                    class="inline-flex items-center gap-1 bg-gradient-to-r from-green-500 to-blue-500 text-white px-4 py-2 rounded-lg shadow hover:opacity-90 transition text-sm font-semibold shrink-0">
                    🔑 Join a Course
                </a>
            </div>

            <form method="GET" action="{{ route('courses.index') }}" class="flex flex-col sm:flex-row gap-3 mt-6">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search courses..."
                    class="flex-1 rounded-lg border-gray-300 text-sm focus:ring-green-500 focus:border-green-500">

                <select name="term" onchange="this.form.submit()"
                    class="rounded-lg border-gray-300 text-sm focus:ring-green-500 focus:border-green-500">
                    <option value="">All Terms</option>
                    @foreach($terms as $term)
                        <option value="{{ $term }}" {{ request('term') === $term ? 'selected' : '' }}>{{ $term }}</option>
                    @endforeach
                </select>

                <select name="status" onchange="this.form.submit()"
                    class="rounded-lg border-gray-300 text-sm focus:ring-green-500 focus:border-green-500">
                    <option value="">All Status</option>
                    <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                    <option value="archived" {{ request('status') === 'archived' ? 'selected' : '' }}>Archived</option>
                </select>

                <button type="submit"
                    class="text-sm font-medium text-gray-700 border rounded-lg px-4 py-2 hover:bg-gray-50 transition">
                    Search
                </button>

                @if(request('search') || request('term') || request('status'))
                    <a href="{{ route('courses.index') }}"
                        class="text-sm font-medium text-blue-600 hover:text-blue-800 hover:underline px-2 py-2">
                        Clear
                    </a>
                @endif
            </form>

            <div class="flex flex-wrap gap-x-8 gap-y-2 mt-6 pt-6 border-t text-sm">
                <span><span class="font-bold text-gray-800">{{ $stats['total'] }}</span> <span class="text-gray-500">Courses</span></span>
                <span><span class="font-bold text-green-600">{{ $stats['active'] }}</span> <span class="text-gray-500">Active</span></span>
                <span><span class="font-bold text-gray-500">{{ $stats['archived'] }}</span> <span class="text-gray-500">Archived</span></span>
            </div>

            <div class="mt-6 pt-6 border-t">
                @if($courses->isEmpty())
                    <div class="text-center py-10">
                        <p class="text-gray-500 text-sm mb-4">
                            @if(request('search') || request('term') || request('status'))
                                No courses match your filters.
                            @else
                                You are not enrolled in any courses yet.
                            @endif
                        </p>
                        <a href="{{ route('courses.join') }}"
                            class="inline-flex items-center gap-1 bg-gradient-to-r from-green-500 to-blue-500 text-white text-sm font-medium px-4 py-2 rounded-lg shadow hover:opacity-90 transition">
                            🔑 Join a Course
                        </a>
                    </div>
                @else
                    <div class="grid md:grid-cols-2 gap-4">
                        @foreach($courses as $course)
                            <div class="border rounded-lg p-4">
                                <div class="flex items-start justify-between gap-2">
                                    <div>
                                        <span class="text-xs font-semibold text-blue-700 bg-blue-50 px-2 py-0.5 rounded">📚 {{ $course->code }}</span>
                                        <p class="font-semibold text-gray-800 mt-2">{{ $course->title }}</p>
                                    </div>

                                    <span class="text-xs font-medium px-2 py-0.5 rounded-full shrink-0
                                        {{ $course->status === 'active' ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-600' }}">
                                        {{ ucfirst($course->status) }}
                                    </span>
                                </div>

                                <p class="text-xs text-gray-400 mt-1">{{ $course->term }} {{ $course->school_year }} &middot; 🧑‍🏫 {{ $course->faculty->name }}</p>

                                <p class="text-xs text-gray-500 mt-3">
                                    {{ $course->lessons_count }} {{ Str::plural('lesson', $course->lessons_count) }}
                                    &middot; {{ $course->assignments_count + $course->quizzes_count }} {{ Str::plural('activity', $course->assignments_count + $course->quizzes_count) }}
                                </p>

                                <div class="mt-4">
                                    <a href="{{ route('courses.show', $course) }}"
                                        class="text-xs font-semibold bg-green-700 text-white px-3 py-1.5 rounded-lg hover:bg-green-800 transition">
                                        Open Course &rarr;
                                    </a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

        </div>

    @else

        <div class="bg-white rounded-xl shadow-lg p-6 lg:p-8">

            @if(session('status'))
                <div class="mb-4 p-3 bg-green-100 text-green-800 rounded-lg text-sm">
                    {{ session('status') }}
                </div>
            @endif

            @if($courses->isEmpty())
                <p class="text-gray-500 text-sm">No courses yet.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead>
                            <tr class="text-left text-xs font-bold text-gray-400 uppercase border-b">
                                <th class="py-2 pr-4">Code</th>
                                <th class="py-2 pr-4">Title</th>
                                <th class="py-2 pr-4">Faculty</th>
                                <th class="py-2 pr-4">Term</th>
                                <th class="py-2 pr-4">Status</th>
                                <th class="py-2 pr-4"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($courses as $course)
                                <tr class="border-b hover:bg-gray-50">
                                    <td class="py-2 pr-4 font-medium">{{ $course->code }}</td>
                                    <td class="py-2 pr-4">{{ $course->title }}</td>
                                    <td class="py-2 pr-4">{{ $course->faculty->name }}</td>
                                    <td class="py-2 pr-4">{{ $course->term }} {{ $course->school_year }}</td>
                                    <td class="py-2 pr-4">
                                        <span class="px-2 py-0.5 rounded-full text-xs
                                            {{ $course->status === 'active' ? 'bg-green-100 text-green-700' : ($course->status === 'archived' ? 'bg-gray-100 text-gray-600' : 'bg-yellow-100 text-yellow-700') }}">
                                            {{ ucfirst($course->status) }}
                                        </span>
                                    </td>
                                    <td class="py-2 pr-4">
                                        <a href="{{ route('courses.show', $course) }}" class="text-blue-600 hover:underline">View</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

        </div>

    @endif
</x-app-layout>

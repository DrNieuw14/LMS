<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ auth()->user()->isAdmin() ? 'Course Catalog' : 'My Courses' }}
        </h2>
    </x-slot>

    <div class="bg-white rounded-xl shadow-lg p-6 lg:p-8">

        @if(session('status'))
            <div class="mb-4 p-3 bg-green-100 text-green-800 rounded-lg text-sm">
                {{ session('status') }}
            </div>
        @endif

        @if(auth()->user()->isFaculty())
            <div class="mb-6">
                <a href="{{ route('courses.create') }}"
                    class="inline-block bg-gradient-to-r from-green-500 to-blue-500 text-white px-4 py-2 rounded-lg shadow hover:opacity-90">
                    + New Course
                </a>
            </div>
        @endif

        @if($courses->isEmpty())
            <p class="text-gray-500 text-sm">
                @if(auth()->user()->isStudent())
                    You are not enrolled in any courses yet.
                @else
                    No courses yet.
                @endif
            </p>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="text-left text-xs font-bold text-gray-400 uppercase border-b">
                            <th class="py-2 pr-4">Code</th>
                            <th class="py-2 pr-4">Title</th>
                            @if(auth()->user()->isAdmin())
                                <th class="py-2 pr-4">Faculty</th>
                            @endif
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
                                @if(auth()->user()->isAdmin())
                                    <td class="py-2 pr-4">{{ $course->faculty->name }}</td>
                                @endif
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
</x-app-layout>

<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Admin Dashboard
        </h2>
    </x-slot>

    <div class="space-y-6">

        <div class="grid grid-cols-2 md:grid-cols-5 gap-4">
            <div class="bg-white rounded-xl shadow-lg p-4 text-center">
                <p class="text-2xl font-bold text-gray-800">{{ $totalCourses }}</p>
                <p class="text-xs text-gray-500 uppercase">Courses</p>
            </div>
            <div class="bg-white rounded-xl shadow-lg p-4 text-center">
                <p class="text-2xl font-bold text-green-600">{{ $activeCourses }}</p>
                <p class="text-xs text-gray-500 uppercase">Active</p>
            </div>
            <div class="bg-white rounded-xl shadow-lg p-4 text-center">
                <p class="text-2xl font-bold text-gray-800">{{ $totalFaculty }}</p>
                <p class="text-xs text-gray-500 uppercase">Faculty</p>
            </div>
            <div class="bg-white rounded-xl shadow-lg p-4 text-center">
                <p class="text-2xl font-bold text-gray-800">{{ $totalStudents }}</p>
                <p class="text-xs text-gray-500 uppercase">Students</p>
            </div>
            <div class="bg-white rounded-xl shadow-lg p-4 text-center">
                <p class="text-2xl font-bold text-blue-600">{{ $totalEnrollments }}</p>
                <p class="text-xs text-gray-500 uppercase">Enrollments</p>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-lg p-6 lg:p-8">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold text-gray-800">Recent Courses</h3>
                <div class="flex gap-4 text-sm">
                    <a href="{{ route('courses.index') }}" class="text-blue-600 hover:underline">Course Catalog →</a>
                    <a href="{{ route('enrollments.index') }}" class="text-blue-600 hover:underline">Enrollments →</a>
                    <a href="{{ route('reports.index') }}" class="text-blue-600 hover:underline">Reports →</a>
                </div>
            </div>

            @if($recentCourses->isEmpty())
                <p class="text-gray-500 text-sm">No courses yet.</p>
            @else
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="text-left text-xs font-bold text-gray-400 uppercase border-b">
                            <th class="py-2 pr-4">Code</th>
                            <th class="py-2 pr-4">Title</th>
                            <th class="py-2 pr-4">Faculty</th>
                            <th class="py-2 pr-4">Enrolled</th>
                            <th class="py-2 pr-4">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($recentCourses as $course)
                            <tr class="border-b hover:bg-gray-50">
                                <td class="py-2 pr-4"><a href="{{ route('courses.show', $course) }}" class="text-blue-600 hover:underline">{{ $course->code }}</a></td>
                                <td class="py-2 pr-4">{{ $course->title }}</td>
                                <td class="py-2 pr-4">{{ $course->faculty->name }}</td>
                                <td class="py-2 pr-4">{{ $course->students_count }}</td>
                                <td class="py-2 pr-4">{{ ucfirst($course->status) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>

    </div>
</x-app-layout>

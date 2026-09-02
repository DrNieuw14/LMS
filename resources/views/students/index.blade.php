<x-app-layout>

    <div class="bg-white rounded-xl shadow-lg p-6 lg:p-8">

        <div class="flex flex-col md:flex-row md:items-start md:justify-between gap-4 mb-2">
            <div>
                <h3 class="text-xl font-bold text-gray-800">Students</h3>
                <p class="text-sm text-gray-500 mt-1">Every student enrolled across all your courses.</p>
            </div>
        </div>

        <form method="GET" action="{{ route('students.index') }}" class="flex flex-col sm:flex-row gap-3 mt-6">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search name or student number..."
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
                <a href="{{ route('students.index') }}" class="text-sm font-medium text-blue-600 hover:text-blue-800 hover:underline px-2 py-2">
                    Clear
                </a>
            @endif
        </form>

        <div class="flex flex-wrap gap-x-8 gap-y-2 mt-6 pt-6 border-t text-sm">
            <span><span class="font-bold text-gray-800">{{ $stats['total'] }}</span> <span class="text-gray-500">Students</span></span>
            <span><span class="font-bold text-gray-800">{{ $stats['enrollments'] }}</span> <span class="text-gray-500">Enrollments</span></span>
        </div>

        <div class="mt-6 pt-6 border-t">
            @if($students->isEmpty())
                <p class="text-gray-500 text-sm">No students match your filters.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead>
                            <tr class="text-left text-xs font-bold text-gray-400 uppercase border-b">
                                <th class="py-2 pr-4">Name</th>
                                <th class="py-2 pr-4">Student Number</th>
                                <th class="py-2 pr-4">Email</th>
                                <th class="py-2 pr-4">Courses</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($students as $student)
                                <tr class="border-b hover:bg-gray-50">
                                    <td class="py-2 pr-4 font-medium text-gray-800">{{ $student->name }}</td>
                                    <td class="py-2 pr-4 text-gray-600">{{ $student->student_number ?: '—' }}</td>
                                    <td class="py-2 pr-4 text-gray-500">{{ $student->email }}</td>
                                    <td class="py-2 pr-4">
                                        <div class="flex flex-wrap gap-1">
                                            @foreach($student->coursesEnrolled as $course)
                                                <a href="{{ route('courses.show', $course) }}#students"
                                                    class="text-xs font-semibold text-blue-700 bg-blue-50 px-2 py-0.5 rounded hover:bg-blue-100">
                                                    {{ $course->code }}
                                                </a>
                                            @endforeach
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

    </div>
</x-app-layout>

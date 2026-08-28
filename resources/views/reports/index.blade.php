<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Reports
        </h2>
    </x-slot>

    <div class="bg-white rounded-xl shadow-lg p-6 lg:p-8">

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
                            <th class="py-2 pr-4">Enrolled</th>
                            <th class="py-2 pr-4">Assignments</th>
                            <th class="py-2 pr-4">Submission Completion</th>
                            <th class="py-2 pr-4">Avg Grade</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($courses as $course)
                            <tr class="border-b hover:bg-gray-50">
                                <td class="py-2 pr-4 font-medium">{{ $course->code }}</td>
                                <td class="py-2 pr-4">{{ $course->title }}</td>
                                <td class="py-2 pr-4">{{ $course->faculty->name }}</td>
                                <td class="py-2 pr-4">{{ $course->students_count }}</td>
                                <td class="py-2 pr-4">{{ $course->assignments_count }}</td>
                                <td class="py-2 pr-4">{{ $course->completion_rate !== null ? $course->completion_rate.'%' : '—' }}</td>
                                <td class="py-2 pr-4">{{ $course->average_grade_percent !== null ? $course->average_grade_percent.'%' : '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

    </div>
</x-app-layout>

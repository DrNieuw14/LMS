<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Enrollment Management
        </h2>
    </x-slot>

    <div class="bg-white rounded-xl shadow-lg p-6 lg:p-8">

        @if(session('status'))
            <div class="mb-4 p-3 bg-green-100 text-green-800 rounded-lg text-sm">
                {{ session('status') }}
            </div>
        @endif

        @if($errors->any())
            <div class="mb-4 p-3 bg-red-100 text-red-800 rounded-lg text-sm">
                {{ $errors->first() }}
            </div>
        @endif

        <!-- COURSE SELECTOR -->
        <form method="GET" action="{{ route('enrollments.index') }}" class="mb-6 flex items-end gap-3">
            <div class="flex-1 max-w-sm">
                <label class="block text-sm font-medium text-gray-700 mb-1">Select a course</label>
                <select name="course_id" onchange="this.form.submit()"
                    class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm block w-full">
                    <option value="">— Choose a course —</option>
                    @foreach($courses as $course)
                        <option value="{{ $course->id }}" @selected($selectedCourse?->id === $course->id)>
                            {{ $course->code }} — {{ $course->title }} ({{ $course->term }} {{ $course->school_year }})
                        </option>
                    @endforeach
                </select>
            </div>
        </form>

        @if($selectedCourse)

            <!-- ADD STUDENT -->
            <form method="POST" action="{{ route('enrollments.store') }}" class="mb-6 flex items-end gap-3">
                @csrf
                <input type="hidden" name="course_id" value="{{ $selectedCourse->id }}">

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Student Number</label>
                    <input type="text" name="student_number" required placeholder="e.g. 2026-00001"
                        class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm block w-64">
                </div>

                <button type="submit" class="bg-gradient-to-r from-green-500 to-blue-500 text-white px-4 py-2 rounded-lg shadow hover:opacity-90">
                    + Enroll Student
                </button>
            </form>

            <!-- ROSTER -->
            <h3 class="font-semibold text-gray-800 mb-3">
                Roster for {{ $selectedCourse->code }} ({{ $roster->count() }})
            </h3>

            @if($roster->isEmpty())
                <p class="text-gray-500 text-sm">No students enrolled yet.</p>
            @else
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="text-left text-xs font-bold text-gray-400 uppercase border-b">
                            <th class="py-2 pr-4">Name</th>
                            <th class="py-2 pr-4">Student Number</th>
                            <th class="py-2 pr-4">Enrolled</th>
                            <th class="py-2 pr-4"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($roster as $student)
                            <tr class="border-b">
                                <td class="py-2 pr-4">{{ $student->name }}</td>
                                <td class="py-2 pr-4">{{ $student->student_number }}</td>
                                <td class="py-2 pr-4">{{ $student->pivot->enrolled_at?->format('M d, Y') }}</td>
                                <td class="py-2 pr-4">
                                    <form method="POST" action="{{ route('enrollments.destroy', $student->pivot->id) }}"
                                        onsubmit="return lmsConfirm(event, 'Remove this student from the course?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-red-600 hover:underline">Remove</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif

        @else
            <p class="text-gray-500 text-sm">Select a course above to manage its roster.</p>
        @endif

    </div>
</x-app-layout>

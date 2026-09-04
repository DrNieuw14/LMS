<x-app-layout>

    <div class="bg-white rounded-xl shadow-lg p-6 lg:p-8" x-data="studentsPage()">

        <div class="flex flex-col md:flex-row md:items-start md:justify-between gap-4 mb-2">
            <div>
                <h3 class="text-xl font-bold text-gray-800">Students</h3>
                <p class="text-sm text-gray-500 mt-1">
                    {{ $course ? "Every student enrolled in {$course->code}." : 'Every student enrolled across all your courses.' }}
                </p>
            </div>

            @if($course)
                <div class="flex gap-2 shrink-0">
                    <a href="{{ route('students.export', ['course_id' => $course->id]) }}"
                        class="text-sm font-medium text-gray-700 border rounded-lg px-4 py-2 hover:bg-gray-50 transition inline-flex items-center gap-1.5">
                        ⬇ Export
                    </a>
                    <button type="button" @click="addStudentOpen = true"
                        class="text-sm font-medium text-white bg-gradient-to-r from-green-500 to-blue-500 rounded-lg px-4 py-2 shadow hover:opacity-90 transition inline-flex items-center gap-1.5">
                        + Add Student
                    </button>
                </div>
            @endif
        </div>

        @if(session('status'))
            <div class="mt-4 p-3 bg-green-100 text-green-800 rounded-lg text-sm">{{ session('status') }}</div>
        @endif

        <form method="GET" action="{{ route('students.index') }}" class="flex flex-col sm:flex-row gap-3 mt-6">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search name or student number..."
                class="flex-1 rounded-lg border-gray-300 text-sm focus:ring-green-500 focus:border-green-500">

            @if($course)
                <select name="status" onchange="this.form.submit()"
                    class="rounded-lg border-gray-300 text-sm focus:ring-green-500 focus:border-green-500">
                    <option value="all" {{ $status === 'all' ? 'selected' : '' }}>All Status</option>
                    <option value="enrolled" {{ $status === 'enrolled' ? 'selected' : '' }}>Active</option>
                    <option value="dropped" {{ $status === 'dropped' ? 'selected' : '' }}>Dropped</option>
                </select>
            @endif

            <select name="course_id" onchange="this.form.submit()"
                class="rounded-lg border-gray-300 text-sm focus:ring-green-500 focus:border-green-500">
                <option value="">All Courses</option>
                @foreach($courses as $c)
                    <option value="{{ $c->id }}" {{ $course && $course->id === $c->id ? 'selected' : '' }}>{{ $c->code }}</option>
                @endforeach
            </select>

            <button type="submit" class="text-sm font-medium text-gray-700 border rounded-lg px-4 py-2 hover:bg-gray-50 transition">
                Search
            </button>

            @if(request('search') || request('course_id') || (request('status') && request('status') !== 'all'))
                <a href="{{ route('students.index') }}" class="text-sm font-medium text-blue-600 hover:text-blue-800 hover:underline px-2 py-2">
                    Clear
                </a>
            @endif
        </form>

        @if($course)

            <!-- KPI CARDS -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mt-6">
                <div class="border rounded-xl p-4 flex items-center gap-3">
                    <div class="w-11 h-11 rounded-lg bg-green-100 text-green-700 flex items-center justify-center text-lg">👥</div>
                    <div>
                        <p class="text-xl font-bold text-gray-800">{{ $counts['all'] }}</p>
                        <p class="text-xs text-gray-500">Total Students</p>
                    </div>
                </div>
                <div class="border rounded-xl p-4 flex items-center gap-3">
                    <div class="w-11 h-11 rounded-lg bg-blue-100 text-blue-700 flex items-center justify-center text-lg">🎓</div>
                    <div>
                        <p class="text-xl font-bold text-gray-800">{{ $counts['enrolled'] }}</p>
                        <p class="text-xs text-gray-500">Active Students</p>
                    </div>
                </div>
                <div class="border rounded-xl p-4 flex items-center gap-3">
                    <div class="w-11 h-11 rounded-lg bg-orange-100 text-orange-700 flex items-center justify-center text-lg">👤</div>
                    <div>
                        <p class="text-xl font-bold text-gray-800">{{ $counts['dropped'] }}</p>
                        <p class="text-xs text-gray-500">No longer in course</p>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 xl:grid-cols-[1fr_300px] gap-6 mt-6 items-start">

                <div>
                    <!-- TABS -->
                    <div class="border-b flex gap-1 mb-4 text-sm overflow-x-auto">
                        @foreach(['all' => 'All Students', 'enrolled' => 'Active', 'dropped' => 'Dropped'] as $key => $label)
                            <a href="{{ route('students.index', array_filter(['course_id' => $course->id, 'search' => request('search'), 'status' => $key])) }}"
                                class="px-4 py-2 whitespace-nowrap {{ $status === $key ? 'border-b-2 border-blue-500 text-blue-600 font-semibold' : 'text-gray-500' }}">
                                {{ $label }} ({{ $counts[$key] }})
                            </a>
                        @endforeach
                    </div>

                    <form id="rosterForm" method="POST" action="{{ route('enrollments.bulk-destroy') }}"
                        onsubmit="return lmsConfirm(event, 'Remove all selected students from this course?')">
                        @csrf
                        <input type="hidden" name="course_id" value="{{ $course->id }}">

                        @if($roster->isEmpty())
                            <p class="text-gray-500 text-sm">No students match your filters.</p>
                        @else
                            <div class="overflow-x-auto border rounded-lg">
                                <table class="min-w-full text-sm">
                                    <thead class="bg-gray-50">
                                        <tr class="text-left text-xs font-bold text-gray-400 uppercase border-b">
                                            <th class="py-2 pl-4"><input type="checkbox" onclick="document.querySelectorAll('.row-check').forEach(cb => cb.checked = this.checked)"></th>
                                            <th class="py-2 pr-4">Name</th>
                                            <th class="py-2 pr-4">Student Number</th>
                                            <th class="py-2 pr-4">Email</th>
                                            <th class="py-2 pr-4">Status</th>
                                            <th class="py-2 pr-4">Date Enrolled</th>
                                            <th class="py-2 pr-4 text-center">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($roster as $enrollment)
                                            @php($student = $enrollment->student)
                                            <tr class="border-b hover:bg-gray-50">
                                                <td class="py-2 pl-4">
                                                    <input type="checkbox" name="student_ids[]" value="{{ $student->id }}" class="row-check">
                                                </td>
                                                <td class="py-2 pr-4">
                                                    <div class="flex items-center gap-2">
                                                        <div class="w-8 h-8 rounded-full bg-gradient-to-br from-green-500 to-blue-500 text-white text-xs font-bold flex items-center justify-center shrink-0">
                                                            {{ strtoupper(substr($student->name, 0, 1)) }}
                                                        </div>
                                                        <div>
                                                            <p class="font-medium text-gray-800">{{ $student->name }}</p>
                                                            @if($student->username)
                                                                <p class="text-xs text-gray-400">@{{ $student->username }}</p>
                                                            @endif
                                                        </div>
                                                    </div>
                                                </td>
                                                <td class="py-2 pr-4 text-gray-600">{{ $student->student_number ?: '—' }}</td>
                                                <td class="py-2 pr-4 text-gray-500">{{ $student->email }}</td>
                                                <td class="py-2 pr-4">
                                                    <span class="text-xs font-semibold px-2 py-0.5 rounded-full {{ $enrollment->status === 'enrolled' ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-600' }}">
                                                        {{ ucfirst($enrollment->status) }}
                                                    </span>
                                                </td>
                                                <td class="py-2 pr-4 text-gray-500">{{ optional($enrollment->enrolled_at)->format('M d, Y') }}</td>
                                                <td class="py-2 pr-4">
                                                    <div class="flex items-center justify-center gap-3">
                                                        <a href="{{ route('messages.create', ['course_id' => $course->id]) }}" title="Message" class="text-gray-400 hover:text-blue-600">💬</a>
                                                        @if($enrollment->status === 'enrolled')
                                                            <form method="POST" action="{{ route('enrollments.destroy', $enrollment) }}"
                                                                onsubmit="return lmsConfirm(event, 'Remove {{ $student->name }} from this course?')">
                                                                @csrf
                                                                @method('DELETE')
                                                                <button type="submit" title="Remove" class="text-gray-400 hover:text-red-600">🗑</button>
                                                            </form>
                                                        @endif
                                                    </div>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </form>

                    <div class="mt-4">
                        {{ $roster->links() }}
                    </div>
                </div>

                <!-- SIDEBAR -->
                <div class="space-y-6">

                    <div class="border rounded-xl p-5" x-data="{ copied: false }">
                        <p class="font-semibold text-gray-800 mb-1">Enrollment Code</p>
                        <p class="text-xs text-gray-500 mb-3">Share this code with students so they can enroll in this course.</p>
                        <p class="text-2xl font-mono font-bold tracking-widest text-gray-800 text-center border rounded-lg py-3 bg-gray-50">{{ $course->join_code }}</p>
                        <button type="button"
                            @click="navigator.clipboard.writeText('{{ $course->join_code }}'); copied = true; setTimeout(() => copied = false, 1500)"
                            class="w-full mt-3 border rounded-lg px-4 py-2 text-sm hover:bg-gray-50">
                            <span :class="!copied ? '' : 'hidden'">📋 Copy Code</span>
                            <span :class="copied ? '' : 'hidden'">✓ Copied</span>
                        </button>
                    </div>

                    <div class="border rounded-xl p-5 bg-blue-50 border-blue-200">
                        <p class="font-semibold text-blue-900 mb-2">How students can enroll</p>
                        <ol class="text-xs text-blue-800 space-y-1.5 list-decimal list-inside">
                            <li>Share the enrollment code with your students.</li>
                            <li>Students go to "My Courses" and click "Join Course".</li>
                            <li>They enter the code to enroll.</li>
                        </ol>
                    </div>

                    <div class="border rounded-xl p-5 bg-amber-50 border-amber-200">
                        <p class="font-semibold text-amber-900 mb-3">Quick Actions</p>
                        <div class="space-y-2">
                            <a href="{{ route('messages.create', ['course_id' => $course->id]) }}"
                                class="block text-center border rounded-lg px-4 py-2 text-sm bg-white hover:bg-gray-50">
                                💬 Message Students
                            </a>
                            <a href="{{ route('students.export', ['course_id' => $course->id]) }}"
                                class="block text-center border rounded-lg px-4 py-2 text-sm bg-white hover:bg-gray-50">
                                ⬇ Download List
                            </a>
                            <button type="submit" form="rosterForm"
                                class="w-full text-center border border-red-200 rounded-lg px-4 py-2 text-sm bg-white text-red-600 hover:bg-red-50">
                                🗑 Remove Selected
                            </button>
                        </div>
                    </div>

                </div>

            </div>

            <!-- ADD STUDENT MODAL -->
            <div x-show="addStudentOpen" x-cloak class="fixed inset-0 bg-black/50 z-40 flex items-center justify-center p-4" @click.self="addStudentOpen = false">
                <div class="bg-white rounded-xl shadow-xl max-w-sm w-full p-6">
                    <h4 class="font-semibold text-gray-800 mb-1">Add Student</h4>
                    <p class="text-xs text-gray-500 mb-4">Enroll a student directly into {{ $course->code }} by their student number.</p>

                    <form method="POST" action="{{ route('enrollments.store') }}">
                        @csrf
                        <input type="hidden" name="course_id" value="{{ $course->id }}">
                        <input type="text" name="student_number" placeholder="Student number" required
                            class="w-full border-gray-300 rounded-md shadow-sm text-sm mb-1">
                        @error('student_number') <p class="text-red-500 text-xs mb-3">{{ $message }}</p> @enderror

                        <div class="flex justify-end gap-2 mt-4">
                            <button type="button" @click="addStudentOpen = false" class="border px-4 py-2 rounded-lg text-sm text-gray-600 hover:bg-gray-50">Cancel</button>
                            <button type="submit" class="bg-gradient-to-r from-green-500 to-blue-500 text-white px-4 py-2 rounded-lg shadow hover:opacity-90 text-sm font-medium">Add</button>
                        </div>
                    </form>
                </div>
            </div>

        @else

            <div class="flex flex-wrap gap-x-8 gap-y-2 mt-6 pt-6 border-t text-sm">
                <span><span class="font-bold text-gray-800">{{ $stats['total'] }}</span> <span class="text-gray-500">Students</span></span>
                <span><span class="font-bold text-gray-800">{{ $stats['enrollments'] }}</span> <span class="text-gray-500">Enrollments</span></span>
            </div>

            <p class="text-sm text-gray-500 mt-2">Pick a course above to manage its roster, enrollment code, and quick actions.</p>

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
                                                @foreach($student->coursesEnrolled as $c)
                                                    <a href="{{ route('students.index', ['course_id' => $c->id]) }}"
                                                        class="text-xs font-semibold text-blue-700 bg-blue-50 px-2 py-0.5 rounded hover:bg-blue-100">
                                                        {{ $c->code }}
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

        @endif

    </div>

    <script>
        function studentsPage() {
            return { addStudentOpen: {{ $errors->has('student_number') ? 'true' : 'false' }} };
        }
    </script>

</x-app-layout>

<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    {{ $course->code }} — {{ $course->title }}
                </h2>
                <p class="text-sm text-gray-500">{{ $course->term }} {{ $course->school_year }} · Instructor: {{ $course->faculty->name }}</p>
            </div>

            @if(auth()->user()->isAdmin() || (auth()->user()->isFaculty() && $course->isOwnedBy(auth()->user())))
                <a href="{{ route('courses.edit', $course) }}"
                    class="bg-white border px-4 py-2 rounded-lg shadow-sm hover:bg-gray-50 text-sm">
                    ✏️ Edit Course
                </a>
            @endif
        </div>
    </x-slot>

    <div class="bg-white rounded-xl shadow-lg p-6 lg:p-8" x-data="{ tab: 'overview' }">

        @if(session('status'))
            <div class="mb-4 p-3 bg-green-100 text-green-800 rounded-lg text-sm">
                {{ session('status') }}
            </div>
        @endif

        <!-- TABS -->
        <div class="border-b flex gap-1 mb-6 text-sm overflow-x-auto">
            <button @click="tab = 'overview'" :class="tab === 'overview' ? 'border-b-2 border-blue-500 text-blue-600 font-semibold' : 'text-gray-500'" class="px-4 py-2 whitespace-nowrap">Overview</button>
            <button @click="tab = 'materials'" :class="tab === 'materials' ? 'border-b-2 border-blue-500 text-blue-600 font-semibold' : 'text-gray-500'" class="px-4 py-2 whitespace-nowrap">📁 Materials</button>
            <button @click="tab = 'announcements'" :class="tab === 'announcements' ? 'border-b-2 border-blue-500 text-blue-600 font-semibold' : 'text-gray-500'" class="px-4 py-2 whitespace-nowrap">📢 Announcements</button>
            <button @click="tab = 'assignments'" :class="tab === 'assignments' ? 'border-b-2 border-blue-500 text-blue-600 font-semibold' : 'text-gray-500'" class="px-4 py-2 whitespace-nowrap">📝 Assignments</button>
            <button @click="tab = 'quizzes'" :class="tab === 'quizzes' ? 'border-b-2 border-blue-500 text-blue-600 font-semibold' : 'text-gray-500'" class="px-4 py-2 whitespace-nowrap">🧠 Quizzes</button>
            <button @click="tab = 'roster'" :class="tab === 'roster' ? 'border-b-2 border-blue-500 text-blue-600 font-semibold' : 'text-gray-500'" class="px-4 py-2 whitespace-nowrap">👥 Roster ({{ $course->students->count() }})</button>
        </div>

        <!-- OVERVIEW -->
        <div x-show="tab === 'overview'">

            @if($course->isManageableBy(auth()->user()))
                <div class="mb-6 border rounded-lg p-4 bg-gray-50 flex items-center justify-between flex-wrap gap-3"
                    x-data="{ copied: false }">
                    <div>
                        <p class="text-xs font-bold text-gray-400 uppercase mb-1">Class Join Code</p>
                        <p class="text-3xl font-mono font-bold tracking-widest text-gray-800">{{ $course->join_code }}</p>
                        <p class="text-xs text-gray-500 mt-1">Share this code with students — they enter it under "Join a Course" to enroll themselves.</p>
                    </div>

                    <div class="flex items-center gap-2">
                        <button type="button"
                            @click="navigator.clipboard.writeText('{{ $course->join_code }}'); copied = true; setTimeout(() => copied = false, 1500)"
                            class="bg-white border px-3 py-2 rounded-lg shadow-sm hover:bg-gray-50 text-sm">
                            <span x-show="!copied">📋 Copy</span>
                            <span x-show="copied" x-cloak>✓ Copied</span>
                        </button>

                        <form method="POST" action="{{ route('courses.regenerate-join-code', $course) }}"
                            onsubmit="return lmsConfirm(event, 'Generate a new code? The old code will stop working.')">
                            @csrf
                            <button type="submit" class="bg-white border px-3 py-2 rounded-lg shadow-sm hover:bg-gray-50 text-sm">
                                🔄 Regenerate
                            </button>
                        </form>
                    </div>
                </div>
            @endif

            <p class="text-gray-700 whitespace-pre-line">{{ $course->description ?: 'No description provided.' }}</p>
        </div>

        <!-- MATERIALS -->
        <div x-show="tab === 'materials'" x-cloak>

            @if($course->isManageableBy(auth()->user()))
                <div x-data="{ open: false }" class="mb-6">
                    <button @click="open = !open" type="button"
                        class="bg-gradient-to-r from-green-500 to-blue-500 text-white px-4 py-2 rounded-lg shadow hover:opacity-90 text-sm">
                        + Add Material
                    </button>

                    <form x-show="open" x-cloak method="POST" action="{{ route('materials.store', $course) }}" enctype="multipart/form-data"
                        class="mt-4 border rounded-lg p-4 space-y-3 max-w-lg">
                        @csrf

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Title</label>
                            <input type="text" name="title" required class="border-gray-300 rounded-md shadow-sm block w-full">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Section / Week (optional)</label>
                            <input type="text" name="section_label" placeholder="e.g. Week 1" class="border-gray-300 rounded-md shadow-sm block w-full">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Description (optional)</label>
                            <textarea name="description" rows="2" class="border-gray-300 rounded-md shadow-sm block w-full"></textarea>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">File</label>
                            <input type="file" name="file" class="block w-full text-sm">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">or External Link</label>
                            <input type="url" name="external_url" placeholder="https://..." class="border-gray-300 rounded-md shadow-sm block w-full">
                        </div>

                        <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-lg text-sm">Save Material</button>
                    </form>
                </div>
            @endif

            @if($course->materials->isEmpty())
                <p class="text-gray-500 text-sm">No materials posted yet.</p>
            @else
                <div class="space-y-3">
                    @foreach($course->materials as $material)
                        <div class="border rounded-lg p-4 flex justify-between items-start">
                            <div>
                                @if($material->section_label)
                                    <span class="text-xs font-bold text-gray-400 uppercase">{{ $material->section_label }}</span>
                                @endif
                                <p class="font-medium text-gray-800">{{ $material->title }}</p>
                                @if($material->description)
                                    <p class="text-sm text-gray-500">{{ $material->description }}</p>
                                @endif
                                <p class="text-xs text-gray-400 mt-1">Uploaded by {{ $material->uploader->name }} · {{ $material->created_at->diffForHumans() }}</p>
                            </div>

                            <div class="flex items-center gap-3 shrink-0 ml-4">
                                @if($material->file_path)
                                    <a href="{{ route('materials.download', [$course, $material]) }}" class="text-blue-600 hover:underline text-sm">⬇ Download</a>
                                @elseif($material->external_url)
                                    <a href="{{ $material->external_url }}" target="_blank" class="text-blue-600 hover:underline text-sm">🔗 Open Link</a>
                                @endif

                                @if($course->isManageableBy(auth()->user()))
                                    <form method="POST" action="{{ route('materials.destroy', [$course, $material]) }}"
                                        onsubmit="return lmsConfirm(event, 'Remove this material?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-red-600 hover:underline text-sm">Remove</button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- ANNOUNCEMENTS -->
        <div x-show="tab === 'announcements'" x-cloak>

            @if($course->isManageableBy(auth()->user()))
                <div x-data="{ open: false }" class="mb-6">
                    <button @click="open = !open" type="button"
                        class="bg-gradient-to-r from-green-500 to-blue-500 text-white px-4 py-2 rounded-lg shadow hover:opacity-90 text-sm">
                        + Post Announcement
                    </button>

                    <form x-show="open" x-cloak method="POST" action="{{ route('announcements.store', $course) }}"
                        class="mt-4 border rounded-lg p-4 space-y-3 max-w-lg">
                        @csrf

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

                        <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-lg text-sm">Post</button>
                    </form>
                </div>
            @endif

            @if($course->announcements->isEmpty())
                <p class="text-gray-500 text-sm">No announcements yet.</p>
            @else
                <div class="space-y-3">
                    @foreach($course->announcements as $announcement)
                        <div class="border rounded-lg p-4 {{ $announcement->is_pinned ? 'bg-yellow-50 border-yellow-200' : '' }}">
                            <div class="flex justify-between items-start">
                                <p class="font-medium text-gray-800">
                                    @if($announcement->is_pinned) 📌 @endif
                                    {{ $announcement->title }}
                                </p>

                                @if($course->isManageableBy(auth()->user()))
                                    <form method="POST" action="{{ route('announcements.destroy', [$course, $announcement]) }}"
                                        onsubmit="return lmsConfirm(event, 'Remove this announcement?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-red-600 hover:underline text-xs">Remove</button>
                                    </form>
                                @endif
                            </div>
                            <p class="text-sm text-gray-600 mt-1 whitespace-pre-line">{{ $announcement->body }}</p>
                            <p class="text-xs text-gray-400 mt-2">{{ $announcement->poster->name }} · {{ $announcement->created_at->diffForHumans() }}</p>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- ASSIGNMENTS -->
        <div x-show="tab === 'assignments'" x-cloak>

            @if($course->isManageableBy(auth()->user()))
                <a href="{{ route('assignments.create', $course) }}"
                    class="inline-block mb-6 bg-gradient-to-r from-green-500 to-blue-500 text-white px-4 py-2 rounded-lg shadow hover:opacity-90 text-sm">
                    + New Assignment
                </a>
            @endif

            @if($course->assignments->isEmpty())
                <p class="text-gray-500 text-sm">No assignments posted yet.</p>
            @else
                <div class="space-y-3">
                    @foreach($course->assignments as $assignment)
                        <a href="{{ route('assignments.show', [$course, $assignment]) }}"
                            class="block border rounded-lg p-4 hover:bg-gray-50">
                            <div class="flex justify-between items-center">
                                <div>
                                    <p class="font-medium text-gray-800">{{ $assignment->title }}</p>
                                    <p class="text-xs text-gray-400">Due {{ $assignment->due_at->format('M d, Y g:i A') }} · {{ $assignment->max_score }} pts</p>
                                </div>
                                <span class="text-xs {{ $assignment->isPastDue() ? 'text-red-500' : 'text-gray-400' }}">
                                    {{ $assignment->isPastDue() ? 'Past due' : 'Open' }}
                                </span>
                            </div>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- QUIZZES -->
        <div x-show="tab === 'quizzes'" x-cloak>

            @if($course->isManageableBy(auth()->user()))
                <a href="{{ route('quizzes.create', $course) }}"
                    class="inline-block mb-6 bg-gradient-to-r from-green-500 to-blue-500 text-white px-4 py-2 rounded-lg shadow hover:opacity-90 text-sm">
                    + New Quiz
                </a>
            @endif

            @if($course->quizzes->isEmpty())
                <p class="text-gray-500 text-sm">No quizzes posted yet.</p>
            @else
                <div class="space-y-3">
                    @foreach($course->quizzes as $quiz)
                        <a href="{{ auth()->user()->isStudent() ? route('quiz-attempts.take', [$course, $quiz]) : route('quizzes.show', [$course, $quiz]) }}"
                            class="block border rounded-lg p-4 hover:bg-gray-50">
                            <p class="font-medium text-gray-800">{{ $quiz->title }}</p>
                            <p class="text-xs text-gray-400">
                                {{ $quiz->questions()->count() }} questions · {{ $quiz->totalPoints() }} pts · Max attempts: {{ $quiz->max_attempts }}
                                @if($quiz->time_limit_minutes) · {{ $quiz->time_limit_minutes }} min @endif
                            </p>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- ROSTER -->
        <div x-show="tab === 'roster'" x-cloak>
            @if($course->students->isEmpty())
                <p class="text-gray-500 text-sm">No students enrolled yet.</p>
            @else
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="text-left text-xs font-bold text-gray-400 uppercase border-b">
                            <th class="py-2 pr-4">Name</th>
                            <th class="py-2 pr-4">Student Number</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($course->students as $student)
                            <tr class="border-b">
                                <td class="py-2 pr-4">{{ $student->name }}</td>
                                <td class="py-2 pr-4">{{ $student->student_number }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif

            @if(auth()->user()->isAdmin())
                <a href="{{ route('enrollments.index', ['course_id' => $course->id]) }}" class="inline-block mt-4 text-blue-600 hover:underline text-sm">
                    Manage roster →
                </a>
            @endif
        </div>

    </div>
</x-app-layout>

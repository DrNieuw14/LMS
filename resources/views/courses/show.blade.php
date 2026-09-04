@php
    $manageable = $course->isManageableBy(auth()->user());
    $visibleAssignments = $manageable ? $course->assignments : $course->assignments->filter(fn ($a) => $a->isPosted());
    $ungroupedMaterials = $course->materials->whereNull('course_module_id');
    $ungroupedAssignments = $visibleAssignments->whereNull('course_module_id');
    $ungroupedQuizzes = $course->quizzes->whereNull('course_module_id');
    $lessonsCount = $course->materials->count();
    $activitiesCount = $course->assignments->count() + $course->quizzes->count();
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <a href="{{ route('courses.index') }}" class="text-sm text-blue-600 hover:text-blue-800 hover:underline">
                &larr; My Courses
            </a>

            @if($manageable)
                <a href="{{ route('courses.edit', $course) }}"
                    class="bg-white border px-4 py-2 rounded-lg shadow-sm hover:bg-gray-50 text-sm">
                    &#9881; Course Settings
                </a>
            @endif
        </div>
    </x-slot>

    <div class="bg-white rounded-xl shadow-lg p-6 lg:p-8" x-data="{ tab: window.location.hash ? window.location.hash.slice(1) : 'home' }">

        @if(session('status'))
            <div class="mb-4 p-3 bg-green-100 text-green-800 rounded-lg text-sm">
                {{ session('status') }}
            </div>
        @endif

        <h2 class="text-xl font-bold text-gray-800">{{ $course->code }} &ndash; {{ $course->title }}</h2>
        <p class="text-sm text-gray-500 mt-1">
            {{ $course->term }} {{ $course->school_year }}
            @if($course->program) &middot; {{ $course->program }} @endif
            @if($course->year_level) &middot; {{ $course->year_level }} @endif
            @if($course->section) &middot; Section {{ $course->section }} @endif
            @if($course->units) &middot; {{ $course->units }} Units @endif
        </p>
        <p class="text-sm text-gray-500">Faculty: {{ $course->faculty->name }}</p>

        <!-- TABS -->
        <div class="flex gap-1 bg-gray-100 rounded-lg p-1 mt-6 mb-6 overflow-x-auto">
            <button @click="tab = 'home'; history.replaceState(null, '', '#home')"
                :class="tab === 'home' ? 'bg-white shadow text-gray-800' : 'text-gray-500 hover:text-gray-700'"
                class="px-4 py-2 rounded-md text-sm font-medium whitespace-nowrap transition">🏠 Course Home</button>
            <button @click="tab = 'content'; history.replaceState(null, '', '#content')"
                :class="tab === 'content' ? 'bg-white shadow text-gray-800' : 'text-gray-500 hover:text-gray-700'"
                class="px-4 py-2 rounded-md text-sm font-medium whitespace-nowrap transition">📚 Content</button>
            <button @click="tab = 'activities'; history.replaceState(null, '', '#activities')"
                :class="tab === 'activities' ? 'bg-white shadow text-gray-800' : 'text-gray-500 hover:text-gray-700'"
                class="px-4 py-2 rounded-md text-sm font-medium whitespace-nowrap transition">📝 Activities</button>
            @if($manageable)
                <button @click="tab = 'gradebook'; history.replaceState(null, '', '#gradebook')"
                    :class="tab === 'gradebook' ? 'bg-white shadow text-gray-800' : 'text-gray-500 hover:text-gray-700'"
                    class="px-4 py-2 rounded-md text-sm font-medium whitespace-nowrap transition">📊 Gradebook</button>
            @endif
            @if($manageable)
                <button @click="tab = 'students'; history.replaceState(null, '', '#students')"
                    :class="tab === 'students' ? 'bg-white shadow text-gray-800' : 'text-gray-500 hover:text-gray-700'"
                    class="px-4 py-2 rounded-md text-sm font-medium whitespace-nowrap transition">👥 Students ({{ $course->students->count() }})</button>
            @endif
        </div>

        <!-- COURSE HOME -->
        <div :class="tab === 'home' ? '' : 'hidden'">

            @if($manageable)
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
                            <span :class="!copied ? '' : 'hidden'">📋 Copy</span>
                            <span :class="copied ? '' : 'hidden'">✓ Copied</span>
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

            @if($course->schedules->isNotEmpty())
                <p class="text-xs font-bold text-gray-400 uppercase tracking-wide mb-3">Class Schedule</p>
                <div class="border rounded-lg divide-y mb-6">
                    @foreach($course->schedules as $schedule)
                        <div class="p-3 flex items-center justify-between text-sm">
                            <span class="font-medium text-gray-800">
                                {{ $schedule->day_of_week }}
                                <span class="text-xs font-semibold px-2 py-0.5 rounded-full ml-1
                                    {{ $schedule->session_type === 'Laboratory' ? 'bg-orange-100 text-orange-700' : 'bg-blue-100 text-blue-700' }}">
                                    {{ $schedule->session_type === 'Laboratory' ? '🔬 Laboratory' : '🎓 Lecture' }}
                                </span>
                            </span>
                            <span class="text-gray-500">
                                {{ $schedule->timeRangeLabel() ?: 'Time TBA' }}
                                @if($schedule->room) &middot; {{ $schedule->room }} @endif
                            </span>
                        </div>
                    @endforeach
                </div>
            @endif

            <p class="text-xs font-bold text-gray-400 uppercase tracking-wide mb-3">Syllabus</p>

            @if($course->syllabus_path)
                <div class="border rounded-lg p-4 flex items-center justify-between flex-wrap gap-3 mb-3">
                    <div>
                        <p class="font-medium text-gray-800">📄 Course Syllabus</p>
                        <p class="text-xs text-gray-400">This guides the content and schedule for the whole semester.</p>
                    </div>
                    <div class="flex items-center gap-4 shrink-0">
                        <a href="{{ route('courses.syllabus.download', $course) }}" target="_blank" class="text-blue-600 hover:underline text-sm">View</a>

                        @if($manageable)
                            <form method="POST" action="{{ route('courses.syllabus.destroy', $course) }}"
                                onsubmit="return lmsConfirm(event, 'Remove the syllabus?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-red-600 hover:underline text-sm">Remove</button>
                            </form>
                        @endif
                    </div>
                </div>
            @else
                <p class="text-gray-500 text-sm mb-3">No syllabus uploaded yet.</p>
            @endif

            @if($manageable)
                <form method="POST" action="{{ route('courses.syllabus.store', $course) }}" enctype="multipart/form-data"
                    class="flex flex-wrap items-center gap-3 mb-8">
                    @csrf
                    <input type="file" name="syllabus" accept=".pdf,application/pdf" required class="text-sm">
                    <button type="submit" class="bg-blue-600 text-white px-3 py-2 rounded-lg text-sm shrink-0">
                        {{ $course->syllabus_path ? 'Replace Syllabus' : 'Upload Syllabus' }}
                    </button>
                    <span class="text-xs text-gray-400">PDF only, max 20MB</span>
                    <x-input-error :messages="$errors->get('syllabus')" class="w-full" />
                </form>
            @else
                <div class="mb-8"></div>
            @endif

            <p class="text-xs font-bold text-gray-400 uppercase tracking-wide mb-3">Course Overview</p>
            <p class="text-gray-700 whitespace-pre-line mb-6">{{ $course->description ?: 'No description provided.' }}</p>

            <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8">
                <div class="border rounded-xl p-4 text-center">
                    <p class="text-2xl font-bold text-gray-800">{{ $course->students->count() }}</p>
                    <p class="text-xs text-gray-500 uppercase tracking-wide">Students</p>
                </div>
                <div class="border rounded-xl p-4 text-center">
                    <p class="text-2xl font-bold text-gray-800">{{ $lessonsCount }}</p>
                    <p class="text-xs text-gray-500 uppercase tracking-wide">Lessons</p>
                </div>
                <div class="border rounded-xl p-4 text-center">
                    <p class="text-2xl font-bold text-gray-800">{{ $activitiesCount }}</p>
                    <p class="text-xs text-gray-500 uppercase tracking-wide">Activities</p>
                </div>
                @if($manageable)
                    <div class="border rounded-xl p-4 text-center">
                        <p class="text-2xl font-bold {{ $toGradeCount > 0 ? 'text-orange-600' : 'text-gray-800' }}">{{ $toGradeCount }}</p>
                        <p class="text-xs text-gray-500 uppercase tracking-wide">To Grade</p>
                    </div>
                @else
                    <div class="border rounded-xl p-4 text-center">
                        <p class="text-2xl font-bold text-gray-800">{{ $course->announcements->count() }}</p>
                        <p class="text-xs text-gray-500 uppercase tracking-wide">Announcements</p>
                    </div>
                @endif
            </div>

            <p class="text-xs font-bold text-gray-400 uppercase tracking-wide mb-3">📢 Announcements</p>

            @if($manageable)
                <div x-data="{ open: false }" class="mb-6">
                    <button @click="open = !open" type="button"
                        class="bg-gradient-to-r from-green-500 to-blue-500 text-white px-4 py-2 rounded-lg shadow hover:opacity-90 text-sm">
                        + Post Announcement
                    </button>

                    <form :class="open ? '' : 'hidden'" method="POST" action="{{ route('announcements.store', $course) }}"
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

                                @if($manageable)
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

        <!-- CONTENT -->
        <div :class="tab === 'content' ? '' : 'hidden'">

            <div class="flex flex-wrap items-center gap-3 mb-6">
                @if($manageable)
                    <div x-data="{ open: false }">
                        <button @click="open = !open" type="button"
                            class="bg-white border px-4 py-2 rounded-lg shadow-sm hover:bg-gray-50 text-sm">
                            + Add Module
                        </button>

                        <form :class="open ? '' : 'hidden'" method="POST" action="{{ route('modules.store', $course) }}"
                            class="mt-4 border rounded-lg p-4 space-y-3 max-w-md">
                            @csrf
                            <div>
                                <label class="block text-xs font-medium text-gray-700 mb-1">Title</label>
                                <input type="text" name="title" placeholder="e.g. Module 1 – Introduction" required
                                    class="border-gray-300 rounded-md shadow-sm block w-full text-sm">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-700 mb-1">Description (optional)</label>
                                <textarea name="description" rows="2" class="border-gray-300 rounded-md shadow-sm block w-full text-sm"></textarea>
                            </div>
                            <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-lg text-sm">Add Module</button>
                        </form>
                    </div>

                    <div x-data="{ open: false }">
                        <button @click="open = !open" type="button"
                            class="bg-gradient-to-r from-green-500 to-blue-500 text-white px-4 py-2 rounded-lg shadow hover:opacity-90 text-sm">
                            + Add Material
                        </button>

                        <form :class="open ? '' : 'hidden'" method="POST" action="{{ route('materials.store', $course) }}" enctype="multipart/form-data"
                            class="mt-4 border rounded-lg p-4 space-y-3 max-w-lg">
                            @csrf

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Title</label>
                                <input type="text" name="title" required class="border-gray-300 rounded-md shadow-sm block w-full">
                            </div>

                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Type</label>
                                    <select name="type" class="border-gray-300 rounded-md shadow-sm block w-full">
                                        @foreach(\App\Models\CourseMaterial::TYPES as $t)
                                            <option value="{{ $t }}">{{ ucfirst($t) }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Module (optional)</label>
                                    <select name="course_module_id" class="border-gray-300 rounded-md shadow-sm block w-full">
                                        <option value="">No module</option>
                                        @foreach($course->modules as $module)
                                            <option value="{{ $module->id }}">{{ $module->title }}</option>
                                        @endforeach
                                    </select>
                                </div>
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

                @if($course->modules->isNotEmpty())
                    <button type="button" class="ml-auto text-sm text-blue-600 hover:underline"
                        @click="$dispatch('expand-all-modules')">
                        ⤢ Expand All
                    </button>
                @endif
            </div>

            @if($course->modules->isEmpty() && $ungroupedMaterials->isEmpty() && $ungroupedAssignments->isEmpty() && $ungroupedQuizzes->isEmpty())
                <p class="text-gray-500 text-sm">No content posted yet.</p>
            @endif

            @foreach($course->modules as $module)
                @php
                    $moduleMaterials = $course->materials->where('course_module_id', $module->id);
                    $moduleAssignments = $visibleAssignments->where('course_module_id', $module->id);
                    $moduleQuizzes = $course->quizzes->where('course_module_id', $module->id);
                @endphp
                <div class="border rounded-lg mb-4" x-data="{ open: true, editingModule: false, addingMaterial: false }"
                    @expand-all-modules.window="open = true">
                    <div class="flex items-center justify-between gap-3 p-3 bg-gray-50 rounded-t-lg">
                        <div class="min-w-0 cursor-pointer" @click="open = !open">
                            <p class="font-semibold text-gray-800">
                                <span x-text="open ? '▼' : '▶'"></span> {{ $module->title }}
                            </p>
                            @if($module->description)
                                <p class="text-xs text-gray-500 mt-0.5">{{ $module->description }}</p>
                            @endif
                        </div>

                        @if($manageable)
                            <div class="flex items-center gap-4 shrink-0 text-xs">
                                <button type="button" @click="editingModule = true; open = true" class="text-blue-600 hover:underline">✏️ Edit Module</button>
                                <form method="POST" action="{{ route('modules.destroy', [$course, $module]) }}"
                                    onsubmit="return lmsConfirm(event, 'Delete this module? Its content will be kept, ungrouped.')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-red-600 hover:underline">Delete Module</button>
                                </form>
                            </div>
                        @endif
                    </div>

                    <div :class="open ? '' : 'hidden'" class="p-4 space-y-2">

                        @if($manageable)
                            <div :class="editingModule ? '' : 'hidden'" class="border rounded-lg p-4 bg-gray-50 mb-3">
                                <form method="POST" action="{{ route('modules.update', [$course, $module]) }}" class="space-y-3">
                                    @csrf
                                    @method('PUT')
                                    <div>
                                        <label class="block text-xs font-medium text-gray-700 mb-1">Title</label>
                                        <input type="text" name="title" value="{{ $module->title }}" required class="border-gray-300 rounded-md shadow-sm block w-full text-sm">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-gray-700 mb-1">Description</label>
                                        <textarea name="description" rows="2" class="border-gray-300 rounded-md shadow-sm block w-full text-sm">{{ $module->description }}</textarea>
                                    </div>
                                    <div class="flex gap-2">
                                        <button type="submit" class="bg-blue-600 text-white px-3 py-1.5 rounded-lg text-xs">Save</button>
                                        <button type="button" @click="editingModule = false" class="border px-3 py-1.5 rounded-lg text-xs text-gray-600">Cancel</button>
                                    </div>
                                </form>
                            </div>
                        @endif

                        @forelse($moduleMaterials->concat($moduleAssignments)->concat($moduleQuizzes) as $item)
                            @include('courses.partials.content-item', ['item' => $item, 'course' => $course, 'manageable' => $manageable])
                        @empty
                            <p class="text-gray-400 text-sm">No content in this module yet.</p>
                        @endforelse

                        @if($manageable)
                            <div class="text-center pt-2">
                                <button type="button" @click="addingMaterial = true" :class="addingMaterial ? 'hidden' : ''" class="text-blue-600 hover:underline text-sm">
                                    + Add Material to this Module
                                </button>
                            </div>

                            <form :class="addingMaterial ? '' : 'hidden'" method="POST" action="{{ route('materials.store', $course) }}" enctype="multipart/form-data"
                                class="border rounded-lg p-4 space-y-3">
                                @csrf
                                <input type="hidden" name="course_module_id" value="{{ $module->id }}">

                                <div>
                                    <label class="block text-xs font-medium text-gray-700 mb-1">Title</label>
                                    <input type="text" name="title" required class="border-gray-300 rounded-md shadow-sm block w-full text-sm">
                                </div>

                                <div>
                                    <label class="block text-xs font-medium text-gray-700 mb-1">Type</label>
                                    <select name="type" class="border-gray-300 rounded-md shadow-sm block w-full text-sm">
                                        @foreach(\App\Models\CourseMaterial::TYPES as $t)
                                            <option value="{{ $t }}">{{ ucfirst($t) }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div>
                                    <label class="block text-xs font-medium text-gray-700 mb-1">File</label>
                                    <input type="file" name="file" class="block w-full text-sm">
                                </div>

                                <div>
                                    <label class="block text-xs font-medium text-gray-700 mb-1">or External Link</label>
                                    <input type="url" name="external_url" placeholder="https://..." class="border-gray-300 rounded-md shadow-sm block w-full text-sm">
                                </div>

                                <div class="flex gap-2">
                                    <button type="submit" class="bg-blue-600 text-white px-3 py-1.5 rounded-lg text-xs">Save Material</button>
                                    <button type="button" @click="addingMaterial = false" class="border px-3 py-1.5 rounded-lg text-xs text-gray-600">Cancel</button>
                                </div>
                            </form>
                        @endif
                    </div>
                </div>
            @endforeach

            @if($ungroupedMaterials->isNotEmpty() || $ungroupedAssignments->isNotEmpty() || $ungroupedQuizzes->isNotEmpty())
                <div class="border rounded-lg mb-4" x-data="{ open: true }" @expand-all-modules.window="open = true">
                    <div class="flex items-center justify-between p-3 bg-gray-50 rounded-t-lg cursor-pointer" @click="open = !open">
                        <p class="font-semibold text-gray-800">
                            <span x-text="open ? '▼' : '▶'"></span> Ungrouped
                        </p>
                    </div>

                    <div :class="open ? '' : 'hidden'" class="p-4 space-y-2">
                        @foreach($ungroupedMaterials->concat($ungroupedAssignments)->concat($ungroupedQuizzes) as $item)
                            @include('courses.partials.content-item', ['item' => $item, 'course' => $course, 'manageable' => $manageable])
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        <!-- ACTIVITIES -->
        <div :class="tab === 'activities' ? '' : 'hidden'">

            @if($manageable)
                <div class="flex flex-wrap gap-3 mb-6">
                    <a href="{{ route('assignments.create', $course) }}"
                        class="inline-block bg-gradient-to-r from-green-500 to-blue-500 text-white px-4 py-2 rounded-lg shadow hover:opacity-90 text-sm">
                        + New Assessment
                    </a>
                    <a href="{{ route('quizzes.create', $course) }}"
                        class="inline-block bg-gradient-to-r from-green-500 to-blue-500 text-white px-4 py-2 rounded-lg shadow hover:opacity-90 text-sm">
                        + New Quiz / Exam
                    </a>
                </div>
            @endif

            @php
                $allActivities = $visibleAssignments->map(fn ($a) => (object) [
                        'type' => $a->typeMeta()['icon'].' '.$a->typeMeta()['label'], 'badge' => 'bg-blue-100 text-blue-700',
                        'title' => $a->title, 'module' => $a->module?->title,
                        'meta' => ($manageable && $a->available_from ? 'Posts '.$a->available_from->format('M d, Y g:i A').' · ' : '')
                            .'Due '.$a->due_at->format('M d, Y g:i A').' · '.$a->max_score.' pts',
                        'url' => route('assignments.show', [$course, $a]),
                    ])
                    ->concat($course->quizzes->map(fn ($q) => (object) [
                        'type' => $q->typeMeta()['icon'].' '.$q->typeMeta()['label'], 'badge' => 'bg-purple-100 text-purple-700',
                        'title' => $q->title, 'module' => $q->module?->title,
                        'meta' => $q->questions()->count().' questions · Max attempts: '.$q->max_attempts,
                        'url' => auth()->user()->isStudent() ? route('quiz-attempts.take', [$course, $q]) : route('quizzes.show', [$course, $q]),
                    ]));
            @endphp

            @if($allActivities->isEmpty())
                <p class="text-gray-500 text-sm">No activities posted yet.</p>
            @else
                <div class="space-y-3">
                    @foreach($allActivities as $activity)
                        <a href="{{ $activity->url }}" class="block border rounded-lg p-4 hover:bg-gray-50">
                            <div class="flex justify-between items-center gap-3">
                                <div class="min-w-0">
                                    <p class="font-medium text-gray-800 truncate">{{ $activity->title }}</p>
                                    <p class="text-xs text-gray-400">{{ $activity->meta }}@if($activity->module) &middot; {{ $activity->module }} @endif</p>
                                </div>
                                <span class="text-xs font-semibold px-2 py-1 rounded-full shrink-0 {{ $activity->badge }}">{{ $activity->type }}</span>
                            </div>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- GRADEBOOK -->
        @if($manageable)
            <div :class="tab === 'gradebook' ? '' : 'hidden'">
                @if($course->students->isEmpty())
                    <p class="text-gray-500 text-sm">No students enrolled yet.</p>
                @elseif($course->assignments->isEmpty() && $course->quizzes->isEmpty())
                    <p class="text-gray-500 text-sm">No activities to grade yet.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm border-collapse">
                            <thead>
                                <tr class="text-left text-xs font-bold text-gray-400 uppercase border-b">
                                    <th class="py-2 pr-4 sticky left-0 bg-white">Student</th>
                                    @foreach($course->assignments as $assignment)
                                        <th class="py-2 px-3 whitespace-nowrap">{{ $assignment->title }}</th>
                                    @endforeach
                                    @foreach($course->quizzes as $quiz)
                                        <th class="py-2 px-3 whitespace-nowrap">{{ $quiz->title }}</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($course->students as $student)
                                    <tr class="border-b hover:bg-gray-50">
                                        <td class="py-2 pr-4 font-medium sticky left-0 bg-white">{{ $student->name }}</td>

                                        @foreach($course->assignments as $assignment)
                                            @php $submission = $assignment->submissions->firstWhere('student_id', $student->id); @endphp
                                            <td class="py-2 px-3 text-center">
                                                @if(!$submission)
                                                    <span class="text-gray-300">&mdash;</span>
                                                @elseif(is_null($submission->score))
                                                    <span class="text-xs text-amber-600">Pending</span>
                                                @else
                                                    {{ rtrim(rtrim(number_format((float) $submission->score, 2), '0'), '.') }}/{{ rtrim(rtrim(number_format((float) $assignment->max_score, 2), '0'), '.') }}
                                                @endif
                                            </td>
                                        @endforeach

                                        @foreach($course->quizzes as $quiz)
                                            @php
                                                $bestAttempt = $quiz->attempts->where('student_id', $student->id)->sortByDesc('score')->first();
                                            @endphp
                                            <td class="py-2 px-3 text-center">
                                                @if(!$bestAttempt)
                                                    <span class="text-gray-300">&mdash;</span>
                                                @elseif($bestAttempt->needs_manual_grading)
                                                    <span class="text-xs text-amber-600">Pending</span>
                                                @else
                                                    {{ rtrim(rtrim(number_format((float) $bestAttempt->score, 2), '0'), '.') }}/{{ rtrim(rtrim(number_format((float) $bestAttempt->max_possible_score, 2), '0'), '.') }}
                                                @endif
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        @endif

        <!-- STUDENTS -->
        @if($manageable)
            <div :class="tab === 'students' ? '' : 'hidden'">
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
        @endif

    </div>
</x-app-layout>

<x-app-layout>
    <x-slot name="header">
        <div>
            <a href="{{ route('courses.index') }}" class="text-sm text-blue-600 hover:text-blue-800 hover:underline">
                &larr; My Courses
            </a>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight mt-1">Create Course</h2>
            <p class="text-sm text-gray-500">Set up your course information and preferences.</p>
        </div>
    </x-slot>

    {{--
        Tailwind only scans .blade.php files — these status-badge classes are
        also built as JS template strings below, so list them here to
        guarantee they're compiled in (already used the same way in
        courses/index.blade.php).
        bg-green-100 text-green-700 bg-gray-100 text-gray-600 bg-yellow-100 text-yellow-700
    --}}

    @php
        $initialStep = 1;
        if (collect($errors->keys())->contains(fn ($k) => str_starts_with($k, 'schedules'))) {
            $initialStep = 2;
        } elseif (collect($errors->keys())->contains(fn ($k) => str_starts_with($k, 'students'))) {
            $initialStep = 3;
        }
    @endphp

    <div x-data="courseWizard({{ $initialStep }})" x-init="init()">

        <!-- STEPPER -->
        <div class="bg-white rounded-xl shadow-lg p-5 mb-6 overflow-x-auto">
            <div class="flex items-center justify-center gap-1 sm:gap-2 min-w-max">
                <template x-for="(label, idx) in stepLabels" :key="idx">
                    <div class="flex items-center">
                        <button type="button" @click="goStep(idx + 1)" class="flex flex-col items-center gap-1">
                            <span class="w-9 h-9 rounded-full flex items-center justify-center text-sm font-semibold border-2 transition"
                                :class="step === idx + 1 ? 'bg-green-600 border-green-600 text-white' : (furthest > idx + 1 ? 'bg-green-100 border-green-600 text-green-700' : 'border-gray-300 text-gray-400')"
                                x-text="furthest > idx + 1 && step !== idx + 1 ? '✓' : (idx + 1)"></span>
                            <span class="text-xs font-medium whitespace-nowrap" :class="step === idx + 1 ? 'text-green-700' : 'text-gray-500'" x-text="label"></span>
                        </button>
                        <div class="w-8 sm:w-16 h-0.5 mx-1 sm:mx-2" :class="furthest > idx + 1 ? 'bg-green-600' : 'bg-gray-200'" x-show="idx < stepLabels.length - 1"></div>
                    </div>
                </template>
            </div>
        </div>

        <form method="POST" action="{{ route('courses.store') }}"
            @submit="if (!code || !title || !term || !school_year) { $event.preventDefault(); step = 1; furthest = Math.max(furthest, 1); alert('Please fill in Course Code, Title, Semester, and Academic Year before creating the course.'); }">
            @csrf

            <div class="grid grid-cols-1 xl:grid-cols-[1fr_320px] gap-6 items-start">

                <div class="space-y-6">

                    <!-- STEP 1: COURSE INFO -->
                    <div x-show="step === 1" class="bg-white rounded-xl shadow-lg p-6 lg:p-8">
                        <p class="text-xs text-gray-400 mb-1">Step 1 of 4</p>
                        <h3 class="text-lg font-bold text-gray-800">Course Information</h3>
                        <p class="text-sm text-gray-500 mb-6">Provide the basic details about your course.</p>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Course Code <span class="text-red-500">*</span></label>
                                <input type="text" name="code" x-model="code" required placeholder="e.g. CPEN 60"
                                    class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm block w-full">
                                @error('code') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Course Title <span class="text-red-500">*</span></label>
                                <input type="text" name="title" x-model="title" required
                                    class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm block w-full">
                                @error('title') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Course Description</label>
                            <textarea name="description" x-model="description" maxlength="500" rows="3"
                                class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm block w-full"></textarea>
                            <p class="text-xs text-gray-400 text-right mt-1" x-text="description.length + ' / 500'"></p>
                            @error('description') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mb-4">
                            <div class="col-span-2">
                                <label class="block text-sm font-medium text-gray-700 mb-1">Program</label>
                                <input type="text" name="program" x-model="program" placeholder="e.g. BS Computer Engineering"
                                    class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm block w-full">
                                @error('program') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Year Level</label>
                                <select name="year_level" x-model="year_level" class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm block w-full">
                                    <option value="">Select...</option>
                                    @foreach(\App\Models\Course::YEAR_LEVELS as $yl)
                                        <option value="{{ $yl }}">{{ $yl }}</option>
                                    @endforeach
                                </select>
                                @error('year_level') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Section</label>
                                <input type="text" name="section" x-model="section" placeholder="e.g. B"
                                    class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm block w-full">
                                @error('section') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Units</label>
                                <input type="number" name="units" x-model="units" min="1" max="12" placeholder="e.g. 3"
                                    class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm block w-full">
                                @error('units') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Semester <span class="text-red-500">*</span></label>
                                <select name="term" x-model="term" required class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm block w-full">
                                    <option value="">Select...</option>
                                    @foreach(\App\Models\Course::SEMESTERS as $sem)
                                        <option value="{{ $sem }}">{{ $sem }}</option>
                                    @endforeach
                                </select>
                                @error('term') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Academic Year <span class="text-red-500">*</span></label>
                                <input type="text" name="school_year" x-model="school_year" required placeholder="e.g. 2026-2027"
                                    class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm block w-full">
                                @error('school_year') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <div class="mb-2">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                            <select name="status" x-model="status" class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm block w-full sm:max-w-xs">
                                <option value="draft">Draft</option>
                                <option value="active">Active</option>
                                <option value="archived">Archived</option>
                            </select>
                            <p class="text-xs text-gray-400 mt-1" x-show="status === 'draft'">You can publish the course when you're ready.</p>
                            @error('status') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div class="flex justify-end mt-6">
                            <button type="button" @click="next()"
                                class="bg-gradient-to-r from-green-500 to-blue-500 text-white px-5 py-2 rounded-lg shadow hover:opacity-90 text-sm font-medium">
                                Next: Schedule →
                            </button>
                        </div>
                    </div>

                    <!-- STEP 2: SCHEDULE -->
                    <div x-show="step === 2" x-cloak class="bg-white rounded-xl shadow-lg p-6 lg:p-8">
                        <p class="text-xs text-gray-400 mb-1">Step 2 of 4</p>
                        <h3 class="text-lg font-bold text-gray-800">Schedule</h3>
                        <p class="text-sm text-gray-500 mb-6">Add class meeting times (optional — you can also set this up later). Pick every day that shares the same time and room, e.g. Monday + Wednesday at 9:00–10:00 AM.</p>

                        <div class="space-y-3">
                            <template x-for="(row, idx) in schedules" :key="idx">
                                <div class="border rounded-lg p-3 space-y-3" :class="row.session_type === 'Laboratory' ? 'border-l-4 border-l-orange-400' : 'border-l-4 border-l-blue-400'">
                                    <div>
                                        <label class="block text-xs font-medium text-gray-700 mb-1">Session Type</label>
                                        <div class="flex gap-2">
                                            <template x-for="sessionType in sessionTypeOptions" :key="sessionType">
                                                <button type="button" @click="row.session_type = sessionType"
                                                    class="px-3 py-1.5 rounded-lg text-xs font-semibold border transition"
                                                    :class="row.session_type === sessionType
                                                        ? (sessionType === 'Laboratory' ? 'bg-orange-500 border-orange-500 text-white' : 'bg-blue-600 border-blue-600 text-white')
                                                        : 'border-gray-300 text-gray-600 hover:bg-gray-50'"
                                                    x-text="(sessionType === 'Laboratory' ? '🔬 ' : '🎓 ') + sessionType"></button>
                                            </template>
                                        </div>
                                        <input type="hidden" :name="'schedules[' + idx + '][session_type]'" :value="row.session_type">
                                    </div>

                                    <div>
                                        <label class="block text-xs font-medium text-gray-700 mb-1">Days</label>
                                        <div class="flex flex-wrap gap-2">
                                            <template x-for="day in dayOptions" :key="day">
                                                <button type="button" @click="toggleDay(row, day)"
                                                    class="w-11 h-8 rounded-lg text-xs font-semibold border transition"
                                                    :class="row.days.includes(day) ? 'bg-green-600 border-green-600 text-white' : 'border-gray-300 text-gray-600 hover:bg-gray-50'"
                                                    x-text="day.slice(0, 3)"></button>
                                            </template>
                                        </div>
                                        <template x-for="day in row.days" :key="day">
                                            <input type="hidden" :name="'schedules[' + idx + '][days][]'" :value="day">
                                        </template>
                                    </div>

                                    <div class="grid grid-cols-1 sm:grid-cols-[1fr_1fr_1fr_auto] gap-3 items-end">
                                        <div>
                                            <label class="block text-xs font-medium text-gray-700 mb-1">Start Time</label>
                                            <input type="time" :name="'schedules[' + idx + '][start_time]'" x-model="row.start_time"
                                                class="border-gray-300 rounded-md shadow-sm block w-full text-sm">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-medium text-gray-700 mb-1">End Time</label>
                                            <input type="time" :name="'schedules[' + idx + '][end_time]'" x-model="row.end_time"
                                                class="border-gray-300 rounded-md shadow-sm block w-full text-sm">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-medium text-gray-700 mb-1">Room</label>
                                            <input type="text" :name="'schedules[' + idx + '][room]'" x-model="row.room" placeholder="e.g. Room 301"
                                                class="border-gray-300 rounded-md shadow-sm block w-full text-sm">
                                        </div>
                                        <button type="button" @click="removeSchedule(idx)"
                                            class="text-red-500 hover:text-red-700 text-sm px-2 py-2" title="Remove">✕</button>
                                    </div>
                                </div>
                            </template>
                        </div>

                        <button type="button" @click="addSchedule()"
                            class="mt-4 border border-dashed px-4 py-2 rounded-lg text-sm text-gray-600 hover:bg-gray-50 w-full sm:w-auto">
                            + Add Meeting Time
                        </button>

                        <div class="flex justify-between mt-6">
                            <button type="button" @click="prev()" class="border px-5 py-2 rounded-lg text-sm text-gray-700 hover:bg-gray-50">← Back</button>
                            <button type="button" @click="next()"
                                class="bg-gradient-to-r from-green-500 to-blue-500 text-white px-5 py-2 rounded-lg shadow hover:opacity-90 text-sm font-medium">
                                Next: Students →
                            </button>
                        </div>
                    </div>

                    <!-- STEP 3: STUDENTS -->
                    <div x-show="step === 3" x-cloak class="bg-white rounded-xl shadow-lg p-6 lg:p-8">
                        <p class="text-xs text-gray-400 mb-1">Step 3 of 4</p>
                        <h3 class="text-lg font-bold text-gray-800">Students</h3>
                        <p class="text-sm text-gray-500 mb-6">
                            Enroll students now by student number, or skip this — students can always join later using the class join code.
                        </p>

                        <div class="flex gap-2 mb-4">
                            <input type="text" x-model="newStudentNumber" @keydown.enter.prevent="addStudent()" placeholder="Student number"
                                class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm block w-full text-sm">
                            <button type="button" @click="addStudent()"
                                class="bg-gray-800 hover:bg-gray-900 text-white px-4 py-2 rounded-lg text-sm whitespace-nowrap">
                                + Add Student
                            </button>
                        </div>
                        @error('students') <p class="text-red-500 text-xs mb-3">{{ $message }}</p> @enderror

                        <template x-if="students.length === 0">
                            <p class="text-sm text-gray-400 italic">No students added yet.</p>
                        </template>

                        <div class="flex flex-wrap gap-2">
                            <template x-for="(s, idx) in students" :key="idx">
                                <span class="inline-flex items-center gap-2 bg-gray-100 text-gray-700 text-sm px-3 py-1.5 rounded-full">
                                    <input type="hidden" name="students[]" :value="s">
                                    <span x-text="s"></span>
                                    <button type="button" @click="removeStudent(idx)" class="text-gray-400 hover:text-red-600">✕</button>
                                </span>
                            </template>
                        </div>

                        <div class="flex justify-between mt-6">
                            <button type="button" @click="prev()" class="border px-5 py-2 rounded-lg text-sm text-gray-700 hover:bg-gray-50">← Back</button>
                            <button type="button" @click="next()"
                                class="bg-gradient-to-r from-green-500 to-blue-500 text-white px-5 py-2 rounded-lg shadow hover:opacity-90 text-sm font-medium">
                                Next: Review →
                            </button>
                        </div>
                    </div>

                    <!-- STEP 4: REVIEW -->
                    <div x-show="step === 4" x-cloak class="bg-white rounded-xl shadow-lg p-6 lg:p-8">
                        <p class="text-xs text-gray-400 mb-1">Step 4 of 4</p>
                        <h3 class="text-lg font-bold text-gray-800">Review &amp; Create</h3>
                        <p class="text-sm text-gray-500 mb-6">Review all information before creating the course.</p>

                        <div class="space-y-4 text-sm">
                            <div class="border rounded-lg p-4">
                                <p class="text-xs font-bold text-gray-400 uppercase mb-2">Course Information</p>
                                <div class="grid grid-cols-2 gap-y-2">
                                    <p class="text-gray-500">Code</p><p class="font-medium text-gray-800" x-text="code || '—'"></p>
                                    <p class="text-gray-500">Title</p><p class="font-medium text-gray-800" x-text="title || '—'"></p>
                                    <p class="text-gray-500">Program</p><p class="font-medium text-gray-800" x-text="program || '—'"></p>
                                    <p class="text-gray-500">Year Level / Section</p><p class="font-medium text-gray-800" x-text="(year_level || '—') + (section ? ' - ' + section : '')"></p>
                                    <p class="text-gray-500">Units</p><p class="font-medium text-gray-800" x-text="units || '—'"></p>
                                    <p class="text-gray-500">Semester</p><p class="font-medium text-gray-800" x-text="term || '—'"></p>
                                    <p class="text-gray-500">Academic Year</p><p class="font-medium text-gray-800" x-text="school_year || '—'"></p>
                                    <p class="text-gray-500">Status</p><p class="font-medium text-gray-800" x-text="statusLabel()"></p>
                                </div>
                            </div>

                            <div class="border rounded-lg p-4">
                                <p class="text-xs font-bold text-gray-400 uppercase mb-2">Schedule</p>
                                <template x-if="scheduleRows().length === 0">
                                    <p class="text-gray-400 italic">No meeting times added.</p>
                                </template>
                                <ul class="space-y-1">
                                    <template x-for="(row, idx) in scheduleRows()" :key="idx">
                                        <li class="text-gray-700" x-text="row"></li>
                                    </template>
                                </ul>
                            </div>

                            <div class="border rounded-lg p-4">
                                <p class="text-xs font-bold text-gray-400 uppercase mb-2">Students (<span x-text="students.length"></span>)</p>
                                <template x-if="students.length === 0">
                                    <p class="text-gray-400 italic">No students added — they can join later with the class code.</p>
                                </template>
                                <p class="text-gray-700" x-text="students.join(', ')"></p>
                            </div>
                        </div>

                        <div class="flex justify-between mt-6">
                            <button type="button" @click="prev()" class="border px-5 py-2 rounded-lg text-sm text-gray-700 hover:bg-gray-50">← Back</button>
                            <button type="submit"
                                class="bg-gradient-to-r from-green-500 to-blue-500 text-white px-6 py-2 rounded-lg shadow hover:opacity-90 text-sm font-medium">
                                ✓ Create Course
                            </button>
                        </div>
                    </div>

                </div>

                <!-- SIDEBAR -->
                <div class="space-y-6 xl:sticky xl:top-6">

                    <!-- COURSE PREVIEW -->
                    <div class="bg-white rounded-xl shadow-lg overflow-hidden">
                        <p class="text-sm font-semibold text-gray-800 px-5 pt-4 pb-2">Course Preview</p>

                        <div class="mx-5 rounded-xl bg-gradient-to-br from-blue-600 to-green-600 p-5 flex items-center justify-center">
                            <div class="w-16 h-16 rounded-full bg-white/15 border-2 border-white/40 flex flex-col items-center justify-center text-white text-xs font-bold leading-tight text-center">
                                <span x-text="codeParts().a"></span>
                                <span x-text="codeParts().b"></span>
                            </div>
                        </div>

                        <div class="px-5 pt-4 pb-2">
                            <div class="flex items-start justify-between gap-2">
                                <p class="font-bold text-gray-800" x-text="title || 'Untitled Course'"></p>
                                <span class="text-xs font-semibold px-2 py-0.5 rounded-full whitespace-nowrap" :class="statusBadgeClass()" x-text="statusLabel()"></span>
                            </div>
                            <p class="text-xs text-gray-500 mt-0.5">
                                <span x-text="code || '—'"></span> · <span x-text="(units || '—') + ' Units'"></span>
                            </p>
                        </div>

                        <div class="px-5 pb-5 pt-2 space-y-0 text-sm border-t mt-2">
                            <div class="flex justify-between py-2 border-b"><span class="text-gray-500">Program</span><span class="font-medium text-gray-800 text-right" x-text="program || '—'"></span></div>
                            <div class="flex justify-between py-2 border-b"><span class="text-gray-500">Year Level</span><span class="font-medium text-gray-800" x-text="year_level || '—'"></span></div>
                            <div class="flex justify-between py-2 border-b"><span class="text-gray-500">Section</span><span class="font-medium text-gray-800" x-text="section || '—'"></span></div>
                            <div class="flex justify-between py-2 border-b"><span class="text-gray-500">Semester</span><span class="font-medium text-gray-800" x-text="term || '—'"></span></div>
                            <div class="flex justify-between py-2"><span class="text-gray-500">Academic Year</span><span class="font-medium text-gray-800" x-text="school_year || '—'"></span></div>
                        </div>
                    </div>

                    <!-- SETUP PROGRESS -->
                    <div class="bg-white rounded-xl shadow-lg p-5">
                        <h4 class="font-semibold text-gray-800 mb-3">Setup Progress</h4>
                        <div class="flex justify-between text-xs text-gray-500 mb-1">
                            <span x-text="progressPercent() + '% Complete'"></span>
                        </div>
                        <div class="h-2 bg-gray-100 rounded-full overflow-hidden mb-4">
                            <div class="h-full bg-gradient-to-r from-green-500 to-blue-500 transition-all" :style="'width: ' + progressPercent() + '%'"></div>
                        </div>

                        <ul class="space-y-2 text-sm">
                            <template x-for="(label, idx) in stepLabels" :key="idx">
                                <li class="flex items-center gap-2">
                                    <span class="w-5 h-5 rounded-full flex items-center justify-center text-xs shrink-0"
                                        :class="furthest > idx + 1 ? 'bg-green-600 text-white' : (step === idx + 1 ? 'bg-blue-100 text-blue-700 border border-blue-400' : 'bg-gray-100 text-gray-400')"
                                        x-text="furthest > idx + 1 ? '✓' : (idx + 1)"></span>
                                    <span :class="step === idx + 1 ? 'text-gray-800 font-medium' : 'text-gray-500'" x-text="label"></span>
                                </li>
                            </template>
                        </ul>
                    </div>

                    <!-- COURSE SETUP GUIDE -->
                    <div class="bg-white rounded-xl shadow-lg p-5">
                        <h4 class="font-semibold text-gray-800 mb-1">📋 Course Setup Guide</h4>
                        <p class="text-xs text-gray-500 mb-4">Follow these steps to complete your course setup.</p>

                        <div class="space-y-4">
                            <template x-for="(desc, idx) in stepDescriptions" :key="idx">
                                <button type="button" @click="goStep(idx + 1)" class="flex items-start gap-3 text-left w-full rounded-lg p-2 -m-2 hover:bg-gray-50"
                                    :class="step === idx + 1 ? 'bg-green-50' : ''">
                                    <span class="w-6 h-6 rounded-full flex items-center justify-center text-xs font-semibold shrink-0 mt-0.5"
                                        :class="step === idx + 1 ? 'bg-green-600 text-white' : (furthest > idx + 1 ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-400')"
                                        x-text="furthest > idx + 1 && step !== idx + 1 ? '✓' : (idx + 1)"></span>
                                    <span>
                                        <span class="block text-sm font-medium" :class="step === idx + 1 ? 'text-green-700' : 'text-gray-800'" x-text="stepLabels[idx]"></span>
                                        <span class="block text-xs text-gray-500" x-text="desc"></span>
                                    </span>
                                </button>
                            </template>
                        </div>
                    </div>

                </div>

            </div>

        </form>

        <!-- WHAT'S NEXT -->
        <div class="bg-white rounded-xl shadow-lg p-6 mt-6">
            <h4 class="font-semibold text-gray-800">What's Next?</h4>
            <p class="text-sm text-gray-500 mb-4">After creating your course, you can:</p>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="border rounded-lg p-4">
                    <p class="text-2xl mb-1">📄</p>
                    <p class="font-medium text-gray-800 text-sm">Add Content</p>
                    <p class="text-xs text-gray-500 mt-1">Create modules, lessons, and upload materials.</p>
                </div>
                <div class="border rounded-lg p-4">
                    <p class="text-2xl mb-1">📝</p>
                    <p class="font-medium text-gray-800 text-sm">Create Activities</p>
                    <p class="text-xs text-gray-500 mt-1">Add assignments, quizzes, and exams.</p>
                </div>
                <div class="border rounded-lg p-4">
                    <p class="text-2xl mb-1">👥</p>
                    <p class="font-medium text-gray-800 text-sm">Manage Students</p>
                    <p class="text-xs text-gray-500 mt-1">View enrolled students and class progress.</p>
                </div>
                <div class="border rounded-lg p-4">
                    <p class="text-2xl mb-1">📊</p>
                    <p class="font-medium text-gray-800 text-sm">Track Progress</p>
                    <p class="text-xs text-gray-500 mt-1">Monitor performance with learning analytics.</p>
                </div>
            </div>
        </div>

        <div class="flex items-center justify-between mt-6 text-sm">
            <a href="{{ route('courses.index') }}" class="border px-4 py-2 rounded-lg text-gray-600 hover:bg-gray-50 bg-white shadow-sm">Cancel</a>
            <p class="text-gray-400 text-xs">You can always edit these settings later in Course Settings.</p>
        </div>

    </div>

    <script>
        function courseWizard(initialStep) {
            return {
                step: initialStep || 1,
                furthest: initialStep || 1,
                stepLabels: ['Course Info', 'Schedule', 'Students', 'Review'],
                stepDescriptions: [
                    'Add basic course details.',
                    'Add class schedule and meeting times.',
                    'Enroll students to your course.',
                    'Review all information and create course.',
                ],
                code: '{{ old('code') }}',
                title: '{{ old('title') }}',
                description: '{{ old('description') }}',
                program: '{{ old('program') }}',
                year_level: '{{ old('year_level') }}',
                section: '{{ old('section') }}',
                units: '{{ old('units') }}',
                term: '{{ old('term') }}',
                school_year: '{{ old('school_year') }}',
                status: '{{ old('status', 'draft') }}',
                schedules: @js(old('schedules', [])),
                students: @js(old('students', [])),
                newStudentNumber: '',
                dayOptions: @js(\App\Models\CourseSchedule::DAYS),
                sessionTypeOptions: @js(\App\Models\CourseSchedule::SESSION_TYPES),

                init() {
                    this.schedules = this.schedules.map(s => ({
                        session_type: this.sessionTypeOptions.includes(s.session_type) ? s.session_type : 'Lecture',
                        days: Array.isArray(s.days) ? s.days : (s.days ? [s.days] : []),
                        start_time: s.start_time || '',
                        end_time: s.end_time || '',
                        room: s.room || '',
                    }));
                    if (this.schedules.length === 0) {
                        this.addSchedule();
                    }
                },

                goStep(n) {
                    this.step = n;
                    this.furthest = Math.max(this.furthest, n);
                },
                next() {
                    if (this.step === 1 && (!this.code || !this.title || !this.term || !this.school_year)) {
                        alert('Please fill in Course Code, Title, Semester, and Academic Year before continuing.');
                        return;
                    }
                    if (this.step < 4) {
                        this.goStep(this.step + 1);
                    }
                },
                prev() {
                    if (this.step > 1) {
                        this.step--;
                    }
                },

                addSchedule() {
                    this.schedules.push({ session_type: 'Lecture', days: [], start_time: '', end_time: '', room: '' });
                },
                removeSchedule(idx) {
                    this.schedules.splice(idx, 1);
                },
                toggleDay(row, day) {
                    const i = row.days.indexOf(day);
                    if (i === -1) {
                        row.days.push(day);
                    } else {
                        row.days.splice(i, 1);
                    }
                },
                scheduleRows() {
                    return this.schedules
                        .filter(s => s.days.length > 0)
                        .map(s => {
                            let row = (s.session_type === 'Laboratory' ? '🔬 ' : '🎓 ') + s.session_type + ' — ' + s.days.map(d => d.slice(0, 3)).join('/');
                            if (s.start_time && s.end_time) row += ' · ' + s.start_time + ' – ' + s.end_time;
                            if (s.room) row += ' · ' + s.room;
                            return row;
                        });
                },

                addStudent() {
                    const v = this.newStudentNumber.trim();
                    if (v && !this.students.includes(v)) {
                        this.students.push(v);
                    }
                    this.newStudentNumber = '';
                },
                removeStudent(idx) {
                    this.students.splice(idx, 1);
                },

                codeParts() {
                    const match = (this.code || '').trim().match(/^([A-Za-z]+)\s*(\d+)?/);
                    if (!match) {
                        return { a: (this.code || '—').slice(0, 6).toUpperCase(), b: '' };
                    }
                    return { a: (match[1] || '').toUpperCase(), b: match[2] || '' };
                },

                statusLabel() {
                    return this.status === 'active' ? 'Active' : (this.status === 'archived' ? 'Archived' : 'Draft');
                },
                statusBadgeClass() {
                    return this.status === 'active' ? 'bg-green-100 text-green-700'
                        : (this.status === 'archived' ? 'bg-gray-100 text-gray-600' : 'bg-yellow-100 text-yellow-700');
                },

                progressPercent() {
                    return Math.round((this.furthest / 4) * 100);
                },
            }
        }
    </script>
</x-app-layout>

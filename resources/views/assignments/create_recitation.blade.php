@php
    $recitationTypes = ['Oral Recitation', 'Board Work', 'Group Recitation', 'Individual Recitation', 'Impromptu Speech'];
    $participationFocuses = ['Explaining / Reasoning', 'Problem Solving', 'Concept Application', 'Critical Thinking', 'Class Participation'];
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex items-start justify-between gap-4">
            <div>
                <a href="{{ route('activities.index') }}" class="text-sm text-blue-600 hover:text-blue-800 hover:underline">
                    Assessments &amp; Activities
                </a>
                <span class="text-sm text-gray-400"> &rsaquo; Create Recitation</span>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight mt-1">
                    Recitation — {{ $course->code }}
                </h2>
                <p class="text-sm text-gray-500">Record and manage student participation during recitation.</p>
            </div>
            <a href="{{ route('activities.index', ['type' => 'recitation']) }}" class="border px-4 py-2 rounded-lg shadow-sm hover:bg-gray-50 text-sm text-gray-700 shrink-0">
                ← Back to Recitation List
            </a>
        </div>
    </x-slot>

    <x-flow-stepper :steps="[
        ['key' => 'hub', 'icon' => '📋', 'label' => 'Assessments & Activities'],
        ['key' => 'create', 'icon' => '✏️', 'label' => 'Create'],
        ['key' => 'publish', 'icon' => '🚀', 'label' => 'Publish'],
        ['key' => 'monitor', 'icon' => '👀', 'label' => 'Monitor'],
        ['key' => 'grade', 'icon' => '✅', 'label' => 'Grade'],
        ['key' => 'analyze', 'icon' => '📊', 'label' => 'Analyze'],
    ]" current="create" />

    <div x-data="recitationBuilder()" class="mt-6">

        <div class="grid grid-cols-1 xl:grid-cols-[1fr_320px] gap-6 items-start">

            <form method="POST" action="{{ route('assignments.store-recitation', $course) }}" class="space-y-6" @submit="draft = submitAction === 'draft'">
                @csrf
                <input type="hidden" name="save_as_draft" :value="draft ? '1' : ''">

                @if($errors->any())
                    <div class="bg-red-50 border border-red-200 rounded-xl p-4 text-sm text-red-700 space-y-1">
                        @foreach($errors->all() as $error)
                            <p>{{ $error }}</p>
                        @endforeach
                    </div>
                @endif

                <!-- STEP TABS -->
                <div class="bg-white rounded-xl shadow-lg p-3">
                    <div class="flex items-center gap-2 text-sm">
                        <button type="button" @click="step = 1" class="flex items-center gap-2 px-3 py-1.5 rounded-lg" :class="step === 1 ? 'text-green-700 font-semibold' : 'text-gray-500'">
                            <span class="w-6 h-6 rounded-full flex items-center justify-center text-xs" :class="step >= 1 ? 'bg-green-500 text-white' : 'bg-gray-100 text-gray-400'">1</span>
                            Recitation Info
                        </button>
                        <span class="flex-1 h-px bg-gray-200"></span>
                        <button type="button" @click="step = 2" class="flex items-center gap-2 px-3 py-1.5 rounded-lg" :class="step === 2 ? 'text-green-700 font-semibold' : 'text-gray-500'">
                            <span class="w-6 h-6 rounded-full flex items-center justify-center text-xs" :class="step >= 2 ? 'bg-green-500 text-white' : 'bg-gray-100 text-gray-400'">2</span>
                            Students &amp; Scores
                        </button>
                        <span class="flex-1 h-px bg-gray-200"></span>
                        <button type="button" @click="step = 3" class="flex items-center gap-2 px-3 py-1.5 rounded-lg" :class="step === 3 ? 'text-green-700 font-semibold' : 'text-gray-500'">
                            <span class="w-6 h-6 rounded-full flex items-center justify-center text-xs" :class="step >= 3 ? 'bg-green-500 text-white' : 'bg-gray-100 text-gray-400'">3</span>
                            Summary &amp; Save
                        </button>
                    </div>
                </div>

                <!-- STEP 1: RECITATION INFO -->
                <div x-show="step === 1" class="bg-white rounded-xl shadow-lg p-6">
                    <h3 class="font-semibold text-gray-800 mb-4">1. Recitation Information</h3>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Course</label>
                            <input type="text" value="{{ $course->code }} – {{ $course->title }}" disabled class="border-gray-300 rounded-md shadow-sm block w-full bg-gray-50 text-gray-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Topic / Question <span class="text-red-500">*</span></label>
                            <input type="text" name="title" x-model="title" value="{{ old('title') }}" required placeholder="e.g. Simplify the Boolean expression: (A+B)'C + AB'"
                                class="border-gray-300 rounded-md shadow-sm block w-full">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Recitation Date/Time <span class="text-red-500">*</span></label>
                            <input type="text" data-flatpickr name="due_at" x-model="due_at" value="{{ old('due_at') }}" required autocomplete="off"
                                class="border-gray-300 rounded-md shadow-sm block w-full">
                            <x-input-error :messages="$errors->get('due_at')" class="mt-2" />
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Module (optional)</label>
                            <select name="course_module_id" x-model="course_module_id" class="border-gray-300 rounded-md shadow-sm block w-full">
                                <option value="">No module</option>
                                @foreach($modules as $module)
                                    <option value="{{ $module->id }}" {{ (string) old('course_module_id') === (string) $module->id ? 'selected' : '' }}>{{ $module->title }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-4 gap-4 mb-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Recitation Type</label>
                            <select name="recitation_type" x-model="recitationType" class="border-gray-300 rounded-md shadow-sm block w-full">
                                @foreach($recitationTypes as $t)
                                    <option value="{{ $t }}" {{ old('recitation_type') === $t ? 'selected' : '' }}>{{ $t }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Participation Focus</label>
                            <select name="participation_focus" x-model="participationFocus" class="border-gray-300 rounded-md shadow-sm block w-full">
                                @foreach($participationFocuses as $f)
                                    <option value="{{ $f }}" {{ old('participation_focus') === $f ? 'selected' : '' }}>{{ $f }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Max Score <span class="text-red-500">*</span></label>
                            <input type="number" step="0.01" min="0" name="max_score" x-model="maxScore" value="{{ old('max_score', 10) }}" required class="border-gray-300 rounded-md shadow-sm block w-full">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Grading Weight (optional)</label>
                            <div class="relative">
                                <input type="number" step="0.01" min="0" max="100" name="grading_weight" x-model="gradingWeight" value="{{ old('grading_weight') }}" class="border-gray-300 rounded-md shadow-sm block w-full pr-7">
                                <span class="absolute right-3 top-2 text-gray-400 text-sm">%</span>
                            </div>
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Instructions / Guide for the Recitation (visible to students)</label>
                        <textarea name="description" x-model="description" rows="2" class="border-gray-300 rounded-md shadow-sm block w-full">{{ old('description') }}</textarea>
                    </div>

                    <div class="flex justify-end mt-6">
                        <button type="button" @click="step = 2" class="bg-gradient-to-r from-green-500 to-blue-500 text-white px-5 py-2 rounded-lg shadow hover:opacity-90 text-sm font-medium">
                            Next: Students &amp; Scores →
                        </button>
                    </div>
                </div>

                <!-- STEP 2: STUDENTS & SCORES -->
                <div x-show="step === 2" class="bg-white rounded-xl shadow-lg p-6">
                    <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                        <h3 class="font-semibold text-gray-800">2. Students &amp; Participation Scores</h3>
                        <input type="text" x-model="search" placeholder="Search student..." class="border-gray-300 rounded-lg text-sm w-56">
                    </div>

                    <div class="overflow-x-auto border rounded-lg">
                        <table class="min-w-full text-sm">
                            <thead class="bg-gray-50 text-xs text-gray-500 uppercase">
                                <tr class="text-left">
                                    <th class="p-2">#</th>
                                    <th class="p-2">Student ID</th>
                                    <th class="p-2">Student Name</th>
                                    <th class="p-2">Participation</th>
                                    <th class="p-2">Score</th>
                                    <th class="p-2">Remarks (optional)</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y">
                                <template x-for="(p, index) in filteredParticipants()" :key="p.student_id">
                                    <tr>
                                        <td class="p-2 text-gray-400" x-text="p.rowNumber"></td>
                                        <td class="p-2 text-gray-600" x-text="p.student_number"></td>
                                        <td class="p-2 font-medium text-gray-800" x-text="p.name"></td>
                                        <td class="p-2">
                                            <select :name="'participants[' + p.originalIndex + '][participation_level]'" x-model="p.participation_level" class="border-gray-300 rounded-md text-xs">
                                                <option value="">— Not recorded —</option>
                                                @foreach(\App\Models\Assignment::PARTICIPATION_LEVELS as $key => $meta)
                                                    <option value="{{ $key }}">{{ $meta['label'] }}</option>
                                                @endforeach
                                            </select>
                                        </td>
                                        <td class="p-2">
                                            <input type="hidden" :name="'participants[' + p.originalIndex + '][student_id]'" :value="p.student_id">
                                            <input type="number" step="0.01" min="0" :max="maxScore" :name="'participants[' + p.originalIndex + '][score]'" x-model="p.score" class="border-gray-300 rounded-md text-sm w-20">
                                            <span class="text-xs text-gray-400">/ <span x-text="maxScore"></span></span>
                                        </td>
                                        <td class="p-2">
                                            <input type="text" :name="'participants[' + p.originalIndex + '][remarks]'" x-model="p.remarks" class="border-gray-300 rounded-md text-sm block w-full">
                                        </td>
                                    </tr>
                                </template>
                                <tr x-show="filteredParticipants().length === 0">
                                    <td colspan="6" class="p-4 text-center text-gray-400 text-sm">No students match your search.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <p class="text-xs text-gray-400 mt-2">
                        <span x-text="recordedCount()"></span> of <span x-text="participants.length"></span> students recorded. Leave a row blank to record it later.
                    </p>

                    <div class="flex justify-between mt-6">
                        <button type="button" @click="step = 1" class="border px-5 py-2 rounded-lg text-sm text-gray-700 hover:bg-gray-50">← Back</button>
                        <button type="button" @click="step = 3" class="bg-gradient-to-r from-green-500 to-blue-500 text-white px-5 py-2 rounded-lg shadow hover:opacity-90 text-sm font-medium">
                            Next: Summary &amp; Save →
                        </button>
                    </div>
                </div>

                <!-- STEP 3: SUMMARY & SAVE -->
                <div x-show="step === 3" class="bg-white rounded-xl shadow-lg p-6">
                    <h3 class="font-semibold text-gray-800 mb-4">3. Summary &amp; Save</h3>

                    <div class="space-y-2 text-sm mb-6">
                        <p><span class="text-gray-500">Topic / Question:</span> <span class="font-medium text-gray-800" x-text="title || '—'"></span></p>
                        <p><span class="text-gray-500">Date/Time:</span> <span class="font-medium text-gray-800" x-text="due_at || '—'"></span></p>
                        <p><span class="text-gray-500">Type:</span> <span class="font-medium text-gray-800" x-text="recitationType"></span></p>
                        <p><span class="text-gray-500">Max Score:</span> <span class="font-medium text-gray-800" x-text="(maxScore || '0') + ' points'"></span></p>
                        <p><span class="text-gray-500">Students Recorded:</span> <span class="font-medium text-gray-800" x-text="recordedCount() + ' of ' + participants.length"></span></p>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-3 pt-4 border-t">
                        <a href="{{ route('courses.show', $course) }}" class="px-4 py-2 rounded-lg border text-gray-600 hover:bg-gray-50 text-sm">Cancel</a>
                        <div class="flex gap-2">
                            <button type="submit" @click="submitAction = 'draft'" class="border px-5 py-2 rounded-lg text-sm text-gray-700 hover:bg-gray-50 font-medium">
                                💾 Save as Draft
                            </button>
                            <button type="submit" @click="submitAction = 'publish'" class="bg-gradient-to-r from-green-500 to-blue-500 text-white px-6 py-2 rounded-lg shadow hover:opacity-90 text-sm font-medium">
                                ✅ Record Recitation
                            </button>
                        </div>
                    </div>
                </div>
            </form>

            <!-- SIDEBAR -->
            <div class="space-y-6 xl:sticky xl:top-6">
                <div class="bg-white rounded-xl shadow-lg p-5">
                    <h4 class="font-semibold text-gray-800 mb-3">Recitation Summary</h4>
                    <div class="space-y-2.5 text-sm">
                        <div class="flex justify-between gap-3"><span class="text-gray-500 shrink-0">Course</span><span class="font-medium text-gray-800">{{ $course->code }}</span></div>
                        <div class="flex justify-between gap-3"><span class="text-gray-500 shrink-0">Topic / Question</span><span class="font-medium text-gray-800 text-right truncate max-w-[10rem]" x-text="title || '—'"></span></div>
                        <div class="flex justify-between gap-3"><span class="text-gray-500 shrink-0">Date/Time</span><span class="font-medium text-gray-800 text-right" x-text="due_at || '—'"></span></div>
                        <div class="flex justify-between gap-3"><span class="text-gray-500 shrink-0">Type</span><span class="font-medium text-gray-800 text-right" x-text="recitationType"></span></div>
                        <div class="flex justify-between gap-3"><span class="text-gray-500 shrink-0">Max Score</span><span class="font-medium text-gray-800" x-text="(maxScore || '0') + ' points'"></span></div>
                        <div class="flex justify-between gap-3"><span class="text-gray-500 shrink-0">Grading Weight</span><span class="font-medium text-gray-800" x-text="gradingWeight ? gradingWeight + '%' : '—'"></span></div>
                        <div class="flex justify-between gap-3"><span class="text-gray-500 shrink-0">Total Students</span><span class="font-medium text-gray-800">{{ $course->students->count() }}</span></div>
                        <div class="flex justify-between gap-3"><span class="text-gray-500 shrink-0">Status</span><span class="font-semibold px-2 py-0.5 rounded-full" :class="draft ? 'bg-amber-100 text-amber-700' : 'bg-green-100 text-green-700'" x-text="draft ? 'Draft' : 'Recording'"></span></div>
                    </div>
                </div>

                <div class="bg-white rounded-xl shadow-lg p-5">
                    <h4 class="font-semibold text-gray-800 mb-3">🎯 Participation Legend</h4>
                    <div class="space-y-2 text-xs">
                        @foreach(\App\Models\Assignment::PARTICIPATION_LEVELS as $key => $meta)
                            @php($dotClass = ['green' => 'bg-green-500', 'blue' => 'bg-blue-500', 'amber' => 'bg-amber-500', 'purple' => 'bg-purple-500', 'red' => 'bg-red-500'][$meta['color']])
                            <div class="flex items-start gap-2">
                                <span class="w-2.5 h-2.5 rounded-full mt-1 shrink-0 {{ $dotClass }}"></span>
                                <span>
                                    <span class="font-semibold text-gray-700">{{ $meta['label'] }}</span>
                                    <span class="block text-gray-400">{{ $meta['description'] }}</span>
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="bg-amber-50 border border-amber-200 rounded-xl p-5">
                    <p class="text-sm font-semibold text-amber-900 mb-2">💡 Tips for Effective Recitation</p>
                    <ul class="space-y-1.5 text-xs text-amber-800">
                        <li>✔️ Prepare clear and challenging questions.</li>
                        <li>✔️ Encourage all students to participate.</li>
                        <li>✔️ Be fair and consistent in scoring.</li>
                        <li>✔️ Give constructive feedback.</li>
                        <li>✔️ Record remarks to track improvement.</li>
                    </ul>
                </div>
            </div>

        </div>
    </div>

    <script>
        function recitationBuilder() {
            return {
                step: 1,
                title: '{{ old('title') }}',
                description: '{{ old('description') }}',
                course_module_id: '{{ old('course_module_id') }}',
                due_at: '{{ old('due_at') }}',
                recitationType: '{{ old('recitation_type', $recitationTypes[0]) }}',
                participationFocus: '{{ old('participation_focus', $participationFocuses[0]) }}',
                maxScore: '{{ old('max_score', 10) }}',
                gradingWeight: '{{ old('grading_weight') }}',
                draft: false,
                submitAction: 'publish',
                search: '',

                participants: @js($course->students->values()->map(fn ($s, $i) => [
                    'originalIndex' => $i,
                    'rowNumber' => $i + 1,
                    'student_id' => $s->id,
                    'student_number' => $s->student_number,
                    'name' => $s->name,
                    'participation_level' => '',
                    'score' => '',
                    'remarks' => '',
                ])),

                filteredParticipants() {
                    if (! this.search.trim()) return this.participants;
                    const q = this.search.trim().toLowerCase();
                    return this.participants.filter(p => p.name.toLowerCase().includes(q) || (p.student_number ?? '').toLowerCase().includes(q));
                },
                recordedCount() {
                    return this.participants.filter(p => p.participation_level || (p.score !== '' && p.score !== null)).length;
                },
            }
        }
    </script>
</x-app-layout>

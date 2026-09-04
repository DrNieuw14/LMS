<x-app-layout>
    <x-slot name="header">
        <div>
            <a href="{{ route('activities.index') }}" class="text-sm text-blue-600 hover:text-blue-800 hover:underline">
                Assessments &amp; Activities
            </a>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight mt-1">
                New {{ \App\Models\Assignment::TYPE_META[$presetType ?? 'assignment']['label'] ?? 'Assignment' }} — {{ $course->code }}
            </h2>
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

    <div x-data="assignmentBuilder()" class="mt-6">
    <div class="grid grid-cols-1 xl:grid-cols-[1fr_320px] gap-6 items-start">

        <div class="space-y-6">

            <!-- ACTION BAR -->
            <div class="bg-white rounded-xl shadow-lg p-4 flex flex-wrap items-center justify-between gap-3">
                <p class="text-sm text-gray-500">Fill in the details below, then post it or save it as a draft.</p>
                <span class="text-xs font-semibold px-3 py-1 rounded-full"
                    :class="draft ? 'bg-amber-100 text-amber-700' : 'bg-green-100 text-green-700'"
                    x-text="draft ? 'Draft — Not published' : 'Will publish immediately'"></span>
            </div>

            <form method="POST" action="{{ route('assignments.store', $course) }}" class="space-y-6">
                @csrf

                <!-- 1. BASIC INFORMATION -->
                <div class="bg-white rounded-xl shadow-lg p-6">
                    <h3 class="font-semibold text-gray-800 mb-4">1. Basic Information</h3>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Type</label>
                            <select name="type" x-model="type" required class="border-gray-300 rounded-md shadow-sm block w-full">
                                <optgroup label="Essential">
                                    @foreach(array_diff(\App\Models\Assignment::ESSENTIAL_TYPES, ['performance_task', 'problem_set', 'recitation', 'case_study', 'survey']) as $t)
                                        @php($meta = \App\Models\Assignment::TYPE_META[$t])
                                        <option value="{{ $t }}" {{ old('type', $presetType ?? 'assignment') === $t ? 'selected' : '' }}>
                                            {{ $meta['icon'] }} {{ $meta['label'] }} — {{ $meta['description'] }}
                                        </option>
                                    @endforeach
                                </optgroup>
                                @if(count(\App\Models\Assignment::ADVANCED_TYPES))
                                    <optgroup label="Coming soon">
                                        @foreach(\App\Models\Assignment::ADVANCED_TYPES as $t)
                                            @php($meta = \App\Models\Assignment::TYPE_META[$t])
                                            <option value="{{ $t }}" disabled>
                                                {{ $meta['icon'] }} {{ $meta['label'] }} — soon to development
                                            </option>
                                        @endforeach
                                    </optgroup>
                                @endif
                            </select>
                            @error('type') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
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

                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Title <span class="text-red-500">*</span></label>
                        <input type="text" name="title" x-model="title" value="{{ old('title') }}" required class="border-gray-300 rounded-md shadow-sm block w-full">
                        @error('title') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Description</label>
                        <textarea name="description" x-model="description" rows="2" class="border-gray-300 rounded-md shadow-sm block w-full">{{ old('description') }}</textarea>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Instructions</label>
                        <textarea name="instructions" x-model="instructions" rows="4" class="border-gray-300 rounded-md shadow-sm block w-full"
                            placeholder="What should students do to complete this?"></textarea>
                        <p class="text-xs text-gray-400 text-right mt-1" x-text="wordCount() + ' words'"></p>
                    </div>
                </div>

                <!-- DISCUSSION SETTINGS (discussion type only) -->
                <div class="bg-white rounded-xl shadow-lg p-6" x-show="type === 'discussion'" x-cloak>
                    <h3 class="font-semibold text-gray-800 mb-1">💬 Discussion Settings</h3>
                    <p class="text-xs text-gray-400 mb-4">Extra participation rules for this discussion.</p>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
                        <label class="flex items-start gap-2 text-sm text-gray-700 border rounded-lg p-3">
                            <input type="checkbox" name="require_initial_post" value="1" x-model="requireInitialPost" class="mt-0.5">
                            <span>
                                <span class="block font-medium">Require Initial Post</span>
                                <span class="block text-xs text-gray-400">Students must post before seeing other replies</span>
                            </span>
                        </label>

                        <label class="flex items-start gap-2 text-sm text-gray-700 border rounded-lg p-3">
                            <input type="checkbox" name="allow_attachments" value="1" x-model="allowAttachments" class="mt-0.5">
                            <span>
                                <span class="block font-medium">Allow Attachments</span>
                                <span class="block text-xs text-gray-400">Students can attach files to their posts</span>
                            </span>
                        </label>
                    </div>

                    <div class="max-w-xs">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Minimum Replies</label>
                        <input type="number" min="0" max="20" name="min_replies" x-model="minReplies"
                            class="border-gray-300 rounded-md shadow-sm block w-full">
                        <p class="text-xs text-gray-400 mt-1">Replies to classmates shown as a target — not enforced, just tracked.</p>
                        @error('min_replies') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>

                <!-- 2. AVAILABILITY -->
                <div class="bg-white rounded-xl shadow-lg p-6">
                    <h3 class="font-semibold text-gray-800 mb-4">2. Availability</h3>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Post Date/Time (optional)</label>
                            <input type="text" data-flatpickr name="available_from" x-model="available_from" value="{{ old('available_from') }}"
                                placeholder="Posted immediately" autocomplete="off"
                                class="border-gray-300 rounded-md shadow-sm block w-full">
                            <p class="text-xs text-gray-400 mt-1">Leave blank to make this visible to students right away.</p>
                            @error('available_from') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Due Date/Time <span class="text-red-500">*</span></label>
                            <input type="text" data-flatpickr name="due_at" x-model="due_at" value="{{ old('due_at') }}" required autocomplete="off"
                                class="border-gray-300 rounded-md shadow-sm block w-full">
                            @error('due_at') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>

                <!-- 3. GRADING & OPTIONS -->
                <div class="bg-white rounded-xl shadow-lg p-6">
                    <h3 class="font-semibold text-gray-800 mb-4">3. Grading &amp; Options</h3>

                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Max Score <span class="text-red-500">*</span></label>
                        <input type="number" step="0.01" min="0" name="max_score" x-model="max_score" value="{{ old('max_score', 100) }}" required
                            class="border-gray-300 rounded-md shadow-sm block w-full max-w-xs">
                        @error('max_score') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div class="space-y-2">
                        <label class="flex items-center gap-2 text-sm text-gray-700">
                            <input type="checkbox" name="allow_late" value="1" x-model="allowLate" checked>
                            Allow late submissions
                        </label>

                        <label class="flex items-center gap-2 text-sm text-gray-700">
                            <input type="checkbox" name="save_as_draft" value="1" x-model="draft">
                            Save as draft (hidden from students until you publish it)
                        </label>
                    </div>
                </div>

                <!-- BOTTOM ACTION BAR -->
                <div class="bg-white rounded-xl shadow-lg p-4 flex flex-wrap items-center justify-between gap-3">
                    <a href="{{ route('courses.show', $course) }}" class="px-4 py-2 rounded-lg border text-gray-600 hover:bg-gray-50 text-sm">Cancel</a>
                    <p class="text-xs text-gray-400 hidden sm:block">You can save this as a draft or publish it immediately.</p>
                    <button type="submit" class="bg-gradient-to-r from-green-500 to-blue-500 text-white px-6 py-2 rounded-lg shadow hover:opacity-90 text-sm font-medium">
                        <span x-text="draft ? '💾 Save as Draft' : '✅ Post Assignment'"></span>
                    </button>
                </div>
            </form>

        </div>

        <!-- SIDEBAR -->
        <div class="space-y-6 xl:sticky xl:top-6">

            <div class="bg-white rounded-xl shadow-lg p-5">
                <h4 class="font-semibold text-gray-800 mb-3">Assignment Summary</h4>
                <div class="space-y-2.5 text-sm">
                    <div class="flex justify-between gap-3">
                        <span class="text-gray-500 shrink-0">Type</span>
                        <span class="font-medium text-gray-800 text-right" x-text="typeLabel()"></span>
                    </div>
                    <div class="flex justify-between gap-3">
                        <span class="text-gray-500 shrink-0">Module</span>
                        <span class="font-medium text-gray-800 text-right" x-text="moduleLabel()"></span>
                    </div>
                    <div class="flex justify-between gap-3">
                        <span class="text-gray-500 shrink-0">Post Date</span>
                        <span class="font-medium text-gray-800 text-right" x-text="available_from || 'Immediately'"></span>
                    </div>
                    <div class="flex justify-between gap-3">
                        <span class="text-gray-500 shrink-0">Due Date</span>
                        <span class="font-medium text-gray-800 text-right" x-text="due_at || '—'"></span>
                    </div>
                    <div class="flex justify-between gap-3">
                        <span class="text-gray-500 shrink-0">Max Score</span>
                        <span class="font-medium text-gray-800 text-right" x-text="(max_score || '0') + ' points'"></span>
                    </div>
                    <div class="flex justify-between gap-3">
                        <span class="text-gray-500 shrink-0">Late Submission</span>
                        <span class="font-medium text-gray-800 text-right" x-text="allowLate ? 'Allowed' : 'Not allowed'"></span>
                    </div>
                    <div class="flex justify-between gap-3">
                        <span class="text-gray-500 shrink-0">Grade Release</span>
                        <span class="font-medium text-gray-800 text-right" x-text="typeMeta[type]?.grading || '—'"></span>
                    </div>
                </div>
            </div>

            <div class="bg-blue-50 border border-blue-200 rounded-xl p-5">
                <p class="text-sm font-semibold text-blue-900 mb-1">ℹ️ Student View</p>
                <p class="text-xs text-blue-800">This is how students will see the assignment once it's posted — the title, instructions, and due date shown above.</p>
            </div>

            <div class="bg-green-50 border border-green-200 rounded-xl p-5">
                <p class="text-sm font-semibold text-green-900 mb-1">✅ After Posting</p>
                <p class="text-xs text-green-800">Students will be able to view and submit this assignment based on the availability dates, and will be notified automatically.</p>
            </div>

        </div>

    </div>
    </div>

    <script>
        function assignmentBuilder() {
            return {
                type: '{{ old('type', $presetType ?? 'assignment') }}',
                title: '{{ old('title') }}',
                description: '{{ old('description') }}',
                instructions: '{{ old('instructions') }}',
                available_from: '{{ old('available_from') }}',
                due_at: '{{ old('due_at') }}',
                max_score: '{{ old('max_score', 100) }}',
                course_module_id: '{{ old('course_module_id') }}',
                allowLate: true,
                draft: false,
                requireInitialPost: {{ old('require_initial_post') ? 'true' : 'false' }},
                minReplies: '{{ old('min_replies', 0) }}',
                allowAttachments: {{ old('allow_attachments', true) ? 'true' : 'false' }},

                typeMeta: @js(\App\Models\Assignment::TYPE_META),
                moduleLabels: @js($modules->mapWithKeys(fn ($m) => [(string) $m->id => $m->title])),

                typeLabel() {
                    return this.typeMeta[this.type]?.label || '—';
                },
                moduleLabel() {
                    return this.moduleLabels[this.course_module_id] || 'No module';
                },
                wordCount() {
                    return this.instructions.trim() === '' ? 0 : this.instructions.trim().split(/\s+/).length;
                },
            }
        }
    </script>
</x-app-layout>

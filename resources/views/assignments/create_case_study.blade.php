<x-app-layout>
    <x-slot name="header">
        <div>
            <a href="{{ route('activities.index') }}" class="text-sm text-blue-600 hover:text-blue-800 hover:underline">
                Assessments &amp; Activities
            </a>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight mt-1">
                📑 Create Case Study — {{ $course->code }}
            </h2>
            <p class="text-sm text-gray-500">Design a case study that encourages critical analysis and real-world application.</p>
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

    <div x-data="caseStudyBuilder()" class="mt-6">

        <!-- WIZARD SECTION NAV -->
        <div class="bg-white rounded-xl shadow-lg p-3 mb-6 overflow-x-auto">
            <div class="flex items-center gap-1 min-w-max text-sm">
                <a href="#section-basic" class="flex items-center gap-2 px-3 py-1.5 rounded-lg hover:bg-gray-50 text-gray-700 font-medium">1️⃣ Case Information</a>
                <span class="text-gray-300">—</span>
                <a href="#section-content" class="flex items-center gap-2 px-3 py-1.5 rounded-lg hover:bg-gray-50 text-gray-700 font-medium">2️⃣ Case Content</a>
                <span class="text-gray-300">—</span>
                <a href="#section-questions" class="flex items-center gap-2 px-3 py-1.5 rounded-lg hover:bg-gray-50 text-gray-700 font-medium">3️⃣ Guide Questions</a>
                <span class="text-gray-300">—</span>
                <a href="#section-rubric" class="flex items-center gap-2 px-3 py-1.5 rounded-lg hover:bg-gray-50 text-gray-700 font-medium">4️⃣ Rubric</a>
                <span class="text-gray-300">—</span>
                <a href="#section-settings" class="flex items-center gap-2 px-3 py-1.5 rounded-lg hover:bg-gray-50 text-gray-700 font-medium">5️⃣ Settings</a>
                <span class="text-gray-300">—</span>
                <a href="#section-review" class="flex items-center gap-2 px-3 py-1.5 rounded-lg hover:bg-gray-50 text-gray-700 font-medium">6️⃣ Review &amp; Publish</a>
            </div>
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-[1fr_320px] gap-6 items-start">

            <form method="POST" action="{{ route('assignments.store-case-study', $course) }}" enctype="multipart/form-data" class="space-y-6" @submit="draft = submitAction === 'draft'">
                @csrf
                <input type="hidden" name="save_as_draft" :value="draft ? '1' : ''">

                @if($errors->any())
                    <div class="bg-red-50 border border-red-200 rounded-xl p-4 text-sm text-red-700 space-y-1">
                        @foreach($errors->all() as $error)
                            <p>{{ $error }}</p>
                        @endforeach
                    </div>
                @endif

                <!-- 1. CASE INFORMATION -->
                <div id="section-basic" class="bg-white rounded-xl shadow-lg p-6 scroll-mt-6">
                    <h3 class="font-semibold text-gray-800 mb-4">1. Case Information</h3>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Title <span class="text-red-500">*</span></label>
                            <input type="text" name="title" x-model="title" value="{{ old('title') }}" required class="border-gray-300 rounded-md shadow-sm block w-full">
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
                        <label class="block text-sm font-medium text-gray-700 mb-1">Description <span class="text-red-500">*</span></label>
                        <textarea name="description" x-model="description" rows="2" required class="border-gray-300 rounded-md shadow-sm block w-full">{{ old('description') }}</textarea>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Total Points <span class="text-red-500">*</span></label>
                            <input type="number" step="0.01" min="0" name="max_score" x-model="max_score" value="{{ old('max_score', 100) }}" required class="border-gray-300 rounded-md shadow-sm block w-full">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Submission Type</label>
                            <div class="flex flex-col gap-1 mt-2 text-sm text-gray-700">
                                <label class="flex items-center gap-2">
                                    <input type="checkbox" name="allow_file_submission" value="1" x-model="allowFile" checked> File Upload
                                </label>
                                <label class="flex items-center gap-2">
                                    <input type="checkbox" name="allow_url_submission" value="1" x-model="allowUrl"> Link/URL
                                </label>
                            </div>
                            <p class="text-xs text-gray-400 mt-1">Written text response is always available.</p>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Estimated Time</label>
                            <input type="text" name="estimated_time" x-model="estimatedTime" value="{{ old('estimated_time') }}" placeholder="e.g. 3-4 hours" class="border-gray-300 rounded-md shadow-sm block w-full">
                        </div>
                    </div>
                    <x-input-error :messages="$errors->get('allow_file_submission')" class="mt-2" />
                </div>

                <!-- 2. CASE CONTENT -->
                <div id="section-content" class="bg-white rounded-xl shadow-lg p-6 scroll-mt-6">
                    <h3 class="font-semibold text-gray-800 mb-1">2. Case Content</h3>
                    <p class="text-xs text-gray-400 mb-4">Provide the case scenario, background information, and supporting data.</p>

                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Case Scenario</label>
                        <textarea name="instructions" x-model="instructions" rows="8"
                            placeholder="Describe the real-world situation students will analyze..."
                            class="border-gray-300 rounded-md shadow-sm block w-full">{{ old('instructions') }}</textarea>
                        <p class="text-xs text-gray-400 text-right mt-1" x-text="wordCount() + ' words'"></p>
                    </div>

                    <h4 class="font-medium text-gray-800 mb-1">Supporting Files (Optional)</h4>
                    <p class="text-xs text-gray-400 mb-3">Add documents, data, or references related to the case.</p>

                    <div class="space-y-2 mb-3">
                        <template x-for="slot in attachmentSlots" :key="slot">
                            <div class="flex items-center justify-between border rounded-lg px-3 py-2">
                                <div class="flex items-center gap-2 min-w-0 flex-1">
                                    <span>📄</span>
                                    <span class="text-sm text-gray-700 truncate" x-text="attachmentNames[slot] || 'No file chosen'"></span>
                                    <span class="text-xs text-gray-400 shrink-0" x-text="attachmentSizes[slot] || ''"></span>
                                    <input type="file" :name="'attachments[' + slot + ']'" class="text-xs"
                                        @change="attachmentNames[slot] = $event.target.files[0]?.name ?? ''; attachmentSizes[slot] = $event.target.files[0] ? formatSize($event.target.files[0].size) : ''">
                                </div>
                                <button type="button" @click="attachmentSlots = attachmentSlots.filter(s => s !== slot)" class="text-red-500 hover:text-red-700 shrink-0 ml-2">✕</button>
                            </div>
                        </template>
                    </div>

                    <button type="button" @click="attachmentSlots.push(nextSlotId++)" class="border px-4 py-2 rounded-lg text-sm text-gray-700 hover:bg-gray-50">+ Add File</button>
                </div>

                <!-- 3. GUIDE QUESTIONS -->
                <div id="section-questions" class="bg-white rounded-xl shadow-lg p-6 scroll-mt-6">
                    <h3 class="font-semibold text-gray-800 mb-1">3. Guide Questions</h3>
                    <p class="text-xs text-gray-400 mb-4">Add guiding questions that students must answer or address in their analysis.</p>

                    <div class="overflow-x-auto border rounded-lg">
                        <table class="min-w-full text-sm">
                            <thead class="bg-gray-50 text-xs text-gray-500 uppercase">
                                <tr class="text-left">
                                    <th class="p-2">#</th>
                                    <th class="p-2">Guide Question</th>
                                    <th class="p-2 w-28">Points</th>
                                    <th class="p-2 w-16">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y">
                                <template x-for="(q, index) in questions" :key="q.id">
                                    <tr>
                                        <td class="p-2 text-gray-400" x-text="index + 1"></td>
                                        <td class="p-2">
                                            <input type="text" :name="'questions[' + index + '][title]'" x-model="q.title" required
                                                placeholder="e.g. What are the main problems and challenges?"
                                                class="border-gray-300 rounded-md shadow-sm block w-full text-sm">
                                        </td>
                                        <td class="p-2">
                                            <input type="number" step="0.01" min="0" :name="'questions[' + index + '][points]'" x-model="q.points" required
                                                class="border-gray-300 rounded-md shadow-sm block w-full text-sm">
                                        </td>
                                        <td class="p-2">
                                            <button type="button" x-show="questions.length > 1" @click="questions = questions.filter(x => x.id !== q.id)" class="text-red-500 hover:text-red-700">✕</button>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>

                    <button type="button" @click="addQuestion()" class="mt-4 border px-4 py-2 rounded-lg text-sm text-gray-700 hover:bg-gray-50">+ Add Question</button>
                </div>

                <!-- 4. RUBRIC -->
                <div id="section-rubric" class="bg-white rounded-xl shadow-lg p-6 scroll-mt-6">
                    <div class="flex items-center justify-between mb-1">
                        <h3 class="font-semibold text-gray-800">4. Rubric</h3>
                        <span class="text-xs font-semibold px-2 py-1 rounded-full" :class="totalWeight() === 100 ? 'bg-green-100 text-green-700' : 'bg-amber-100 text-amber-700'">
                            Total Weight: <span x-text="totalWeight()"></span>%
                        </span>
                    </div>
                    <p class="text-xs text-gray-400 mb-4">Define how this case study will be graded. Weights across all criteria must add up to 100%.</p>
                    <x-input-error :messages="$errors->get('rubric_criteria')" class="mb-3" />

                    <div class="space-y-4">
                        <template x-for="(criterion, index) in criteria" :key="criterion.id">
                            <div class="border rounded-lg p-4">
                                <div class="flex items-start gap-3 mb-3">
                                    <div class="flex-1">
                                        <label class="block text-xs font-medium text-gray-700 mb-1">Criterion Title</label>
                                        <input type="text" :name="'rubric_criteria[' + index + '][title]'" x-model="criterion.title" required
                                            placeholder="e.g. Analysis Depth" class="border-gray-300 rounded-md shadow-sm block w-full text-sm">
                                    </div>
                                    <div class="w-28">
                                        <label class="block text-xs font-medium text-gray-700 mb-1">Weight (%)</label>
                                        <input type="number" min="1" max="100" :name="'rubric_criteria[' + index + '][weight]'" x-model="criterion.weight" required
                                            class="border-gray-300 rounded-md shadow-sm block w-full text-sm">
                                    </div>
                                    <button type="button" x-show="criteria.length > 1" @click="criteria = criteria.filter(c => c.id !== criterion.id)"
                                        class="text-red-500 hover:text-red-700 mt-6">✕</button>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                                    <div>
                                        <label class="block text-xs font-semibold text-green-700 mb-1">Excellent (4)</label>
                                        <textarea :name="'rubric_criteria[' + index + '][excellent_description]'" x-model="criterion.excellent" rows="3"
                                            class="border-gray-300 rounded-md shadow-sm block w-full text-xs"></textarea>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-blue-700 mb-1">Good (3)</label>
                                        <textarea :name="'rubric_criteria[' + index + '][good_description]'" x-model="criterion.good" rows="3"
                                            class="border-gray-300 rounded-md shadow-sm block w-full text-xs"></textarea>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-amber-700 mb-1">Satisfactory (2)</label>
                                        <textarea :name="'rubric_criteria[' + index + '][satisfactory_description]'" x-model="criterion.satisfactory" rows="3"
                                            class="border-gray-300 rounded-md shadow-sm block w-full text-xs"></textarea>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-red-700 mb-1">Needs Improvement (1)</label>
                                        <textarea :name="'rubric_criteria[' + index + '][needs_improvement_description]'" x-model="criterion.needsImprovement" rows="3"
                                            class="border-gray-300 rounded-md shadow-sm block w-full text-xs"></textarea>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>

                    <button type="button" @click="addCriterion()" class="mt-4 border px-4 py-2 rounded-lg text-sm text-gray-700 hover:bg-gray-50">+ Add Criterion</button>
                </div>

                <!-- 5. SETTINGS -->
                <div id="section-settings" class="bg-white rounded-xl shadow-lg p-6 scroll-mt-6">
                    <h3 class="font-semibold text-gray-800 mb-4">5. Settings</h3>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Post Date/Time (optional)</label>
                            <input type="text" data-flatpickr name="available_from" x-model="available_from" value="{{ old('available_from') }}"
                                placeholder="Posted immediately" autocomplete="off" class="border-gray-300 rounded-md shadow-sm block w-full">
                            <p class="text-xs text-gray-400 mt-1">Leave blank to make this visible to students right away.</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Due Date/Time <span class="text-red-500">*</span></label>
                            <input type="text" data-flatpickr name="due_at" x-model="due_at" value="{{ old('due_at') }}" required autocomplete="off"
                                class="border-gray-300 rounded-md shadow-sm block w-full">
                            <x-input-error :messages="$errors->get('due_at')" class="mt-2" />
                        </div>
                    </div>

                    <label class="flex items-center gap-2 text-sm text-gray-700">
                        <input type="checkbox" name="allow_late" value="1" x-model="allowLate" checked>
                        Allow late submissions
                    </label>
                </div>

                <!-- 6. REVIEW & PUBLISH -->
                <div id="section-review" class="bg-white rounded-xl shadow-lg p-6 scroll-mt-6">
                    <h3 class="font-semibold text-gray-800 mb-4">6. Review &amp; Publish</h3>

                    <div class="space-y-2 text-sm mb-6">
                        <p><span class="text-gray-500">Title:</span> <span class="font-medium text-gray-800" x-text="title || '—'"></span></p>
                        <p><span class="text-gray-500">Total Points:</span> <span class="font-medium text-gray-800" x-text="(max_score || '0') + ' points'"></span></p>
                        <p><span class="text-gray-500">Guide Questions:</span> <span class="font-medium text-gray-800" x-text="questions.length"></span></p>
                        <p><span class="text-gray-500">Rubric Criteria:</span> <span class="font-medium text-gray-800" x-text="criteria.length + ' criteria, ' + totalWeight() + '% weighted'"></span></p>
                        <p><span class="text-gray-500">Due:</span> <span class="font-medium text-gray-800" x-text="due_at || '—'"></span></p>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-3 pt-4 border-t">
                        <a href="{{ route('courses.show', $course) }}" class="px-4 py-2 rounded-lg border text-gray-600 hover:bg-gray-50 text-sm">Cancel</a>
                        <div class="flex gap-2">
                            <button type="submit" @click="submitAction = 'draft'" class="border px-5 py-2 rounded-lg text-sm text-gray-700 hover:bg-gray-50 font-medium">
                                💾 Save as Draft
                            </button>
                            <button type="submit" @click="submitAction = 'publish'" class="bg-gradient-to-r from-green-500 to-blue-500 text-white px-6 py-2 rounded-lg shadow hover:opacity-90 text-sm font-medium">
                                🚀 Publish Case Study
                            </button>
                        </div>
                    </div>
                </div>
            </form>

            <!-- SIDEBAR -->
            <div class="space-y-6 xl:sticky xl:top-6">
                <div class="bg-white rounded-xl shadow-lg p-5">
                    <h4 class="font-semibold text-gray-800 mb-3">Case Study Summary</h4>
                    <div class="space-y-2.5 text-sm">
                        <div class="flex justify-between gap-3"><span class="text-gray-500 shrink-0">Course</span><span class="font-medium text-gray-800">{{ $course->code }}</span></div>
                        <div class="flex justify-between gap-3"><span class="text-gray-500 shrink-0">Total Points</span><span class="font-medium text-gray-800 text-right" x-text="(max_score || '0') + ' points'"></span></div>
                        <div class="flex justify-between gap-3"><span class="text-gray-500 shrink-0">Submission</span><span class="font-medium text-gray-800 text-right" x-text="submissionLabel()"></span></div>
                        <div class="flex justify-between gap-3"><span class="text-gray-500 shrink-0">Grading</span><span class="font-medium text-gray-800 text-right">Rubric</span></div>
                        <div class="flex justify-between gap-3"><span class="text-gray-500 shrink-0">Status</span><span class="font-semibold px-2 py-0.5 rounded-full" :class="draft ? 'bg-amber-100 text-amber-700' : 'bg-green-100 text-green-700'" x-text="draft ? 'Draft' : 'Publishing'"></span></div>
                    </div>
                </div>

                <div class="bg-green-50 border border-green-200 rounded-xl p-5">
                    <p class="text-sm font-semibold text-green-900 mb-2">💡 Tips for Effective Case Studies</p>
                    <ul class="space-y-1.5 text-xs text-green-800">
                        <li>✔️ Use realistic and relevant scenarios.</li>
                        <li>✔️ Provide enough context and data.</li>
                        <li>✔️ Ask open-ended and analytical questions.</li>
                        <li>✔️ Encourage critical thinking and evaluation.</li>
                        <li>✔️ Use a rubric for fair and consistent grading.</li>
                    </ul>
                </div>

                <div class="bg-amber-50 border border-amber-200 rounded-xl p-5">
                    <p class="text-sm font-semibold text-amber-900 mb-1">⚠️ After Publishing</p>
                    <p class="text-xs text-amber-800">Students will be able to view the case study and submit their analysis based on the availability dates you set.</p>
                </div>
            </div>

        </div>
    </div>

    <script>
        function caseStudyBuilder() {
            return {
                title: '{{ old('title') }}',
                description: '{{ old('description') }}',
                instructions: '{{ old('instructions') }}',
                course_module_id: '{{ old('course_module_id') }}',
                max_score: '{{ old('max_score', 100) }}',
                estimatedTime: '{{ old('estimated_time') }}',
                available_from: '{{ old('available_from') }}',
                due_at: '{{ old('due_at') }}',
                allowFile: true,
                allowUrl: false,
                allowLate: true,
                draft: false,
                submitAction: 'publish',

                attachmentSlots: [],
                attachmentNames: {},
                attachmentSizes: {},
                nextSlotId: 1,

                questions: [
                    { id: 1, title: '', points: '' },
                ],
                nextQuestionId: 2,
                addQuestion() {
                    this.questions.push({ id: this.nextQuestionId++, title: '', points: '' });
                },

                criteria: [
                    { id: 1, title: '', weight: '', excellent: '', good: '', satisfactory: '', needsImprovement: '' },
                ],
                nextCriterionId: 2,
                addCriterion() {
                    this.criteria.push({ id: this.nextCriterionId++, title: '', weight: '', excellent: '', good: '', satisfactory: '', needsImprovement: '' });
                },
                totalWeight() {
                    return this.criteria.reduce((sum, c) => sum + (parseInt(c.weight) || 0), 0);
                },
                wordCount() {
                    return this.instructions.trim() === '' ? 0 : this.instructions.trim().split(/\s+/).length;
                },
                formatSize(bytes) {
                    return bytes >= 1048576 ? (bytes / 1048576).toFixed(1) + ' MB' : Math.round(bytes / 1024) + ' KB';
                },
                submissionLabel() {
                    if (this.allowFile && this.allowUrl) return 'File, Text';
                    if (this.allowFile) return 'File, Text';
                    if (this.allowUrl) return 'Link, Text';
                    return 'Text Response';
                },
            }
        }
    </script>
</x-app-layout>

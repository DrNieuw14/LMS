<x-app-layout>
    <x-slot name="header">
        <div>
            <a href="{{ route('activities.index') }}" class="text-sm text-blue-600 hover:text-blue-800 hover:underline">
                Assessments &amp; Activities
            </a>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight mt-1">
                📊 Create Survey — {{ $course->code }}
            </h2>
            <p class="text-sm text-gray-500">Gather feedback or information from your students.</p>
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

    <div x-data="surveyBuilder()" x-init="initChart()" class="mt-6">

        <!-- WIZARD SECTION NAV -->
        <div class="bg-white rounded-xl shadow-lg p-3 mb-6 overflow-x-auto">
            <div class="flex items-center gap-1 min-w-max text-sm">
                <a href="#section-info" class="flex items-center gap-2 px-3 py-1.5 rounded-lg hover:bg-gray-50 text-gray-700 font-medium">1️⃣ Survey Information</a>
                <span class="text-gray-300">—</span>
                <a href="#section-questions" class="flex items-center gap-2 px-3 py-1.5 rounded-lg hover:bg-gray-50 text-gray-700 font-medium">2️⃣ Questions</a>
                <span class="text-gray-300">—</span>
                <a href="#section-settings" class="flex items-center gap-2 px-3 py-1.5 rounded-lg hover:bg-gray-50 text-gray-700 font-medium">3️⃣ Settings</a>
                <span class="text-gray-300">—</span>
                <a href="#section-review" class="flex items-center gap-2 px-3 py-1.5 rounded-lg hover:bg-gray-50 text-gray-700 font-medium">4️⃣ Review &amp; Publish</a>
            </div>
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-[1fr_320px] gap-6 items-start">

            <form method="POST" action="{{ route('assignments.store-survey', $course) }}" class="space-y-6" @submit="draft = submitAction === 'draft'">
                @csrf
                <input type="hidden" name="save_as_draft" :value="draft ? '1' : ''">

                @if($errors->any())
                    <div class="bg-red-50 border border-red-200 rounded-xl p-4 text-sm text-red-700 space-y-1">
                        @foreach($errors->all() as $error)
                            <p>{{ $error }}</p>
                        @endforeach
                    </div>
                @endif

                <!-- 1. SURVEY INFORMATION -->
                <div id="section-info" class="bg-white rounded-xl shadow-lg p-6 scroll-mt-6">
                    <h3 class="font-semibold text-gray-800 mb-4">1. Survey Information</h3>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Title <span class="text-red-500">*</span></label>
                            <input type="text" name="title" x-model="title" value="{{ old('title') }}" required class="border-gray-300 rounded-md shadow-sm block w-full">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Course</label>
                            <input type="text" value="{{ $course->code }} – {{ $course->title }}" disabled class="border-gray-300 rounded-md shadow-sm block w-full bg-gray-50 text-gray-500">
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Description</label>
                        <textarea name="description" x-model="description" rows="2" class="border-gray-300 rounded-md shadow-sm block w-full">{{ old('description') }}</textarea>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Start Date/Time (optional)</label>
                            <input type="text" data-flatpickr name="available_from" x-model="available_from" value="{{ old('available_from') }}"
                                placeholder="Open immediately" autocomplete="off" class="border-gray-300 rounded-md shadow-sm block w-full">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">End Date/Time <span class="text-red-500">*</span></label>
                            <input type="text" data-flatpickr name="due_at" x-model="due_at" value="{{ old('due_at') }}" required autocomplete="off"
                                class="border-gray-300 rounded-md shadow-sm block w-full">
                            <x-input-error :messages="$errors->get('due_at')" class="mt-2" />
                        </div>
                    </div>
                </div>

                <!-- 2. QUESTIONS -->
                <div id="section-questions" class="bg-white rounded-xl shadow-lg p-6 scroll-mt-6">
                    <h3 class="font-semibold text-gray-800 mb-1">2. Questions (<span x-text="questions.length"></span> questions)</h3>
                    <p class="text-xs text-gray-400 mb-4">Add and organize survey questions.</p>
                    <x-input-error :messages="$errors->get('questions')" class="mb-3" />

                    <div class="space-y-4">
                        <template x-for="(q, index) in questions" :key="q.id">
                            <div class="border rounded-lg p-4">
                                <div class="flex items-start gap-3 mb-3">
                                    <span class="text-gray-400 font-mono text-sm mt-2" x-text="index + 1"></span>
                                    <div class="flex-1">
                                        <label class="block text-xs font-medium text-gray-700 mb-1">Question</label>
                                        <input type="text" :name="'questions[' + index + '][question_text]'" x-model="q.question_text" required
                                            placeholder="e.g. How satisfied are you with this course?" class="border-gray-300 rounded-md shadow-sm block w-full text-sm">
                                    </div>
                                    <div class="w-48">
                                        <label class="block text-xs font-medium text-gray-700 mb-1">Type</label>
                                        <select :name="'questions[' + index + '][type]'" x-model="q.type" class="border-gray-300 rounded-md shadow-sm block w-full text-sm">
                                            @foreach(\App\Models\SurveyQuestion::TYPES as $key => $label)
                                                <option value="{{ $key }}">{{ $label }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <button type="button" x-show="questions.length > 1" @click="questions = questions.filter(x => x.id !== q.id)" class="text-red-500 hover:text-red-700 mt-6">✕</button>
                                </div>

                                <!-- Multiple choice options -->
                                <div x-show="q.type === 'multiple_choice'" class="pl-8 space-y-2">
                                    <template x-for="(opt, oi) in q.options" :key="oi">
                                        <div class="flex items-center gap-2">
                                            <input type="text" :name="'questions[' + index + '][options][' + oi + ']'" x-model="q.options[oi]"
                                                :placeholder="'Option ' + (oi + 1)" class="border-gray-300 rounded-md shadow-sm block w-full text-sm">
                                            <button type="button" x-show="q.options.length > 2" @click="q.options.splice(oi, 1)" class="text-red-500 hover:text-red-700 text-xs">✕</button>
                                        </div>
                                    </template>
                                    <button type="button" @click="q.options.push('')" class="text-blue-600 hover:underline text-xs">+ Add option</button>
                                    <label class="flex items-center gap-2 text-xs text-gray-600 mt-2">
                                        <input type="checkbox" :name="'questions[' + index + '][allow_multiple]'" value="1" x-model="q.allow_multiple">
                                        Allow selecting multiple options (checkbox instead of single choice)
                                    </label>
                                </div>

                                <label class="flex items-center gap-2 text-xs text-gray-600 mt-3 pl-8">
                                    <input type="checkbox" :name="'questions[' + index + '][required]'" value="1" x-model="q.required">
                                    Required
                                </label>
                            </div>
                        </template>
                    </div>

                    <button type="button" @click="addQuestion()" class="mt-4 border px-4 py-2 rounded-lg text-sm text-gray-700 hover:bg-gray-50">+ Add Question</button>
                </div>

                <!-- 3. SETTINGS -->
                <div id="section-settings" class="bg-white rounded-xl shadow-lg p-6 scroll-mt-6">
                    <h3 class="font-semibold text-gray-800 mb-4">3. Survey Settings</h3>

                    <div class="space-y-3">
                        <label class="flex items-center gap-2 text-sm text-gray-700">
                            <input type="checkbox" name="shuffle_questions" value="1" x-model="shuffleQuestions">
                            Shuffle question order for each student
                        </label>
                        <label class="flex items-center gap-2 text-sm text-gray-700">
                            <input type="checkbox" name="show_progress_bar" value="1" x-model="showProgressBar" checked>
                            Show progress bar while answering
                        </label>
                    </div>

                    <div class="mt-4">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Thank You Message (optional)</label>
                        <textarea name="thank_you_message" x-model="thankYouMessage" rows="2" placeholder="Shown to students after they submit their response."
                            class="border-gray-300 rounded-md shadow-sm block w-full">{{ old('thank_you_message') }}</textarea>
                    </div>
                </div>

                <!-- 4. REVIEW & PUBLISH -->
                <div id="section-review" class="bg-white rounded-xl shadow-lg p-6 scroll-mt-6">
                    <h3 class="font-semibold text-gray-800 mb-4">4. Review &amp; Publish</h3>

                    <div class="space-y-2 text-sm mb-6">
                        <p><span class="text-gray-500">Title:</span> <span class="font-medium text-gray-800" x-text="title || '—'"></span></p>
                        <p><span class="text-gray-500">Questions:</span> <span class="font-medium text-gray-800" x-text="questions.length"></span></p>
                        <p><span class="text-gray-500">Ends:</span> <span class="font-medium text-gray-800" x-text="due_at || '—'"></span></p>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-3 pt-4 border-t">
                        <a href="{{ route('courses.show', $course) }}" class="px-4 py-2 rounded-lg border text-gray-600 hover:bg-gray-50 text-sm">Cancel</a>
                        <div class="flex gap-2">
                            <button type="submit" @click="submitAction = 'draft'" class="border px-5 py-2 rounded-lg text-sm text-gray-700 hover:bg-gray-50 font-medium">
                                💾 Save as Draft
                            </button>
                            <button type="submit" @click="submitAction = 'publish'" class="bg-gradient-to-r from-green-500 to-blue-500 text-white px-6 py-2 rounded-lg shadow hover:opacity-90 text-sm font-medium">
                                🚀 Publish Survey
                            </button>
                        </div>
                    </div>
                </div>
            </form>

            <!-- SIDEBAR -->
            <div class="space-y-6 xl:sticky xl:top-6">
                <div class="bg-white rounded-xl shadow-lg p-5">
                    <h4 class="font-semibold text-gray-800 mb-3">Survey Summary</h4>
                    <div class="space-y-2.5 text-sm">
                        <div class="flex justify-between gap-3"><span class="text-gray-500 shrink-0">Course</span><span class="font-medium text-gray-800">{{ $course->code }}</span></div>
                        <div class="flex justify-between gap-3"><span class="text-gray-500 shrink-0">Total Questions</span><span class="font-medium text-gray-800" x-text="questions.length"></span></div>
                        <div class="flex justify-between gap-3"><span class="text-gray-500 shrink-0">Ends</span><span class="font-medium text-gray-800 text-right" x-text="due_at || '—'"></span></div>
                        <div class="flex justify-between gap-3"><span class="text-gray-500 shrink-0">Status</span><span class="font-semibold px-2 py-0.5 rounded-full" :class="draft ? 'bg-amber-100 text-amber-700' : 'bg-green-100 text-green-700'" x-text="draft ? 'Draft' : 'Publishing'"></span></div>
                    </div>
                </div>

                <div class="bg-white rounded-xl shadow-lg p-5">
                    <h4 class="font-semibold text-gray-800 mb-3">Question Types Used</h4>
                    <canvas x-ref="typesChart" height="160"></canvas>
                </div>

                <div class="bg-green-50 border border-green-200 rounded-xl p-5">
                    <p class="text-sm font-semibold text-green-900 mb-2">💡 Tips for Effective Surveys</p>
                    <ul class="space-y-1.5 text-xs text-green-800">
                        <li>✔️ Keep questions clear and concise.</li>
                        <li>✔️ Use a mix of question types.</li>
                        <li>✔️ Avoid leading or biased questions.</li>
                        <li>✔️ Respect student privacy.</li>
                        <li>✔️ Review responses and take action.</li>
                    </ul>
                </div>
            </div>

        </div>
    </div>

    <script>
        function surveyBuilder() {
            return {
                title: '{{ old('title') }}',
                description: '{{ old('description') }}',
                available_from: '{{ old('available_from') }}',
                due_at: '{{ old('due_at') }}',
                shuffleQuestions: false,
                showProgressBar: true,
                thankYouMessage: '{{ old('thank_you_message') }}',
                draft: false,
                submitAction: 'publish',
                chart: null,

                questions: [
                    { id: 1, question_text: '', type: 'rating_scale', required: true, allow_multiple: false, options: ['', ''] },
                ],
                nextQuestionId: 2,
                addQuestion() {
                    this.questions.push({ id: this.nextQuestionId++, question_text: '', type: 'rating_scale', required: true, allow_multiple: false, options: ['', ''] });
                },

                typeLabels: @js(\App\Models\SurveyQuestion::TYPES),
                typeColors: { rating_scale: '#6366f1', likert_scale: '#3b82f6', multiple_choice: '#a855f7', open_ended: '#eab308' },

                initChart() {
                    this.renderChart();
                    this.$watch('questions', () => this.renderChart(), { deep: true });
                },
                renderChart() {
                    const counts = {};
                    this.questions.forEach(q => { counts[q.type] = (counts[q.type] || 0) + 1; });
                    const labels = Object.keys(counts).map(k => this.typeLabels[k]);
                    const data = Object.values(counts);
                    const colors = Object.keys(counts).map(k => this.typeColors[k]);

                    if (this.chart) {
                        this.chart.data.labels = labels;
                        this.chart.data.datasets[0].data = data;
                        this.chart.data.datasets[0].backgroundColor = colors;
                        this.chart.update();
                        return;
                    }

                    this.chart = new Chart(this.$refs.typesChart, {
                        type: 'doughnut',
                        data: { labels, datasets: [{ data, backgroundColor: colors }] },
                        options: { plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 10 } } } } },
                    });
                },
            }
        }
    </script>
</x-app-layout>

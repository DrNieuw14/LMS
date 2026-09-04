<x-app-layout>
    <x-slot name="header">
        <div>
            <a href="{{ route('activities.index') }}" class="text-sm text-blue-600 hover:text-blue-800 hover:underline">
                Assessments &amp; Activities
            </a>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight mt-1">
                Create {{ $presetType === 'exam' ? 'Exam' : 'Quiz' }} — {{ $course->code }}
            </h2>
        </div>
    </x-slot>

    {{--
        Tailwind only scans .blade.php files — these literal class strings
        are also referenced via JS template concatenation below, so list
        them here to guarantee they're compiled in.
        bg-blue-100 text-blue-700 bg-green-100 text-green-700 bg-orange-100
        text-orange-700 bg-sky-100 text-sky-700 bg-pink-100 text-pink-700
        bg-yellow-100 text-yellow-700 bg-gray-100 text-gray-700 bg-blue-500
        bg-green-500 bg-orange-500 bg-sky-500 bg-pink-500 bg-yellow-500 bg-gray-500
    --}}

    <x-flow-stepper :steps="[
        ['key' => 'hub', 'icon' => '📋', 'label' => 'Assessments & Activities'],
        ['key' => 'create', 'icon' => '✏️', 'label' => 'Create'],
        ['key' => 'publish', 'icon' => '🚀', 'label' => 'Publish'],
        ['key' => 'monitor', 'icon' => '👀', 'label' => 'Monitor'],
        ['key' => 'grade', 'icon' => '✅', 'label' => 'Grade'],
        ['key' => 'analyze', 'icon' => '📊', 'label' => 'Analyze'],
    ]" current="create" />

    <div x-data="quizBuilder()" x-init="init()" class="mt-6">
    <div class="grid grid-cols-1 xl:grid-cols-[1fr_320px] gap-6 items-start">

        <div class="space-y-6">

            <!-- ACTION BAR -->
            <div class="bg-white rounded-xl shadow-lg p-4 flex flex-wrap items-center justify-between gap-3">
                <p class="text-sm text-gray-500" x-text="'Build your ' + quizTypeLabel().toLowerCase() + ', then publish it when you\'re ready.'"></p>
                <div class="flex gap-2">
                    <button type="button" @click="submitAs(true)"
                        class="border px-4 py-2 rounded-lg text-sm text-gray-700 hover:bg-gray-50">
                        Save as Draft
                    </button>
                    <button type="button" @click="previewOpen = true"
                        class="border px-4 py-2 rounded-lg text-sm text-gray-700 hover:bg-gray-50"
                        x-text="'Preview ' + quizTypeLabel()">
                    </button>
                    <button type="button" @click="submitAs(false)"
                        class="bg-gradient-to-r from-green-500 to-blue-500 text-white px-4 py-2 rounded-lg shadow hover:opacity-90 text-sm font-medium"
                        x-text="'Publish ' + quizTypeLabel()">
                    </button>
                </div>
            </div>

            <form method="POST" action="{{ route('quizzes.store', $course) }}" class="space-y-6" x-ref="form"
                @submit="
                    if (! draft && ! previewConfirmed) { $event.preventDefault(); previewOpen = true; return; }
                    if (questions.length === 0 && $el.querySelectorAll('input[name=\'bank_question_ids[]\']:checked').length === 0) { $event.preventDefault(); alert('Add at least one question, either new or from the question bank.'); }
                ">
                @csrf
                <input type="hidden" name="save_as_draft" :value="draft ? '1' : ''">

                <!-- 1. BASIC INFORMATION -->
                <div class="bg-white rounded-xl shadow-lg p-6">
                    <h3 class="font-semibold text-gray-800 mb-4">1. Basic Information</h3>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Quiz Type</label>
                            <select name="type" x-model="type" required class="border-gray-300 rounded-md shadow-sm block w-full">
                                @foreach(\App\Models\Quiz::TYPES as $t)
                                    @php($meta = \App\Models\Quiz::TYPE_META[$t])
                                    <option value="{{ $t }}" {{ old('type', $presetType) === $t ? 'selected' : '' }}>
                                        {{ $meta['icon'] }} {{ $meta['label'] }} — {{ $meta['description'] }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Title <span class="text-red-500">*</span></label>
                            <input type="text" name="title" x-model="title" required class="border-gray-300 rounded-md shadow-sm block w-full">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Description</label>
                            <textarea name="description" rows="2" class="border-gray-300 rounded-md shadow-sm block w-full"></textarea>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Course</label>
                            <select onchange="if (this.value) location.href = this.value + '?type=' + document.querySelector('select[name=type]').value" class="border-gray-300 rounded-md shadow-sm block w-full">
                                @foreach($courses as $c)
                                    <option value="{{ route('quizzes.create', $c) }}" {{ $c->id === $course->id ? 'selected' : '' }}>
                                        {{ $c->code }} — {{ $c->title }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Module (optional)</label>
                        <select name="course_module_id" class="border-gray-300 rounded-md shadow-sm block w-full sm:max-w-xs">
                            <option value="">No module</option>
                            @foreach($modules as $module)
                                <option value="{{ $module->id }}">{{ $module->title }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <!-- 2. QUIZ SETTINGS -->
                <div class="bg-white rounded-xl shadow-lg p-6">
                    <h3 class="font-semibold text-gray-800 mb-4">2. Quiz Settings</h3>

                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mb-5">
                        <div>
                            <label class="block text-xs font-medium text-gray-700 mb-1">Time Limit (min)</label>
                            <input type="number" min="1" name="time_limit_minutes" class="border-gray-300 rounded-md shadow-sm block w-full text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-700 mb-1">Max Attempts</label>
                            <input type="number" min="1" name="max_attempts" value="1" required class="border-gray-300 rounded-md shadow-sm block w-full text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-700 mb-1">Available From</label>
                            <input type="text" data-flatpickr name="available_from" autocomplete="off" placeholder="Immediately"
                                class="border-gray-300 rounded-md shadow-sm block w-full text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-700 mb-1">Available Until</label>
                            <input type="text" data-flatpickr name="available_until" autocomplete="off" placeholder="No deadline"
                                class="border-gray-300 rounded-md shadow-sm block w-full text-sm">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-3">
                        @foreach([
                            ['shuffle_questions', 'Shuffle questions', 'Randomize the order of questions.', false],
                            ['shuffle_choices', 'Shuffle choices', 'Randomize the order of choices.', false],
                            ['one_question_per_page', 'One question per page', 'Show one question at a time.', false],
                            ['allow_backtracking', 'Allow backtracking', 'Students can go back to previous questions.', true],
                            ['show_results', 'Show results after submission', 'Students see results after submitting.', true],
                            ['show_correct_answers', 'Show correct answers', 'Students see correct answers after the quiz.', true],
                        ] as [$name, $label, $desc, $default])
                            <label class="flex items-start gap-3 cursor-pointer">
                                <span class="relative inline-flex items-center shrink-0 mt-0.5">
                                    <input type="checkbox" name="{{ $name }}" value="1" {{ $default ? 'checked' : '' }} class="sr-only peer">
                                    <span class="w-9 h-5 bg-gray-200 rounded-full peer-checked:bg-green-500 transition-colors"></span>
                                    <span class="absolute left-0.5 top-0.5 w-4 h-4 bg-white rounded-full shadow transition-transform peer-checked:translate-x-4"></span>
                                </span>
                                <span>
                                    <span class="block text-sm text-gray-800">{{ $label }}</span>
                                    <span class="block text-xs text-gray-400">{{ $desc }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                </div>

                @if($bankQuestions->isNotEmpty())
                    <div class="bg-white rounded-xl shadow-lg p-6">
                        <h3 class="font-semibold text-gray-800 mb-1">Add from Question Bank</h3>
                        <p class="text-xs text-gray-400 mb-3">Reuse questions already in {{ $course->code }}'s bank. <a href="{{ route('question-bank.index', $course) }}" class="text-blue-600 hover:underline">Manage the bank →</a></p>

                        <div class="border rounded-lg divide-y max-h-64 overflow-y-auto">
                            @foreach($bankQuestions as $bq)
                                <label class="flex items-start gap-2 p-3 text-sm hover:bg-gray-50 cursor-pointer">
                                    <input type="checkbox" name="bank_question_ids[]" value="{{ $bq->id }}"
                                        @change="toggleBankQuestion({{ $bq->id }}, $event.target.checked)"
                                        class="mt-1 rounded border-gray-300 text-green-600 focus:ring-green-500">
                                    <span class="min-w-0">
                                        <span class="text-[10px] font-semibold text-gray-400 uppercase">{{ str_replace('_', ' ', $bq->type) }}</span>
                                        <span class="block text-gray-700">{{ $bq->question_text }}</span>
                                        <span class="text-xs text-gray-400">{{ $bq->points }} pts</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endif

                <!-- 3. QUESTIONS -->
                <div class="bg-white rounded-xl shadow-lg p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="font-semibold text-gray-800">3. Questions</h3>
                        <div class="flex gap-2">
                            <button type="button" @click="addQuestion()" class="bg-white border px-3 py-1.5 rounded-lg shadow-sm hover:bg-gray-50 text-sm">
                                + Add Question
                            </button>
                        </div>
                    </div>

                    <p x-show="questions.length === 0" class="text-gray-400 text-sm italic mb-4">Add a new question, or pick some from the bank above.</p>

                    <div x-ref="questionList">
                        <template x-for="(q, qi) in questions" :key="q._id">
                            <div class="border rounded-lg p-4 mb-4 bg-gray-50" :id="'question-' + qi">
                                <div class="flex justify-between items-start mb-3">
                                    <div class="flex items-center gap-2">
                                        <span class="drag-handle cursor-move text-gray-300 hover:text-gray-500" title="Drag to reorder">⠿⠿</span>
                                        <span class="text-xs font-bold text-gray-400">QUESTION <span x-text="qi + 1"></span></span>
                                        <span class="text-xs font-semibold px-2 py-0.5 rounded-full" :class="typeBadgeClass(q.type)" x-text="typeLabel(q.type)"></span>
                                    </div>
                                    <button type="button" @click="questions.splice(qi, 1)" class="text-red-600 text-xs hover:underline">🗑 Remove</button>
                                </div>

                                <div class="grid grid-cols-3 gap-3 mb-3">
                                    <div class="col-span-2">
                                        <label class="block text-xs font-medium text-gray-700 mb-1">Question Text</label>
                                        <input type="text" x-model="q.question_text" :name="'questions[' + qi + '][question_text]'" required
                                            class="border-gray-300 rounded-md shadow-sm block w-full text-sm">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-gray-700 mb-1">Points</label>
                                        <input type="number" step="0.01" min="0.01" x-model="q.points" :name="'questions[' + qi + '][points]'" required
                                            class="border-gray-300 rounded-md shadow-sm block w-full text-sm">
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="block text-xs font-medium text-gray-700 mb-1">Type</label>
                                    <select x-model="q.type" :name="'questions[' + qi + '][type]'" @change="resetOptionsForType(q)"
                                        class="border-gray-300 rounded-md shadow-sm block w-full text-sm">
                                        <option value="multiple_choice">Multiple Choice</option>
                                        <option value="true_false">True / False</option>
                                        <option value="multiple_answer">Multiple Answer (select all that apply)</option>
                                        <option value="matching">Matching</option>
                                        <option value="fill_blank">Fill in the Blank</option>
                                        <option value="numerical">Numerical</option>
                                        <option value="short_answer">Short Answer / Identification (manual grading)</option>
                                        <option value="essay">Essay (manual grading)</option>
                                    </select>
                                </div>

                                <div x-show="q.type === 'multiple_choice' || q.type === 'true_false'" x-cloak>
                                    <label class="block text-xs font-medium text-gray-700 mb-1">Options — mark the correct one</label>

                                    <template x-for="(opt, oi) in q.options" :key="oi">
                                        <div class="flex items-center gap-2 mb-2">
                                            <input type="radio" :name="'questions[' + qi + '][correct_option]'" :value="oi" x-model.number="q.correct_option">
                                            <input type="text" x-model="opt.option_text" :name="'questions[' + qi + '][options][' + oi + '][option_text]'"
                                                :readonly="q.type === 'true_false'"
                                                class="border-gray-300 rounded-md shadow-sm block w-full text-sm">
                                            <button type="button" x-show="q.type === 'multiple_choice' && q.options.length > 2"
                                                @click="q.options.splice(oi, 1)" class="text-red-500 text-xs">✕</button>
                                        </div>
                                    </template>

                                    <button type="button" x-show="q.type === 'multiple_choice'" @click="q.options.push({option_text: ''})"
                                        class="text-blue-600 text-xs hover:underline">+ Add Option</button>
                                </div>

                                <div x-show="q.type === 'multiple_answer'" x-cloak>
                                    <label class="block text-xs font-medium text-gray-700 mb-1">Options — check all correct answers</label>

                                    <template x-for="(opt, oi) in q.options" :key="oi">
                                        <div class="flex items-center gap-2 mb-2">
                                            <input type="checkbox" :name="'questions[' + qi + '][correct_options][]'" :value="oi" x-model="q.correct_options">
                                            <input type="text" x-model="opt.option_text" :name="'questions[' + qi + '][options][' + oi + '][option_text]'"
                                                class="border-gray-300 rounded-md shadow-sm block w-full text-sm">
                                            <button type="button" x-show="q.options.length > 2"
                                                @click="q.options.splice(oi, 1)" class="text-red-500 text-xs">✕</button>
                                        </div>
                                    </template>

                                    <button type="button" @click="q.options.push({option_text: ''})"
                                        class="text-blue-600 text-xs hover:underline">+ Add Option</button>
                                </div>

                                <div x-show="q.type === 'matching'" x-cloak>
                                    <label class="block text-xs font-medium text-gray-700 mb-1">Pairs — prompt and its correct match</label>

                                    <template x-for="(opt, oi) in q.options" :key="oi">
                                        <div class="flex items-center gap-2 mb-2">
                                            <input type="text" x-model="opt.option_text" :name="'questions[' + qi + '][options][' + oi + '][option_text]'"
                                                placeholder="Prompt" class="border-gray-300 rounded-md shadow-sm block w-full text-sm">
                                            <span class="text-gray-400 text-xs">↔</span>
                                            <input type="text" x-model="opt.match_text" :name="'questions[' + qi + '][options][' + oi + '][match_text]'"
                                                placeholder="Correct match" class="border-gray-300 rounded-md shadow-sm block w-full text-sm">
                                            <button type="button" x-show="q.options.length > 2"
                                                @click="q.options.splice(oi, 1)" class="text-red-500 text-xs">✕</button>
                                        </div>
                                    </template>

                                    <button type="button" @click="q.options.push({option_text: '', match_text: ''})"
                                        class="text-blue-600 text-xs hover:underline">+ Add Pair</button>
                                </div>

                                <div x-show="q.type === 'numerical'" x-cloak class="grid grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-xs font-medium text-gray-700 mb-1">Correct Answer</label>
                                        <input type="number" step="any" x-model="q.correct_answer" :name="'questions[' + qi + '][correct_answer]'"
                                            class="border-gray-300 rounded-md shadow-sm block w-full text-sm">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-gray-700 mb-1">Tolerance ± (optional)</label>
                                        <input type="number" step="any" min="0" x-model="q.tolerance" :name="'questions[' + qi + '][tolerance]'"
                                            class="border-gray-300 rounded-md shadow-sm block w-full text-sm">
                                    </div>
                                </div>

                                <div x-show="q.type === 'fill_blank'" x-cloak>
                                    <label class="block text-xs font-medium text-gray-700 mb-1">Accepted Answers (comma-separated, case-insensitive)</label>
                                    <input type="text" x-model="q.accepted_answers" :name="'questions[' + qi + '][accepted_answers]'"
                                        placeholder="e.g. Paris, City of Paris" class="border-gray-300 rounded-md shadow-sm block w-full text-sm">
                                </div>
                            </div>
                        </template>
                    </div>

                    <div class="flex justify-between items-center text-sm text-gray-500 pt-3 border-t mt-2">
                        <span>Total Questions: <span class="font-semibold text-gray-700" x-text="questions.length + bankSelected.length"></span></span>
                        <span>Total Points: <span class="font-semibold text-gray-700" x-text="totalPoints()"></span></span>
                    </div>
                </div>

                <div class="bg-white rounded-xl shadow-lg p-4 flex justify-end gap-3">
                    <a href="{{ route('courses.show', $course) }}" class="px-4 py-2 rounded-lg border border-gray-300 text-gray-600 hover:bg-gray-50">Cancel</a>
                    <button type="submit" class="bg-gradient-to-r from-green-500 to-blue-500 text-white px-4 py-2 rounded-lg shadow hover:opacity-90">
                        <span x-text="draft ? 'Save Draft' : 'Publish ' + quizTypeLabel()"></span>
                    </button>
                </div>
            </form>
        </div>

        <!-- SIDEBAR -->
        <div class="space-y-6 xl:sticky xl:top-6">
            <div class="bg-white rounded-xl shadow-lg p-5">
                <h4 class="font-semibold text-gray-800 mb-3">Quiz Summary</h4>
                <div class="space-y-2 text-sm">
                    <div class="flex justify-between"><span class="text-gray-500">📋 Questions</span><span class="font-semibold" x-text="questions.length + bankSelected.length"></span></div>
                    <div class="flex justify-between"><span class="text-gray-500">⭐ Total Points</span><span class="font-semibold" x-text="totalPoints()"></span></div>
                    <div class="flex justify-between"><span class="text-gray-500">🕒 Estimated Time</span><span class="font-semibold" x-text="estimatedMinutes() + ' min'"></span></div>
                </div>

                <template x-if="questions.length + bankSelected.length > 0">
                    <div class="mt-4 pt-4 border-t space-y-1.5">
                        <p class="text-xs font-semibold text-gray-400 uppercase mb-1">Question Types</p>
                        <template x-for="row in typeBreakdown()" :key="row.type">
                            <div class="flex items-center justify-between text-sm">
                                <span class="flex items-center gap-2 text-gray-600">
                                    <span class="w-2 h-2 rounded-full" :class="typeDotClass(row.type)"></span>
                                    <span x-text="typeLabel(row.type)"></span>
                                </span>
                                <span class="font-medium text-gray-700" x-text="row.count"></span>
                            </div>
                        </template>
                    </div>
                </template>
            </div>

            <div class="bg-white rounded-xl shadow-lg p-5" x-show="questions.length > 0">
                <h4 class="font-semibold text-gray-800 mb-3">Question Navigator</h4>
                <div class="grid grid-cols-6 gap-2">
                    <template x-for="(q, qi) in questions" :key="q._id">
                        <button type="button" @click="$refs.questionList.querySelector('#question-' + qi).scrollIntoView({behavior: 'smooth', block: 'center'})"
                            class="w-9 h-9 rounded-lg text-sm font-medium border flex items-center justify-center"
                            :class="q.question_text ? 'bg-green-600 text-white border-green-600' : 'bg-white text-gray-500 border-gray-300'"
                            x-text="qi + 1"></button>
                    </template>
                </div>
                <div class="flex items-center gap-3 mt-3 text-xs text-gray-500">
                    <span class="flex items-center gap-1"><span class="w-2.5 h-2.5 rounded bg-green-600 inline-block"></span> Completed</span>
                    <span class="flex items-center gap-1"><span class="w-2.5 h-2.5 rounded border border-gray-300 inline-block"></span> Not saved</span>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-lg p-5">
                <h4 class="font-semibold text-gray-800 mb-3">Tips</h4>
                <ul class="space-y-2 text-xs text-gray-500">
                    <li>💡 Drag questions by the handle to reorder them.</li>
                    <li>💡 Use the question bank to save time and reuse questions.</li>
                    <li>💡 Preview the quiz to see how students will view it.</li>
                </ul>
            </div>
        </div>
    </div>

    <!-- PREVIEW MODAL -->
    <div x-show="previewOpen" x-cloak class="fixed inset-0 bg-black/50 z-40 flex items-center justify-center p-4" @click.self="previewOpen = false">
        <div class="bg-white rounded-xl shadow-xl max-w-2xl w-full max-h-[85vh] overflow-y-auto">
            <div class="sticky top-0 bg-blue-50 border-b border-blue-200 px-6 py-3 flex justify-between items-center">
                <p class="text-sm text-blue-800 font-medium">🔍 Preview — this is how students will see it</p>
                <button type="button" @click="previewOpen = false" class="text-blue-800 hover:text-blue-900">✕</button>
            </div>
            <div class="p-6 space-y-4">
                <h3 class="text-lg font-bold text-gray-800" x-text="title || 'Untitled Quiz'"></h3>

                <template x-for="(q, qi) in previewQuestions()" :key="qi">
                    <div class="border rounded-lg p-4">
                        <p class="font-medium text-gray-800 mb-2" x-text="(qi + 1) + '. ' + (q.question_text || '(no text yet)') + ' (' + (q.points || 0) + ' pts)'"></p>

                        <template x-if="q.type === 'multiple_choice' || q.type === 'true_false' || q.type === 'multiple_answer'">
                            <div class="space-y-1">
                                <template x-for="opt in q.options" :key="opt.option_text">
                                    <label class="flex items-center gap-2 text-sm text-gray-600">
                                        <input :type="q.type === 'multiple_answer' ? 'checkbox' : 'radio'" disabled>
                                        <span x-text="opt.option_text || '(empty option)'"></span>
                                    </label>
                                </template>
                            </div>
                        </template>

                        <template x-if="q.type === 'matching'">
                            <div class="space-y-1 text-sm text-gray-600">
                                <template x-for="opt in q.options" :key="opt.option_text">
                                    <p x-text="(opt.option_text || '(prompt)') + ' ↔ Select match...'"></p>
                                </template>
                            </div>
                        </template>

                        <template x-if="q.type === 'numerical'">
                            <input type="number" disabled placeholder="Your answer..." class="border-gray-300 rounded-md text-sm max-w-xs">
                        </template>

                        <template x-if="q.type === 'fill_blank'">
                            <input type="text" disabled placeholder="Your answer..." class="border-gray-300 rounded-md text-sm w-full">
                        </template>

                        <template x-if="q.type === 'short_answer' || q.type === 'essay'">
                            <textarea disabled rows="2" placeholder="Your answer..." class="border-gray-300 rounded-md text-sm w-full"></textarea>
                        </template>
                    </div>
                </template>

                <p x-show="previewQuestions().length === 0" class="text-gray-400 text-sm italic">No questions yet — add one to preview it here.</p>
            </div>

            <div class="sticky bottom-0 bg-white border-t px-6 py-3 flex justify-end gap-2">
                <button type="button" @click="previewOpen = false"
                    class="border px-4 py-2 rounded-lg text-sm text-gray-600 hover:bg-gray-50">
                    ← Continue Editing
                </button>
                <button type="button" @click="confirmPublish()"
                    class="bg-gradient-to-r from-green-500 to-blue-500 text-white px-4 py-2 rounded-lg shadow hover:opacity-90 text-sm font-medium"
                    x-text="'✅ Confirm & Publish ' + quizTypeLabel()">
                </button>
            </div>
        </div>
    </div>
    </div>

    <script>
        function quizBuilder() {
            return {
                questions: [],
                bankSelected: [],
                bankQuestionsData: @js($bankQuestions->keyBy('id')->map(fn ($q) => [
                    'type' => $q->type,
                    'question_text' => $q->question_text,
                    'points' => (float) $q->points,
                    'options' => $q->options->map(fn ($o) => ['option_text' => $o->option_text, 'match_text' => $o->match_text])->values(),
                ])),
                draft: false,
                previewOpen: false,
                previewConfirmed: false,
                type: '{{ old('type', $presetType) }}',
                title: '',
                _nextId: 1,
                init() {
                    this.$nextTick(() => {
                        if (window.Sortable && this.$refs.questionList) {
                            Sortable.create(this.$refs.questionList, {
                                handle: '.drag-handle',
                                animation: 150,
                                onEnd: (evt) => {
                                    const moved = this.questions.splice(evt.oldIndex, 1)[0];
                                    this.questions.splice(evt.newIndex, 0, moved);
                                },
                            });
                        }
                    });
                },
                addQuestion() {
                    this.questions.push({
                        _id: this._nextId++,
                        type: 'multiple_choice',
                        question_text: '',
                        points: 1,
                        correct_option: 0,
                        correct_options: [],
                        options: [{ option_text: '' }, { option_text: '' }],
                        correct_answer: '',
                        tolerance: '',
                        accepted_answers: '',
                    });

                    const index = this.questions.length - 1;

                    this.$nextTick(() => {
                        const el = this.$refs.questionList.querySelector('#question-' + index);
                        if (! el) return;

                        el.scrollIntoView({ behavior: 'smooth', block: 'center' });

                        const input = el.querySelector('input[type=text]');
                        if (input) input.focus();
                    });
                },
                resetOptionsForType(q) {
                    if (q.type === 'true_false') {
                        q.options = [{ option_text: 'True' }, { option_text: 'False' }];
                        q.correct_option = 0;
                    } else if (q.type === 'multiple_choice' && q.options.length < 2) {
                        q.options = [{ option_text: '' }, { option_text: '' }];
                    } else if (q.type === 'multiple_answer') {
                        q.correct_options = [];
                        if (q.options.length < 2 || q.options[0].match_text !== undefined) {
                            q.options = [{ option_text: '' }, { option_text: '' }];
                        }
                    } else if (q.type === 'matching') {
                        q.options = [{ option_text: '', match_text: '' }, { option_text: '', match_text: '' }];
                    }
                },
                toggleBankQuestion(id, checked) {
                    if (checked) {
                        this.bankSelected.push(id);
                    } else {
                        this.bankSelected = this.bankSelected.filter(i => i !== id);
                    }
                },
                totalPoints() {
                    const authored = this.questions.reduce((sum, q) => sum + (parseFloat(q.points) || 0), 0);
                    const bank = this.bankSelected.reduce((sum, id) => sum + (this.bankQuestionsData[id]?.points || 0), 0);
                    return Math.round((authored + bank) * 100) / 100;
                },
                estimatedMinutes() {
                    return Math.max(1, Math.round((this.questions.length + this.bankSelected.length) * 1.5));
                },
                typeBreakdown() {
                    const counts = {};
                    this.questions.forEach(q => counts[q.type] = (counts[q.type] || 0) + 1);
                    this.bankSelected.forEach(id => {
                        const t = this.bankQuestionsData[id]?.type;
                        if (t) counts[t] = (counts[t] || 0) + 1;
                    });
                    return Object.keys(counts).map(type => ({ type, count: counts[type] }));
                },
                typeLabel(type) {
                    return ({
                        multiple_choice: 'Multiple Choice', true_false: 'True / False', multiple_answer: 'Multiple Answer',
                        matching: 'Matching', numerical: 'Numerical', fill_blank: 'Fill in the Blank',
                        short_answer: 'Identification', essay: 'Essay',
                    })[type] || type;
                },
                typeDotClass(type) {
                    return ({
                        multiple_choice: 'bg-blue-500', true_false: 'bg-green-500', multiple_answer: 'bg-orange-500',
                        matching: 'bg-sky-500', numerical: 'bg-pink-500', fill_blank: 'bg-yellow-500',
                        short_answer: 'bg-yellow-500', essay: 'bg-gray-500',
                    })[type] || 'bg-gray-400';
                },
                typeBadgeClass(type) {
                    return ({
                        multiple_choice: 'bg-blue-100 text-blue-700', true_false: 'bg-green-100 text-green-700', multiple_answer: 'bg-orange-100 text-orange-700',
                        matching: 'bg-sky-100 text-sky-700', numerical: 'bg-pink-100 text-pink-700', fill_blank: 'bg-yellow-100 text-yellow-700',
                        short_answer: 'bg-yellow-100 text-yellow-700', essay: 'bg-gray-100 text-gray-700',
                    })[type] || 'bg-gray-100 text-gray-700';
                },
                previewQuestions() {
                    const authored = this.questions.map(q => ({ type: q.type, question_text: q.question_text, points: q.points, options: q.options }));
                    const bank = this.bankSelected.map(id => this.bankQuestionsData[id]).filter(Boolean);
                    return authored.concat(bank);
                },
                quizTypeLabel() {
                    return this.type === 'exam' ? 'Exam' : 'Quiz';
                },
                submitAs(isDraft) {
                    this.draft = isDraft;
                    this.$nextTick(() => this.$refs.form.requestSubmit());
                },
                confirmPublish() {
                    this.previewOpen = false;
                    this.previewConfirmed = true;
                    this.draft = false;
                    this.$nextTick(() => this.$refs.form.requestSubmit());
                },
            };
        }
    </script>
</x-app-layout>

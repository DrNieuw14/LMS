<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            New Assessment — {{ $course->code }}
        </h2>
    </x-slot>

    <div class="bg-white rounded-xl shadow-lg p-6 lg:p-8 max-w-3xl"
        x-data="quizBuilder()">

        <form method="POST" action="{{ route('quizzes.store', $course) }}" class="space-y-4"
            @submit="if (questions.length === 0 && $el.querySelectorAll('input[name=\'bank_question_ids[]\']:checked').length === 0) { $event.preventDefault(); alert('Add at least one question, either new or from the question bank.'); }">
            @csrf

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Type</label>
                <select name="type" required class="border-gray-300 rounded-md shadow-sm block w-full max-w-xs">
                    @foreach(\App\Models\Quiz::TYPES as $t)
                        @php($meta = \App\Models\Quiz::TYPE_META[$t])
                        <option value="{{ $t }}" {{ old('type', $presetType) === $t ? 'selected' : '' }}>
                            {{ $meta['icon'] }} {{ $meta['label'] }} — {{ $meta['description'] }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Title</label>
                <input type="text" name="title" required class="border-gray-300 rounded-md shadow-sm block w-full">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Description</label>
                <textarea name="description" rows="2" class="border-gray-300 rounded-md shadow-sm block w-full"></textarea>
            </div>

            <div class="grid grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Time Limit (minutes)</label>
                    <input type="number" min="1" name="time_limit_minutes" class="border-gray-300 rounded-md shadow-sm block w-full">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Max Attempts</label>
                    <input type="number" min="1" name="max_attempts" value="1" required class="border-gray-300 rounded-md shadow-sm block w-full">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Available Until</label>
                    <input type="text" data-flatpickr name="available_until" autocomplete="off" placeholder="No deadline"
                        class="border-gray-300 rounded-md shadow-sm block w-full">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4 items-end">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Module (optional)</label>
                    <select name="course_module_id" class="border-gray-300 rounded-md shadow-sm block w-full">
                        <option value="">No module</option>
                        @foreach($modules as $module)
                            <option value="{{ $module->id }}">{{ $module->title }}</option>
                        @endforeach
                    </select>
                </div>
                <label class="flex items-center gap-2 text-sm text-gray-700 pb-2">
                    <input type="checkbox" name="shuffle_questions" value="1" class="rounded border-gray-300 text-green-600 focus:ring-green-500">
                    Shuffle question order for each student
                </label>
            </div>

            @if($bankQuestions->isNotEmpty())
                <hr class="my-6">

                <h3 class="font-semibold text-gray-800 mb-3">Add from Question Bank</h3>
                <p class="text-xs text-gray-400 mb-3">Reuse questions already in {{ $course->code }}'s bank. <a href="{{ route('question-bank.index', $course) }}" class="text-blue-600 hover:underline">Manage the bank →</a></p>

                <div class="border rounded-lg divide-y max-h-64 overflow-y-auto mb-6">
                    @foreach($bankQuestions as $bq)
                        <label class="flex items-start gap-2 p-3 text-sm hover:bg-gray-50 cursor-pointer">
                            <input type="checkbox" name="bank_question_ids[]" value="{{ $bq->id }}" class="mt-1 rounded border-gray-300 text-green-600 focus:ring-green-500">
                            <span class="min-w-0">
                                <span class="text-[10px] font-semibold text-gray-400 uppercase">{{ str_replace('_', ' ', $bq->type) }}</span>
                                <span class="block text-gray-700">{{ $bq->question_text }}</span>
                                <span class="text-xs text-gray-400">{{ $bq->points }} pts</span>
                            </span>
                        </label>
                    @endforeach
                </div>
            @endif

            <hr class="my-6">

            <h3 class="font-semibold text-gray-800 mb-3">New Questions</h3>

            <template x-for="(q, qi) in questions" :key="qi">
                <div class="border rounded-lg p-4 mb-4 bg-gray-50">
                    <div class="flex justify-between items-start mb-3">
                        <span class="text-xs font-bold text-gray-400">QUESTION <span x-text="qi + 1"></span></span>
                        <button type="button" @click="questions.splice(qi, 1)" class="text-red-600 text-xs hover:underline">Remove</button>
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
                            <option value="short_answer">Short Answer (manual grading)</option>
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

            <p x-show="questions.length === 0" class="text-gray-400 text-sm italic mb-4">Add a new question, or pick some from the bank above.</p>

            <button type="button" @click="addQuestion()"
                class="bg-white border px-4 py-2 rounded-lg shadow-sm hover:bg-gray-50 text-sm mb-6">
                + Add Question
            </button>

            <div class="flex justify-end gap-3 pt-2 border-t">
                <a href="{{ route('courses.show', $course) }}" class="px-4 py-2 rounded-lg border text-gray-600 hover:bg-gray-50 mt-4">Cancel</a>
                <button type="submit" class="bg-gradient-to-r from-green-500 to-blue-500 text-white px-4 py-2 rounded-lg shadow hover:opacity-90 mt-4">
                    Create Assessment
                </button>
            </div>
        </form>

    </div>

    <script>
        function quizBuilder() {
            return {
                questions: [],
                addQuestion() {
                    this.questions.push({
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
            };
        }
    </script>
</x-app-layout>

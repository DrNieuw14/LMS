<x-app-layout>

    <div class="bg-white rounded-xl shadow-lg p-6 lg:p-8 max-w-2xl mx-auto"
        x-data="questionForm({{ Js::from($question ? [
            'type' => $question->type,
            'correct_option' => $question->options->search(fn ($o) => $o->is_correct) ?: 0,
            'correct_options' => $question->options->filter(fn ($o) => $o->is_correct)->keys()->values()->all(),
            'options' => $question->options->map(fn ($o) => ['option_text' => $o->option_text, 'match_text' => $o->match_text])->values()->all(),
        ] : []) }})">

        <div class="flex items-center justify-between mb-6">
            <div>
                <h3 class="text-xl font-bold text-gray-800">{{ $question ? 'Edit Question' : 'Add Question' }}</h3>
                <p class="text-sm text-gray-500 mt-1">{{ $course->code }} question bank</p>
            </div>
            <a href="{{ route('question-bank.index', $course) }}" class="text-sm text-blue-600 hover:text-blue-800 hover:underline">← Back to Bank</a>
        </div>

        <form method="POST" action="{{ $question ? route('question-bank.update', [$course, $question]) : route('question-bank.store', $course) }}" class="space-y-4">
            @csrf
            @if($question) @method('PUT') @endif

            <div class="grid grid-cols-3 gap-3">
                <div class="col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Question Text</label>
                    <input type="text" name="question_text" value="{{ old('question_text', $question->question_text ?? '') }}" required
                        class="border-gray-300 rounded-md shadow-sm block w-full">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Points</label>
                    <input type="number" step="0.01" min="0.01" name="points" value="{{ old('points', $question->points ?? 1) }}" required
                        class="border-gray-300 rounded-md shadow-sm block w-full">
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Type</label>
                <select name="type" x-model="q.type" @change="resetOptionsForType()" class="border-gray-300 rounded-md shadow-sm block w-full">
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
                        <input type="radio" name="correct_option" :value="oi" x-model.number="q.correct_option">
                        <input type="text" x-model="opt.option_text" :name="'options[' + oi + '][option_text]'"
                            :readonly="q.type === 'true_false'" class="border-gray-300 rounded-md shadow-sm block w-full text-sm">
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
                        <input type="checkbox" name="correct_options[]" :value="oi" x-model="q.correct_options">
                        <input type="text" x-model="opt.option_text" :name="'options[' + oi + '][option_text]'"
                            class="border-gray-300 rounded-md shadow-sm block w-full text-sm">
                        <button type="button" x-show="q.options.length > 2" @click="q.options.splice(oi, 1)" class="text-red-500 text-xs">✕</button>
                    </div>
                </template>
                <button type="button" @click="q.options.push({option_text: ''})" class="text-blue-600 text-xs hover:underline">+ Add Option</button>
            </div>

            <div x-show="q.type === 'matching'" x-cloak>
                <label class="block text-xs font-medium text-gray-700 mb-1">Pairs — prompt and its correct match</label>
                <template x-for="(opt, oi) in q.options" :key="oi">
                    <div class="flex items-center gap-2 mb-2">
                        <input type="text" x-model="opt.option_text" :name="'options[' + oi + '][option_text]'"
                            placeholder="Prompt" class="border-gray-300 rounded-md shadow-sm block w-full text-sm">
                        <span class="text-gray-400 text-xs">↔</span>
                        <input type="text" x-model="opt.match_text" :name="'options[' + oi + '][match_text]'"
                            placeholder="Correct match" class="border-gray-300 rounded-md shadow-sm block w-full text-sm">
                        <button type="button" x-show="q.options.length > 2" @click="q.options.splice(oi, 1)" class="text-red-500 text-xs">✕</button>
                    </div>
                </template>
                <button type="button" @click="q.options.push({option_text: '', match_text: ''})" class="text-blue-600 text-xs hover:underline">+ Add Pair</button>
            </div>

            <div x-show="q.type === 'numerical'" x-cloak class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">Correct Answer</label>
                    <input type="number" step="any" name="correct_answer" value="{{ old('correct_answer', $question->correct_answer ?? '') }}"
                        class="border-gray-300 rounded-md shadow-sm block w-full text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">Tolerance ± (optional)</label>
                    <input type="number" step="any" min="0" name="tolerance" value="{{ old('tolerance', $question->tolerance ?? '') }}"
                        class="border-gray-300 rounded-md shadow-sm block w-full text-sm">
                </div>
            </div>

            <div x-show="q.type === 'fill_blank'" x-cloak>
                <label class="block text-xs font-medium text-gray-700 mb-1">Accepted Answers (comma-separated, case-insensitive)</label>
                <input type="text" name="accepted_answers" value="{{ old('accepted_answers', implode(', ', $question->accepted_answers ?? [])) }}"
                    placeholder="e.g. Paris, City of Paris" class="border-gray-300 rounded-md shadow-sm block w-full text-sm">
            </div>

            <div class="flex justify-end gap-3 pt-4 border-t">
                <a href="{{ route('question-bank.index', $course) }}" class="px-4 py-2 rounded-lg border text-gray-600 hover:bg-gray-50">Cancel</a>
                <button type="submit" class="bg-gradient-to-r from-green-500 to-blue-500 text-white px-4 py-2 rounded-lg shadow hover:opacity-90">
                    {{ $question ? 'Save Changes' : 'Add Question' }}
                </button>
            </div>
        </form>

    </div>

    <script>
        function questionForm(existing) {
            return {
                q: {
                    type: existing.type || 'multiple_choice',
                    correct_option: existing.correct_option ?? 0,
                    correct_options: existing.correct_options || [],
                    options: existing.options && existing.options.length ? existing.options : [{ option_text: '' }, { option_text: '' }],
                },
                resetOptionsForType() {
                    if (this.q.type === 'true_false') {
                        this.q.options = [{ option_text: 'True' }, { option_text: 'False' }];
                        this.q.correct_option = 0;
                    } else if (this.q.type === 'matching') {
                        this.q.options = [{ option_text: '', match_text: '' }, { option_text: '', match_text: '' }];
                    } else if ((this.q.type === 'multiple_choice' || this.q.type === 'multiple_answer') && (this.q.options.length < 2 || this.q.options[0].match_text !== undefined)) {
                        this.q.options = [{ option_text: '' }, { option_text: '' }];
                    }
                },
            };
        }
    </script>
</x-app-layout>

<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            New Quiz — {{ $course->code }}
        </h2>
    </x-slot>

    <div class="bg-white rounded-xl shadow-lg p-6 lg:p-8 max-w-3xl"
        x-data="quizBuilder()">

        <form method="POST" action="{{ route('quizzes.store', $course) }}" class="space-y-4" @submit="questions.length === 0 && $event.preventDefault()">
            @csrf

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
                    <input type="datetime-local" name="available_until" class="border-gray-300 rounded-md shadow-sm block w-full">
                </div>
            </div>

            <hr class="my-6">

            <h3 class="font-semibold text-gray-800 mb-3">Questions</h3>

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
                </div>
            </template>

            <p x-show="questions.length === 0" class="text-gray-400 text-sm italic mb-4">Add at least one question below.</p>

            <button type="button" @click="addQuestion()"
                class="bg-white border px-4 py-2 rounded-lg shadow-sm hover:bg-gray-50 text-sm mb-6">
                + Add Question
            </button>

            <div class="flex justify-end gap-3 pt-2 border-t">
                <a href="{{ route('courses.show', $course) }}" class="px-4 py-2 rounded-lg border text-gray-600 hover:bg-gray-50 mt-4">Cancel</a>
                <button type="submit" class="bg-gradient-to-r from-green-500 to-blue-500 text-white px-4 py-2 rounded-lg shadow hover:opacity-90 mt-4">
                    Create Quiz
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
                        options: [{ option_text: '' }, { option_text: '' }],
                    });
                },
                resetOptionsForType(q) {
                    if (q.type === 'true_false') {
                        q.options = [{ option_text: 'True' }, { option_text: 'False' }];
                        q.correct_option = 0;
                    } else if (q.type === 'multiple_choice' && q.options.length < 2) {
                        q.options = [{ option_text: '' }, { option_text: '' }];
                    }
                },
            };
        }
    </script>
</x-app-layout>

<?php

namespace App\Services;

use App\Models\Course;
use App\Models\QuizQuestion;

/**
 * Shared question-bank persistence logic used by both QuestionBankController
 * (managing the bank directly) and QuizController (authoring a new question
 * inline while building a quiz) — kept in one place so the two flows can
 * never drift apart on how each question type's options get saved.
 */
class QuizQuestionService
{
    public function create(Course $course, array $data): QuizQuestion
    {
        $question = $course->questionBank()->create($this->attributes($data));

        $this->saveOptions($question, $data);

        return $question;
    }

    public function update(QuizQuestion $question, array $data): void
    {
        $question->options()->delete();
        $question->update($this->attributes($data));
        $this->saveOptions($question, $data);
    }

    private function attributes(array $data): array
    {
        return [
            'type' => $data['type'],
            'question_text' => $data['question_text'],
            'points' => $data['points'],
            'correct_answer' => $data['type'] === 'numerical' ? ($data['correct_answer'] ?? null) : null,
            'tolerance' => $data['type'] === 'numerical' ? ($data['tolerance'] ?? null) : null,
            'accepted_answers' => $data['type'] === 'fill_blank' ? $this->parseAcceptedAnswers($data['accepted_answers'] ?? null) : null,
        ];
    }

    private function saveOptions(QuizQuestion $question, array $data): void
    {
        $options = $data['options'] ?? [];

        if (in_array($data['type'], QuizQuestion::SINGLE_SELECT_TYPES, true)) {
            $correctIndex = (int) ($data['correct_option'] ?? -1);

            foreach ($options as $i => $opt) {
                if (empty($opt['option_text'])) {
                    continue;
                }

                $question->options()->create([
                    'option_text' => $opt['option_text'],
                    'is_correct' => $i === $correctIndex,
                    'sort_order' => $i,
                ]);
            }
        } elseif (in_array($data['type'], QuizQuestion::MULTI_SELECT_TYPES, true)) {
            $correctSet = array_map('intval', $data['correct_options'] ?? []);

            foreach ($options as $i => $opt) {
                if (empty($opt['option_text'])) {
                    continue;
                }

                $question->options()->create([
                    'option_text' => $opt['option_text'],
                    'is_correct' => in_array((int) $i, $correctSet, true),
                    'sort_order' => $i,
                ]);
            }
        } elseif (in_array($data['type'], QuizQuestion::MATCHING_TYPES, true)) {
            foreach ($options as $i => $opt) {
                if (empty($opt['option_text']) || empty($opt['match_text'])) {
                    continue;
                }

                $question->options()->create([
                    'option_text' => $opt['option_text'],
                    'match_text' => $opt['match_text'],
                    'sort_order' => $i,
                ]);
            }
        }
    }

    public function parseAcceptedAnswers(?string $raw): ?array
    {
        if (empty($raw)) {
            return null;
        }

        $answers = collect(explode(',', $raw))
            ->map(fn ($v) => trim($v))
            ->filter()
            ->values()
            ->all();

        return $answers ?: null;
    }

    public function validationRules(): array
    {
        return [
            'type' => ['required', \Illuminate\Validation\Rule::in(QuizQuestion::TYPES)],
            'question_text' => ['required', 'string'],
            'points' => ['required', 'numeric', 'min:0.01'],
            'options' => ['nullable', 'array'],
            'options.*.option_text' => ['nullable', 'string'],
            'options.*.match_text' => ['nullable', 'string'],
            'correct_option' => ['nullable', 'integer'],
            'correct_options' => ['nullable', 'array'],
            'correct_options.*' => ['integer'],
            'correct_answer' => ['nullable', 'string'],
            'tolerance' => ['nullable', 'numeric', 'min:0'],
            'accepted_answers' => ['nullable', 'string'],
        ];
    }
}

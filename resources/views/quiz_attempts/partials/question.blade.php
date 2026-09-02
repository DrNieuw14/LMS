@php($readonly = $readonly ?? false)

<p class="font-medium text-gray-800 mb-3">
    {{ $number }}. {{ $question->question_text }}
    <span class="text-xs text-gray-400 font-normal">({{ $quiz->pointsFor($question) }} pts)</span>
</p>

@if($question->isSingleSelect())
    <div class="space-y-2">
        @foreach($question->options as $option)
            <label class="flex items-center gap-2 text-sm">
                <input type="radio" name="answers[{{ $question->id }}]" value="{{ $option->id }}" @disabled($readonly)>
                {{ $option->option_text }}
            </label>
        @endforeach
    </div>
@elseif($question->isMultiSelect())
    <p class="text-xs text-gray-400 mb-2">Select all that apply.</p>
    <div class="space-y-2">
        @foreach($question->options as $option)
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="answers[{{ $question->id }}][]" value="{{ $option->id }}" @disabled($readonly)>
                {{ $option->option_text }}
            </label>
        @endforeach
    </div>
@elseif($question->isMatching())
    @php($choices = $question->options->pluck('match_text')->filter()->unique()->sort()->values())
    <p class="text-xs text-gray-400 mb-2">Match each prompt to the correct answer.</p>
    <div class="space-y-2">
        @foreach($question->options as $option)
            <div class="flex items-center gap-3 text-sm">
                <span class="flex-1">{{ $option->option_text }}</span>
                <select name="answers[{{ $question->id }}][{{ $option->id }}]"
                    class="border-gray-300 rounded-md shadow-sm text-sm" @disabled($readonly)>
                    <option value="">Select match...</option>
                    @foreach($choices as $choice)
                        <option value="{{ $choice }}">{{ $choice }}</option>
                    @endforeach
                </select>
            </div>
        @endforeach
    </div>
@elseif($question->isNumerical())
    <input type="number" step="any" name="answers[{{ $question->id }}]" @disabled($readonly)
        class="border-gray-300 rounded-md shadow-sm block w-full text-sm max-w-xs" placeholder="Your answer...">
@elseif($question->isFillBlank())
    <input type="text" name="answers[{{ $question->id }}]" @disabled($readonly)
        class="border-gray-300 rounded-md shadow-sm block w-full text-sm" placeholder="Your answer...">
@else
    <textarea name="answers[{{ $question->id }}]" rows="{{ $question->type === 'essay' ? 5 : 2 }}" @disabled($readonly)
        class="border-gray-300 rounded-md shadow-sm block w-full text-sm"
        placeholder="{{ $question->type === 'essay' ? 'Write your essay answer...' : 'Your answer...' }}"></textarea>
@endif

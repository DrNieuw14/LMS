<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <a href="{{ route('courses.show', $course) }}#activities" class="text-sm text-blue-600 hover:text-blue-800 hover:underline">
                    &larr; {{ $course->code }} &middot; Activities
                </a>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight mt-1">
                    {{ $assignment->typeMeta()['icon'] }} {{ $assignment->title }}
                    @php($statusMeta = $assignment->statusMeta())
                    <span class="text-xs font-semibold px-2 py-0.5 rounded-full align-middle {{ $statusMeta['badge'] }}">{{ $statusMeta['icon'] }} {{ $statusMeta['label'] }}</span>
                </h2>
                <p class="text-sm text-gray-500">
                    {{ $assignment->typeMeta()['label'] }} · {{ $course->code }} · Due {{ $assignment->due_at->format('M d, Y g:i A') }} · {{ $assignment->max_score }} pts
                </p>
            </div>

            <div class="flex gap-2">
                @if($assignment->status === 'draft')
                    <form method="POST" action="{{ route('assignments.publish', [$course, $assignment]) }}">
                        @csrf
                        <button type="submit" class="bg-green-600 text-white px-4 py-2 rounded-lg shadow-sm hover:bg-green-700 text-sm">
                            🚀 Publish
                        </button>
                    </form>
                @elseif($assignment->status === 'archived')
                    <form method="POST" action="{{ route('assignments.restore', [$course, $assignment]) }}">
                        @csrf
                        <button type="submit" class="bg-white border px-4 py-2 rounded-lg shadow-sm hover:bg-gray-50 text-sm text-gray-700">
                            ♻️ Restore
                        </button>
                    </form>
                @else
                    <form method="POST" action="{{ route('assignments.archive', [$course, $assignment]) }}">
                        @csrf
                        <button type="submit" class="bg-white border px-4 py-2 rounded-lg shadow-sm hover:bg-gray-50 text-sm text-gray-700">
                            📦 Archive
                        </button>
                    </form>
                @endif

                <form method="POST" action="{{ route('assignments.destroy', [$course, $assignment]) }}"
                    onsubmit="return lmsConfirm(event, 'Delete this assignment and all submissions?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="bg-white border px-4 py-2 rounded-lg shadow-sm hover:bg-gray-50 text-sm text-red-600">
                        🗑 Delete
                    </button>
                </form>
            </div>
        </div>
    </x-slot>

    <x-flow-stepper :steps="[
        ['key' => 'hub', 'icon' => '📋', 'label' => 'Assessments & Activities'],
        ['key' => 'create', 'icon' => '✏️', 'label' => 'Create'],
        ['key' => 'publish', 'icon' => '🚀', 'label' => 'Publish'],
        ['key' => 'monitor', 'icon' => '👀', 'label' => 'Monitor'],
        ['key' => 'grade', 'icon' => '✅', 'label' => 'Grade'],
        ['key' => 'analyze', 'icon' => '📊', 'label' => 'Analyze'],
    ]" :current="$assignment->status === 'draft' ? 'publish' : ($assignment->submissions->whereNull('score')->count() > 0 ? 'grade' : 'monitor')" />

    <div class="bg-white rounded-xl shadow-lg p-6 lg:p-8 mt-6">

        @if(session('status'))
            <div class="mb-4 p-3 bg-green-100 text-green-800 rounded-lg text-sm">
                {{ session('status') }}
            </div>
        @endif

        @if($assignment->description)
            <p class="text-gray-700 mb-4">{{ $assignment->description }}</p>
        @endif

        @if($assignment->type === 'recitation')
            <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-6 text-sm">
                @if($assignment->recitation_type)
                    <div class="border rounded-lg p-3"><p class="text-xs text-gray-400 uppercase">Type</p><p class="font-medium text-gray-800">{{ $assignment->recitation_type }}</p></div>
                @endif
                @if($assignment->participation_focus)
                    <div class="border rounded-lg p-3"><p class="text-xs text-gray-400 uppercase">Focus</p><p class="font-medium text-gray-800">{{ $assignment->participation_focus }}</p></div>
                @endif
                @if($assignment->grading_weight)
                    <div class="border rounded-lg p-3"><p class="text-xs text-gray-400 uppercase">Grading Weight</p><p class="font-medium text-gray-800">{{ rtrim(rtrim(number_format((float) $assignment->grading_weight, 2), '0'), '.') }}%</p></div>
                @endif
                <div class="border rounded-lg p-3"><p class="text-xs text-gray-400 uppercase">Max Score</p><p class="font-medium text-gray-800">{{ rtrim(rtrim(number_format((float) $assignment->max_score, 2), '0'), '.') }} pts</p></div>
            </div>
        @endif

        @if($assignment->instructions)
            <div class="bg-gray-50 border rounded-lg p-4 mb-6 text-sm text-gray-600 whitespace-pre-line">
                {{ $assignment->instructions }}
            </div>
        @endif

        @if($assignment->attachments->isNotEmpty())
            <div class="mb-6">
                <p class="text-xs font-bold text-gray-400 uppercase tracking-wide mb-2">📎 Attachments</p>
                <div class="space-y-2">
                    @foreach($assignment->attachments as $attachment)
                        <div class="flex items-center justify-between border rounded-lg px-3 py-2">
                            <span class="text-sm text-gray-700 truncate">📄 {{ $attachment->title }} <span class="text-xs text-gray-400">{{ $attachment->humanSize() }}</span></span>
                            <a href="{{ route('assignments.attachments.download', [$course, $assignment, $attachment]) }}" class="text-blue-600 hover:underline text-sm shrink-0">Download</a>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        @if($assignment->hasRubric())
            <div class="mb-6">
                <p class="text-xs font-bold text-gray-400 uppercase tracking-wide mb-2">📐 Rubric</p>
                <div class="overflow-x-auto border rounded-lg">
                    <table class="min-w-full text-xs">
                        <thead class="bg-gray-50">
                            <tr class="text-left">
                                <th class="p-2 font-semibold text-gray-600">Criteria</th>
                                <th class="p-2 font-semibold text-green-700">Excellent (4)</th>
                                <th class="p-2 font-semibold text-blue-700">Good (3)</th>
                                <th class="p-2 font-semibold text-amber-700">Satisfactory (2)</th>
                                <th class="p-2 font-semibold text-red-700">Needs Improvement (1)</th>
                                <th class="p-2 font-semibold text-gray-600">Weight</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            @foreach($assignment->rubricCriteria as $criterion)
                                <tr>
                                    <td class="p-2 font-medium text-gray-800 align-top">{{ $criterion->title }}</td>
                                    <td class="p-2 text-gray-600 align-top">{{ $criterion->excellent_description }}</td>
                                    <td class="p-2 text-gray-600 align-top">{{ $criterion->good_description }}</td>
                                    <td class="p-2 text-gray-600 align-top">{{ $criterion->satisfactory_description }}</td>
                                    <td class="p-2 text-gray-600 align-top">{{ $criterion->needs_improvement_description }}</td>
                                    <td class="p-2 font-medium text-gray-800 align-top">{{ $criterion->weight }}%</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        @if($assignment->problemSetItems->isNotEmpty())
            @php($isGuideQuestions = $assignment->type === 'case_study')
            <div class="mb-6">
                <p class="text-xs font-bold text-gray-400 uppercase tracking-wide mb-2">
                    {{ $isGuideQuestions ? '❓ Guide Questions' : '🧩 Problems' }} ({{ $assignment->problemSetItems->count() }})
                </p>
                <div class="space-y-2">
                    @foreach($assignment->problemSetItems as $i => $problem)
                        <div class="border rounded-lg p-3">
                            <div class="flex items-start justify-between gap-3">
                                <p class="text-sm font-medium text-gray-800">{{ $i + 1 }}. {{ $problem->title }}</p>
                                <div class="flex items-center gap-2 shrink-0">
                                    @unless($isGuideQuestions)
                                        <span class="text-xs font-semibold px-2 py-0.5 rounded-full bg-gray-100 text-gray-600">{{ $problem->typeLabel() }}</span>
                                    @endunless
                                    <span class="text-xs text-gray-400">{{ rtrim(rtrim(number_format((float) $problem->points, 2), '0'), '.') }} pts</span>
                                </div>
                            </div>
                            @if($problem->description)
                                <p class="text-xs text-gray-500 mt-1">{{ $problem->description }}</p>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <h3 class="font-semibold text-gray-800 mb-3">
            Submissions ({{ $assignment->submissions->count() }} / {{ $course->students->count() }})
        </h3>

        @if($roster->isEmpty())
            <p class="text-gray-500 text-sm">No students enrolled yet.</p>
        @else
            <div class="space-y-3">
                @foreach($roster as $entry)
                    @php($submission = $entry->submission)
                    <div class="border rounded-lg p-4 {{ $submission ? '' : 'bg-gray-50 border-dashed' }}" x-data="{ open: false }">
                        <div class="flex justify-between items-start">
                            <div>
                                <p class="font-medium text-gray-800">
                                    {{ $entry->student->name }}
                                    @if($submission?->is_late)
                                        <span class="text-xs bg-red-100 text-red-700 px-2 py-0.5 rounded-full ml-1">Late</span>
                                    @endif
                                </p>

                                @if($submission)
                                    <p class="text-xs text-gray-400">
                                        {{ $assignment->type === 'recitation' ? 'Recorded' : 'Submitted' }} {{ $submission->submitted_at->diffForHumans() }}
                                        @if($submission->participation_level)
                                            @php($levelMeta = \App\Models\Assignment::PARTICIPATION_LEVELS[$submission->participation_level])
                                            @php($dotClass = ['green' => 'bg-green-100 text-green-700', 'blue' => 'bg-blue-100 text-blue-700', 'amber' => 'bg-amber-100 text-amber-700', 'purple' => 'bg-purple-100 text-purple-700', 'red' => 'bg-red-100 text-red-700'][$levelMeta['color']])
                                            <span class="text-xs font-semibold px-2 py-0.5 rounded-full ml-1 {{ $dotClass }}">{{ $levelMeta['label'] }}</span>
                                        @endif
                                    </p>

                                    @if($submission->text_content)
                                        <p class="text-sm text-gray-600 mt-2 whitespace-pre-line">{{ $submission->text_content }}</p>
                                    @endif

                                    @if($submission->file_path)
                                        <a href="{{ route('submissions.download', [$course, $assignment, $submission]) }}" class="text-blue-600 hover:underline text-sm block">⬇ Download File</a>
                                    @endif

                                    @if($submission->url)
                                        <a href="{{ $submission->url }}" target="_blank" rel="noopener" class="text-blue-600 hover:underline text-sm block">🔗 {{ $submission->url }}</a>
                                    @endif
                                @else
                                    <p class="text-xs text-gray-400">{{ $assignment->type === 'recitation' ? 'Not yet recorded.' : 'Nothing submitted yet.' }}</p>
                                @endif
                            </div>

                            <div class="text-right shrink-0 ml-4">
                                @if($assignment->type === 'recitation')
                                    @if($submission?->isGraded())
                                        <p class="font-semibold text-green-700">{{ $submission->score }} / {{ $assignment->max_score }}</p>
                                    @endif
                                    <button @click="open = !open" type="button" class="{{ $submission ? 'text-blue-600 hover:underline text-xs' : 'bg-blue-600 text-white px-3 py-1 rounded text-sm' }}">
                                        {{ $submission ? 'Edit' : 'Record' }}
                                    </button>
                                @elseif(! $submission)
                                    <span class="text-xs font-semibold px-2 py-0.5 rounded-full bg-gray-200 text-gray-500">Not Submitted</span>
                                @elseif($submission->isGraded())
                                    <p class="font-semibold text-green-700">{{ $submission->score }} / {{ $assignment->max_score }}</p>
                                    <button @click="open = !open" type="button" class="text-blue-600 hover:underline text-xs">Edit Grade</button>
                                @else
                                    <button @click="open = !open" type="button" class="bg-blue-600 text-white px-3 py-1 rounded text-sm">Grade</button>
                                @endif
                            </div>
                        </div>

                        @if($assignment->type === 'recitation')
                            <form :class="open ? '' : 'hidden'" method="POST" action="{{ route('submissions.record-participation', [$course, $assignment, $entry->student]) }}"
                                class="mt-3 pt-3 border-t flex items-end gap-3 flex-wrap">
                                @csrf

                                <div>
                                    <label class="block text-xs font-medium text-gray-700 mb-1">Participation</label>
                                    <select name="participation_level" class="border-gray-300 rounded-md shadow-sm text-sm">
                                        <option value="">— Not recorded —</option>
                                        @foreach(\App\Models\Assignment::PARTICIPATION_LEVELS as $key => $meta)
                                            <option value="{{ $key }}" {{ $submission?->participation_level === $key ? 'selected' : '' }}>{{ $meta['label'] }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div>
                                    <label class="block text-xs font-medium text-gray-700 mb-1">Score</label>
                                    <input type="number" step="0.01" min="0" max="{{ $assignment->max_score }}" name="score"
                                        value="{{ $submission->score ?? '' }}" required class="border-gray-300 rounded-md shadow-sm w-24">
                                </div>

                                <div class="flex-1 min-w-[10rem]">
                                    <label class="block text-xs font-medium text-gray-700 mb-1">Remarks (optional)</label>
                                    <input type="text" name="remarks" value="{{ $submission->feedback }}" class="border-gray-300 rounded-md shadow-sm block w-full">
                                </div>

                                <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-lg text-sm">Save</button>
                            </form>
                        @elseif($submission && $assignment->hasRubric())
                            @php($existingLevels = $submission->rubricGrades->keyBy('rubric_criterion_id'))
                            <form :class="open ? '' : 'hidden'" method="POST" action="{{ route('submissions.grade-rubric', [$course, $assignment, $submission]) }}"
                                class="mt-3 pt-3 border-t space-y-3">
                                @csrf

                                @foreach($assignment->rubricCriteria as $criterion)
                                    @php($achieved = $existingLevels->get($criterion->id)?->level_achieved)
                                    <div class="border rounded-lg p-3">
                                        <p class="text-sm font-medium text-gray-800 mb-2">{{ $criterion->title }} <span class="text-xs text-gray-400">({{ $criterion->weight }}%)</span></p>
                                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-xs">
                                            @foreach(\App\Models\RubricCriterion::LEVELS as $level => $label)
                                                <label class="flex items-start gap-1.5 border rounded-lg p-2 cursor-pointer {{ $achieved === $level ? 'border-blue-500 bg-blue-50' : 'border-gray-200' }}">
                                                    <input type="radio" name="levels[{{ $criterion->id }}]" value="{{ $level }}" {{ $achieved === $level ? 'checked' : '' }} required class="mt-0.5">
                                                    <span>
                                                        <span class="block font-semibold">{{ $label }} ({{ $level }})</span>
                                                        <span class="block text-gray-500">{{ $criterion->descriptionForLevel($level) }}</span>
                                                    </span>
                                                </label>
                                            @endforeach
                                        </div>
                                    </div>
                                @endforeach

                                <div>
                                    <label class="block text-xs font-medium text-gray-700 mb-1">Feedback (optional)</label>
                                    <input type="text" name="feedback" value="{{ $submission->feedback }}" class="border-gray-300 rounded-md shadow-sm block w-full text-sm">
                                </div>

                                <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-lg text-sm">Save Grade</button>
                            </form>
                        @elseif($submission)
                            <form :class="open ? '' : 'hidden'" method="POST" action="{{ route('submissions.grade', [$course, $assignment, $submission]) }}"
                                class="mt-3 pt-3 border-t flex items-end gap-3">
                                @csrf

                                <div>
                                    <label class="block text-xs font-medium text-gray-700 mb-1">Score</label>
                                    <input type="number" step="0.01" min="0" max="{{ $assignment->max_score }}" name="score"
                                        value="{{ $submission->score }}" required class="border-gray-300 rounded-md shadow-sm w-24">
                                </div>

                                <div class="flex-1">
                                    <label class="block text-xs font-medium text-gray-700 mb-1">Feedback (optional)</label>
                                    <input type="text" name="feedback" value="{{ $submission->feedback }}" class="border-gray-300 rounded-md shadow-sm block w-full">
                                </div>

                                <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-lg text-sm">Save</button>
                            </form>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif

    </div>
</x-app-layout>

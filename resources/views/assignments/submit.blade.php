@php($typeLabel = $assignment->typeMeta()['label'])

<x-app-layout>
    <x-slot name="header">
        <a href="{{ route('courses.show', $course) }}" class="text-sm text-blue-600 hover:text-blue-800 hover:underline">
            ← Back to Course
        </a>
    </x-slot>

    <x-flow-stepper :steps="[
        ['key' => 'hub', 'icon' => '📋', 'label' => 'My Activities'],
        ['key' => 'find', 'icon' => '🔍', 'label' => 'Find'],
        ['key' => 'submit', 'icon' => '📤', 'label' => 'Submit'],
        ['key' => 'track', 'icon' => '⏳', 'label' => 'Track'],
        ['key' => 'grade', 'icon' => '🏆', 'label' => 'Receive Grade'],
    ]" :current="! $submission ? 'submit' : ($submission->isGraded() ? 'grade' : 'track')" class="mb-6" />

    <div x-data="{
            text: @js(old('text_content', $submission?->text_content ?? '')),
            urlValue: @js(old('url', $submission?->url ?? '')),
            fileChosen: false,
        }">
    <div class="grid grid-cols-1 xl:grid-cols-[1fr_320px] gap-6 items-start">

        <div class="space-y-6">

            @if(session('status'))
                <div class="p-3 bg-green-100 text-green-800 rounded-lg text-sm">
                    {{ session('status') }}
                </div>
            @endif

            @if($errors->any())
                <div class="p-3 bg-red-100 text-red-800 rounded-lg text-sm">
                    {{ $errors->first() }}
                </div>
            @endif

            <!-- HEADER CARD -->
            <div class="bg-white rounded-xl shadow-lg p-6 flex items-start justify-between gap-4">
                <div class="flex items-center gap-3">
                    <div class="w-11 h-11 rounded-full bg-green-50 flex items-center justify-center text-xl shrink-0">{{ $assignment->typeMeta()['icon'] }}</div>
                    <div>
                        <h3 class="text-xl font-bold text-gray-800">{{ $assignment->title }}</h3>
                        <p class="text-sm text-gray-500">{{ $course->code }} &ndash; {{ $course->title }}</p>
                    </div>
                </div>
                <span class="text-sm font-semibold px-3 py-1.5 rounded-lg bg-green-100 text-green-700 shrink-0">{{ rtrim(rtrim(number_format((float) $assignment->max_score, 2), '0'), '.') }} pts</span>
            </div>

            <!-- STATUS BANNER -->
            @if($assignment->isPastDue() && ! $assignment->allow_late)
                <div class="bg-red-50 border border-red-200 rounded-xl p-4 text-sm">
                    <p class="font-semibold text-red-700">⏰ Past Due</p>
                    <p class="text-red-600">This assignment is past due and no longer accepts submissions.</p>
                </div>
            @elseif($assignment->isPastDue())
                <div class="bg-amber-50 border border-amber-200 rounded-xl p-4 text-sm">
                    <p class="font-semibold text-amber-700">⏰ Past Due</p>
                    <p class="text-amber-600">Due: {{ $assignment->due_at->format('M d, Y \a\t g:i A') }} — late submissions are still accepted.</p>
                </div>
            @elseif(! $submission)
                <div class="bg-amber-50 border border-amber-200 rounded-xl p-4 text-sm">
                    <p class="font-semibold text-amber-700">⏰ Due {{ $assignment->due_at->format('M d, Y \a\t g:i A') }}</p>
                    <p class="text-amber-600">
                        @if($assignment->allow_late)
                            Late submissions are accepted, but if nothing is submitted at all you'll automatically be scored 0.
                        @else
                            No late submissions are accepted — if nothing is submitted by then you'll automatically be scored 0.
                        @endif
                    </p>
                </div>
            @endif

            <!-- INSTRUCTIONS -->
            @if($assignment->description || $assignment->instructions)
                <div class="bg-white rounded-xl shadow-lg p-6">
                    <h4 class="font-semibold text-gray-800 mb-3">{{ $assignment->type === 'case_study' ? '📑 Case Scenario' : '📋 Instructions' }}</h4>
                    @if($assignment->description)
                        <p class="text-gray-700 mb-3">{{ $assignment->description }}</p>
                    @endif
                    @if($assignment->instructions)
                        <div class="bg-gray-50 border rounded-lg p-4 text-sm text-gray-600 whitespace-pre-line">{{ $assignment->instructions }}</div>
                    @endif
                </div>
            @endif

            <!-- ATTACHMENTS -->
            @if($assignment->attachments->isNotEmpty())
                <div class="bg-white rounded-xl shadow-lg p-6">
                    <h4 class="font-semibold text-gray-800 mb-3">📎 Attachments</h4>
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

            <!-- RUBRIC -->
            @if($assignment->hasRubric())
                <div class="bg-white rounded-xl shadow-lg p-6">
                    <h4 class="font-semibold text-gray-800 mb-3">📐 Rubric</h4>
                    @php($achievedLevels = $submission?->rubricGrades->keyBy('rubric_criterion_id'))
                    <div class="space-y-3">
                        @foreach($assignment->rubricCriteria as $criterion)
                            @php($achieved = $achievedLevels?->get($criterion->id)?->level_achieved)
                            <div class="border rounded-lg p-3">
                                <div class="flex items-center justify-between">
                                    <p class="text-sm font-medium text-gray-800">{{ $criterion->title }}</p>
                                    <span class="text-xs text-gray-400">{{ $criterion->weight }}%</span>
                                </div>
                                @if($achieved)
                                    <p class="text-xs mt-1"><span class="font-semibold text-blue-700">{{ \App\Models\RubricCriterion::LEVELS[$achieved] }} ({{ $achieved }}/4)</span> — {{ $criterion->descriptionForLevel($achieved) }}</p>
                                @else
                                    <p class="text-xs text-gray-400 mt-1">Not yet graded.</p>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <!-- PROBLEMS / GUIDE QUESTIONS -->
            @if($assignment->problemSetItems->isNotEmpty())
                @php($isGuideQuestions = $assignment->type === 'case_study')
                <div class="bg-white rounded-xl shadow-lg p-6">
                    <h4 class="font-semibold text-gray-800 mb-3">
                        {{ $isGuideQuestions ? '❓ Guide Questions' : '🧩 Problems' }} ({{ $assignment->problemSetItems->count() }})
                    </h4>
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

            <!-- EXISTING SUBMISSION -->
            @if($submission)
                <div class="bg-white rounded-xl shadow-lg p-6">
                    <h4 class="font-semibold text-gray-800 mb-3">✏️ Your Submission</h4>

                    <div class="border rounded-lg p-4 {{ $submission->auto_scored ? 'bg-red-50 border-red-200' : 'bg-gray-50' }}">
                        @if($submission->auto_scored)
                            <p class="text-sm font-semibold text-red-700">⏰ Missed Deadline</p>
                            <p class="text-xs text-red-600">No submission was received by the deadline — automatically scored.</p>
                        @else
                            <p class="text-sm font-medium text-gray-700">
                                Submitted
                                @if($submission->is_late) <span class="text-xs bg-red-100 text-red-700 px-2 py-0.5 rounded-full ml-1">Late</span> @endif
                            </p>
                            <p class="text-xs text-gray-400">{{ $submission->submitted_at?->diffForHumans() ?? '—' }}</p>
                        @endif

                        @if($submission->participation_level)
                            @php($levelMeta = \App\Models\Assignment::PARTICIPATION_LEVELS[$submission->participation_level])
                            @php($dotClass = ['green' => 'bg-green-100 text-green-700', 'blue' => 'bg-blue-100 text-blue-700', 'amber' => 'bg-amber-100 text-amber-700', 'purple' => 'bg-purple-100 text-purple-700', 'red' => 'bg-red-100 text-red-700'][$levelMeta['color']])
                            <span class="text-xs font-semibold px-2 py-0.5 rounded-full inline-block mt-2 {{ $dotClass }}">{{ $levelMeta['label'] }}</span>
                        @endif

                        @if($submission->isGraded())
                            <p class="mt-2 font-semibold {{ $submission->auto_scored ? 'text-red-700' : 'text-green-700' }}">Score: {{ $submission->score }} / {{ $assignment->max_score }}</p>
                            @if($submission->feedback)
                                <p class="text-sm text-gray-600 mt-1">Feedback: {{ $submission->feedback }}</p>
                            @endif
                        @else
                            <p class="mt-2 text-sm text-gray-500 italic">Not graded yet.</p>
                        @endif

                        @if($submission->file_path)
                            <a href="{{ route('submissions.download', [$course, $assignment, $submission]) }}" class="text-blue-600 hover:underline text-sm block mt-2">⬇ View my uploaded file</a>
                        @endif

                        @if($submission->url)
                            <a href="{{ $submission->url }}" target="_blank" rel="noopener" class="text-blue-600 hover:underline text-sm block mt-2">🔗 {{ $submission->url }}</a>
                        @endif
                    </div>
                </div>
            @endif

            <!-- SUBMISSION FORM -->
            @if($assignment->type !== 'recitation' && (! $assignment->isPastDue() || $assignment->allow_late))
                <div class="bg-white rounded-xl shadow-lg p-6">
                    <h4 class="font-semibold text-gray-800 mb-4">✏️ {{ $submission ? 'Update Your Submission' : 'Your Submission' }}</h4>

                    <form method="POST" action="{{ route('submissions.store', [$course, $assignment]) }}" enctype="multipart/form-data" class="space-y-4">
                        @csrf

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Text Submission (optional)</label>
                            <div class="relative">
                                <textarea name="text_content" x-model="text" maxlength="5000" rows="6"
                                    placeholder="Type your answer here..."
                                    class="border-gray-300 rounded-md shadow-sm block w-full">{{ old('text_content', $submission?->text_content) }}</textarea>
                                <span class="absolute right-3 bottom-2 text-xs text-gray-400" x-text="text.length + ' / 5000'"></span>
                            </div>
                        </div>

                        @if($assignment->allow_file_submission)
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">File Attachment (optional)</label>
                                <input type="file" name="file" @change="fileChosen = $event.target.files.length > 0" class="block w-full text-sm">
                                <p class="text-xs text-gray-400 mt-1">Max file size 20 MB.</p>
                            </div>
                        @endif

                        @if($assignment->allow_url_submission)
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Link/URL (optional)</label>
                                <input type="url" name="url" x-model="urlValue" value="{{ old('url', $submission?->url) }}" placeholder="https://..."
                                    class="border-gray-300 rounded-md shadow-sm block w-full">
                            </div>
                        @endif

                        <div class="border rounded-lg p-3 bg-gray-50">
                            <p class="text-xs font-semibold text-gray-500 uppercase mb-2">Before you submit</p>
                            <p class="text-sm flex items-center gap-2" :class="text.trim() ? 'text-green-700' : 'text-gray-400'">
                                <span x-text="text.trim() ? '✅' : '⬜'"></span> Written answer added
                            </p>
                            @if($assignment->allow_file_submission)
                                <p class="text-sm flex items-center gap-2" :class="fileChosen ? 'text-green-700' : 'text-gray-400'">
                                    <span x-text="fileChosen ? '✅' : '⬜'"></span> File attached
                                </p>
                            @endif
                            @if($assignment->allow_url_submission)
                                <p class="text-sm flex items-center gap-2" :class="urlValue.trim() ? 'text-green-700' : 'text-gray-400'">
                                    <span x-text="urlValue.trim() ? '✅' : '⬜'"></span> Link added
                                </p>
                            @endif
                        </div>

                        <div class="flex justify-end gap-2 pt-2">
                            <a href="{{ route('courses.show', $course) }}" class="border px-5 py-2 rounded-lg text-sm text-gray-600 hover:bg-gray-50">Cancel</a>
                            <button type="submit" class="bg-gradient-to-r from-green-500 to-blue-500 text-white px-5 py-2 rounded-lg shadow hover:opacity-90 text-sm font-medium">
                                ➤ {{ $submission ? 'Resubmit' : 'Submit '.$typeLabel }}
                            </button>
                        </div>
                    </form>
                </div>
            @endif

        </div>

        <!-- SIDEBAR -->
        <div class="space-y-6 xl:sticky xl:top-6">

            <div class="bg-white rounded-xl shadow-lg p-5">
                <h4 class="font-semibold text-gray-800 mb-3">ℹ️ Activity Information</h4>
                <div class="space-y-3 text-sm">
                    <div class="flex items-start gap-2">
                        <span class="shrink-0">📅</span>
                        <div>
                            <p class="text-xs text-gray-400 uppercase">Due Date</p>
                            <p class="text-gray-800 font-medium">{{ $assignment->due_at->format('M d, Y (g:i A)') }}</p>
                            @if($assignment->isPastDue())
                                <span class="text-xs font-semibold px-2 py-0.5 rounded-full bg-red-100 text-red-700">Past Due</span>
                            @endif
                        </div>
                    </div>
                    <div class="flex items-start gap-2">
                        <span class="shrink-0">⭐</span>
                        <div>
                            <p class="text-xs text-gray-400 uppercase">Points</p>
                            <p class="text-gray-800 font-medium">{{ rtrim(rtrim(number_format((float) $assignment->max_score, 2), '0'), '.') }} pts</p>
                        </div>
                    </div>
                    <div class="flex items-start gap-2">
                        <span class="shrink-0">📄</span>
                        <div>
                            <p class="text-xs text-gray-400 uppercase">Activity Type</p>
                            <p class="text-gray-800 font-medium">{{ $typeLabel }}</p>
                        </div>
                    </div>
                    <div class="flex items-start gap-2">
                        <span class="shrink-0">📎</span>
                        <div>
                            <p class="text-xs text-gray-400 uppercase">Max File Size</p>
                            <p class="text-gray-800 font-medium">20 MB</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-lg p-5">
                <h4 class="font-semibold text-gray-800 mb-3">🕐 Submission Status</h4>

                @if(! $submission)
                    <span class="inline-block text-xs font-semibold px-3 py-1 rounded-full bg-gray-100 text-gray-600">Not Submitted</span>
                    <p class="text-xs text-gray-500 mt-2">You have not submitted this activity yet.</p>
                @elseif($submission->auto_scored)
                    <span class="inline-block text-xs font-semibold px-3 py-1 rounded-full bg-red-100 text-red-700">⏰ Missed Deadline</span>
                    <p class="text-xs text-gray-500 mt-2">Automatically scored — no submission was received.</p>
                @elseif($submission->isGraded())
                    <span class="inline-block text-xs font-semibold px-3 py-1 rounded-full bg-green-100 text-green-700">Graded</span>
                    <p class="text-xs text-gray-500 mt-2">Score: {{ $submission->score }} / {{ $assignment->max_score }}</p>
                @else
                    <span class="inline-block text-xs font-semibold px-3 py-1 rounded-full bg-amber-100 text-amber-700">Submitted</span>
                    <p class="text-xs text-gray-500 mt-2">Waiting to be graded.</p>
                @endif
            </div>

            <div class="bg-white rounded-xl shadow-lg p-5">
                <h4 class="font-semibold text-gray-800 mb-3">💡 Tips for Submission</h4>
                <ul class="space-y-1.5 text-xs text-gray-500">
                    <li>✔️ Read the instructions carefully.</li>
                    <li>✔️ Make sure your file is not corrupted.</li>
                    <li>✔️ Submit before the deadline to avoid a missed-deadline score.</li>
                </ul>
            </div>

            @if($course->faculty)
                <div class="bg-blue-50 border border-blue-200 rounded-xl p-5">
                    <h4 class="font-semibold text-blue-900 mb-1">💬 Need Assistance?</h4>
                    <p class="text-xs text-blue-800 mb-3">If you have questions about this activity, message your instructor.</p>
                    <a href="{{ route('messages.create', ['course_id' => $course->id, 'recipient_id' => $course->faculty->id]) }}"
                        class="block text-center bg-white border border-blue-200 text-blue-700 text-sm font-medium py-2 rounded-lg hover:bg-blue-100 transition">
                        ✉️ Send Message
                    </a>
                </div>
            @endif

        </div>

    </div>
    </div>
</x-app-layout>

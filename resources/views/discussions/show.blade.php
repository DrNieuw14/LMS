@php
    $isOpen = ! $assignment->isPastDue() || $assignment->allow_late;
    $flowCurrent = $manageable
        ? ($assignment->status === 'draft' ? 'publish' : ($submissions->whereNull('score')->count() > 0 ? 'grade' : 'monitor'))
        : (! $mySubmission ? 'submit' : ($mySubmission->isGraded() ? 'grade' : 'track'));
@endphp

<x-app-layout>
    <x-slot name="header">
        <a href="{{ route('courses.show', $course) }}#activities" class="text-sm text-blue-600 hover:text-blue-800 hover:underline">
            &larr; {{ $course->code }} &middot; Activities
        </a>
    </x-slot>

    @if($manageable)
        <x-flow-stepper :steps="[
            ['key' => 'hub', 'icon' => '📋', 'label' => 'Assessments & Activities'],
            ['key' => 'create', 'icon' => '✏️', 'label' => 'Create'],
            ['key' => 'publish', 'icon' => '🚀', 'label' => 'Publish'],
            ['key' => 'monitor', 'icon' => '👀', 'label' => 'Monitor'],
            ['key' => 'grade', 'icon' => '✅', 'label' => 'Grade'],
            ['key' => 'analyze', 'icon' => '📊', 'label' => 'Analyze'],
        ]" :current="$flowCurrent" class="mb-6" />
    @else
        <x-flow-stepper :steps="[
            ['key' => 'hub', 'icon' => '📋', 'label' => 'My Activities'],
            ['key' => 'find', 'icon' => '🔍', 'label' => 'Find'],
            ['key' => 'submit', 'icon' => '📤', 'label' => 'Submit'],
            ['key' => 'track', 'icon' => '⏳', 'label' => 'Track'],
            ['key' => 'grade', 'icon' => '🏆', 'label' => 'Receive Grade'],
        ]" :current="$flowCurrent" class="mb-6" />
    @endif

    <div class="grid grid-cols-1 xl:grid-cols-[1fr_320px] gap-6 items-start" x-data="{ tab: 'discussion' }">

        <div class="space-y-6 min-w-0">

            @if(session('status'))
                <div class="p-3 bg-green-100 text-green-800 rounded-lg text-sm">{{ session('status') }}</div>
            @endif
            @if($errors->any())
                <div class="p-3 bg-red-100 text-red-800 rounded-lg text-sm">{{ $errors->first() }}</div>
            @endif

            <!-- HEADER -->
            <div class="bg-white rounded-xl shadow-lg p-6">
                <div class="flex items-start justify-between gap-4">
                    <div class="flex items-center gap-3">
                        <div class="w-11 h-11 rounded-full bg-purple-50 flex items-center justify-center text-xl shrink-0">💬</div>
                        <div>
                            <h3 class="text-xl font-bold text-gray-800">{{ $assignment->title }}</h3>
                            <p class="text-sm text-gray-500">
                                {{ $course->code }} &ndash; {{ $course->title }}
                                @if($assignment->creator) &middot; Started by {{ $assignment->creator->name }} @endif
                                &middot; {{ $assignment->created_at->format('M j, Y g:i A') }}
                            </p>
                        </div>
                    </div>
                    <span class="text-xs font-semibold px-3 py-1 rounded-full shrink-0 {{ $isOpen ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-500' }}">
                        {{ $isOpen ? 'Open' : 'Closed' }}
                    </span>
                </div>

                @if($assignment->description || $assignment->instructions)
                    <div class="bg-gray-50 border rounded-lg p-4 mt-4 text-sm text-gray-600 whitespace-pre-line">{{ $assignment->description ?: $assignment->instructions }}</div>
                @endif
            </div>

            <!-- TABS -->
            <div class="bg-white rounded-xl shadow-lg overflow-hidden">
                <div class="flex gap-1 border-b px-3 pt-2 overflow-x-auto">
                    <button @click="tab = 'discussion'" :class="tab === 'discussion' ? 'border-b-2 border-blue-500 text-blue-600 font-semibold' : 'text-gray-500 hover:text-gray-700'" class="px-3 py-2 text-sm whitespace-nowrap">💬 Discussion</button>
                    <button @click="tab = 'mine'" :class="tab === 'mine' ? 'border-b-2 border-blue-500 text-blue-600 font-semibold' : 'text-gray-500 hover:text-gray-700'" class="px-3 py-2 text-sm whitespace-nowrap">📝 My Posts</button>
                    <button @click="tab = 'all'" :class="tab === 'all' ? 'border-b-2 border-blue-500 text-blue-600 font-semibold' : 'text-gray-500 hover:text-gray-700'" class="px-3 py-2 text-sm whitespace-nowrap">📋 All Posts ({{ $allPostsFlat->count() }})</button>
                    <button @click="tab = 'files'" :class="tab === 'files' ? 'border-b-2 border-blue-500 text-blue-600 font-semibold' : 'text-gray-500 hover:text-gray-700'" class="px-3 py-2 text-sm whitespace-nowrap">📎 Files ({{ $files->count() }})</button>
                    <button @click="tab = 'grades'" :class="tab === 'grades' ? 'border-b-2 border-blue-500 text-blue-600 font-semibold' : 'text-gray-500 hover:text-gray-700'" class="px-3 py-2 text-sm whitespace-nowrap">✅ Grades &amp; Feedback</button>
                </div>

                <div class="p-5">

                    <!-- DISCUSSION TAB -->
                    <div :class="tab === 'discussion' ? '' : 'hidden'">

                        @if($isOpen || $manageable)
                            <form method="POST" action="{{ route('discussion.posts.store', [$course, $assignment]) }}" enctype="multipart/form-data" class="flex gap-3 mb-6">
                                @csrf
                                <span class="w-9 h-9 rounded-full bg-gray-200 text-gray-600 flex items-center justify-center text-xs font-bold shrink-0">{{ auth()->user()->initials }}</span>
                                <div class="flex-1 min-w-0">
                                    <textarea name="body" rows="2" maxlength="5000" placeholder="{{ $locked ? 'Post your initial response to unlock the rest of the discussion...' : 'Share your thoughts or respond to the discussion...' }}"
                                        class="border-gray-300 rounded-lg shadow-sm block w-full text-sm"></textarea>
                                    <div class="flex items-center justify-between mt-2">
                                        @if($assignment->allow_attachments)
                                            <input type="file" name="file" class="text-xs text-gray-500">
                                        @else
                                            <span></span>
                                        @endif
                                        <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-lg text-sm font-medium shrink-0">➤ Post Reply</button>
                                    </div>
                                </div>
                            </form>
                        @else
                            <p class="text-sm text-gray-500 mb-6">This discussion is closed — no new posts are accepted.</p>
                        @endif

                        @if($locked)
                            <div class="border border-blue-200 bg-blue-50 rounded-lg p-4 text-sm text-blue-800">
                                🔒 Post your initial response above to see what your classmates have shared.
                            </div>
                        @else
                            <div class="flex items-center justify-between mb-4">
                                <p class="text-xs text-gray-400">{{ $topLevelPosts->count() }} {{ Str::plural('post', $topLevelPosts->count()) }}</p>
                                <form method="GET">
                                    <select name="sort" onchange="this.form.submit()" class="text-sm border-gray-300 rounded-lg">
                                        <option value="oldest" {{ $sort === 'oldest' ? 'selected' : '' }}>Oldest First</option>
                                        <option value="newest" {{ $sort === 'newest' ? 'selected' : '' }}>Newest First</option>
                                    </select>
                                </form>
                            </div>

                            @if($topLevelPosts->isEmpty())
                                <p class="text-gray-500 text-sm">No posts yet — be the first to start the discussion.</p>
                            @else
                                <div class="space-y-4">
                                    @foreach($topLevelPosts as $post)
                                        @include('discussions.partials.post', ['post' => $post, 'course' => $course, 'assignment' => $assignment, 'manageable' => $manageable, 'depth' => 0])
                                    @endforeach
                                </div>
                            @endif
                        @endif
                    </div>

                    <!-- MY POSTS TAB -->
                    <div :class="tab === 'mine' ? '' : 'hidden'">
                        @php($mine = $allPostsFlat->where('user_id', auth()->id())->sortByDesc('created_at')->values())
                        @if($mine->isEmpty())
                            <p class="text-gray-500 text-sm">You haven't posted in this discussion yet.</p>
                        @else
                            <div class="space-y-4">
                                @foreach($mine as $post)
                                    @include('discussions.partials.post', ['post' => $post, 'course' => $course, 'assignment' => $assignment, 'manageable' => $manageable, 'depth' => 0, 'flat' => true])
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <!-- ALL POSTS TAB -->
                    <div :class="tab === 'all' ? '' : 'hidden'">
                        @if($locked)
                            <p class="text-sm text-blue-800">🔒 Post your initial response in the Discussion tab to unlock this.</p>
                        @elseif($allPostsFlat->isEmpty())
                            <p class="text-gray-500 text-sm">No posts yet.</p>
                        @else
                            <div class="space-y-4">
                                @foreach($allPostsFlat->sortByDesc('created_at')->values() as $post)
                                    @include('discussions.partials.post', ['post' => $post, 'course' => $course, 'assignment' => $assignment, 'manageable' => $manageable, 'depth' => 0, 'flat' => true])
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <!-- FILES TAB -->
                    <div :class="tab === 'files' ? '' : 'hidden'">
                        @if($locked)
                            <p class="text-sm text-blue-800">🔒 Post your initial response in the Discussion tab to unlock this.</p>
                        @elseif($files->isEmpty())
                            <p class="text-gray-500 text-sm">No files have been shared in this discussion yet.</p>
                        @else
                            <div class="space-y-2">
                                @foreach($files as $post)
                                    <div class="flex items-center justify-between border rounded-lg p-3">
                                        <div class="min-w-0">
                                            <p class="text-sm font-medium text-gray-800 truncate">📎 {{ basename($post->file_path) }}</p>
                                            <p class="text-xs text-gray-400">{{ $post->author->name }} &middot; {{ $post->created_at->format('M j, Y g:i A') }}</p>
                                        </div>
                                        <a href="{{ route('discussion.posts.download', [$course, $assignment, $post]) }}" class="text-blue-600 hover:underline text-sm shrink-0">Download</a>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <!-- GRADES & FEEDBACK TAB -->
                    <div :class="tab === 'grades' ? '' : 'hidden'">
                        @if($manageable)
                            @if($roster->isEmpty())
                                <p class="text-gray-500 text-sm">No students enrolled yet.</p>
                            @else
                                <div class="space-y-3">
                                    @foreach($roster as $entry)
                                        @php($submission = $entry->submission)
                                        <div class="border rounded-lg p-4 {{ $submission ? '' : 'bg-gray-50 border-dashed' }}" x-data="{ open: false }">
                                            <div class="flex justify-between items-start">
                                                <div>
                                                    <p class="font-medium text-gray-800">{{ $entry->student->name }}</p>
                                                    <p class="text-xs text-gray-400">{{ $submission ? 'Participated '.$submission->submitted_at?->diffForHumans() : 'Hasn\'t participated yet.' }}</p>
                                                </div>
                                                <div class="text-right shrink-0 ml-4">
                                                    @if(! $submission)
                                                        <span class="text-xs font-semibold px-2 py-0.5 rounded-full bg-gray-200 text-gray-500">Not Participated</span>
                                                    @elseif($submission->isGraded())
                                                        <p class="font-semibold text-green-700">{{ $submission->score }} / {{ $assignment->max_score }}</p>
                                                        <button @click="open = !open" type="button" class="text-blue-600 hover:underline text-xs">Edit Grade</button>
                                                    @else
                                                        <button @click="open = !open" type="button" class="bg-blue-600 text-white px-3 py-1 rounded text-sm">Grade</button>
                                                    @endif
                                                </div>
                                            </div>

                                            @if($submission)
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
                        @else
                            @if(! $mySubmission)
                                <p class="text-gray-500 text-sm">You haven't participated yet — post in the discussion to be graded.</p>
                            @elseif($mySubmission->isGraded())
                                <div class="border rounded-lg p-4 bg-green-50 border-green-200">
                                    <p class="font-semibold text-green-800 text-lg">Score: {{ $mySubmission->score }} / {{ $assignment->max_score }}</p>
                                    @if($mySubmission->feedback)
                                        <p class="text-sm text-gray-600 mt-2">Feedback: {{ $mySubmission->feedback }}</p>
                                    @endif
                                </div>
                            @else
                                <p class="text-gray-500 text-sm italic">Not graded yet.</p>
                            @endif
                        @endif
                    </div>

                </div>
            </div>
        </div>

        <!-- SIDEBAR -->
        <div class="space-y-6 xl:sticky xl:top-6">

            <div class="bg-white rounded-xl shadow-lg p-5">
                <h4 class="font-semibold text-gray-800 mb-3">Discussion Details</h4>
                <div class="space-y-2.5 text-sm">
                    <div class="flex justify-between gap-3"><span class="text-gray-500">Type</span><span class="font-medium text-gray-800">Discussion</span></div>
                    <div class="flex justify-between gap-3"><span class="text-gray-500">Module</span><span class="font-medium text-gray-800 text-right">{{ $assignment->module?->title ?? 'No module' }}</span></div>
                    <div class="flex justify-between gap-3"><span class="text-gray-500">Due Date</span><span class="font-medium text-gray-800 text-right">{{ $assignment->due_at->format('M j, Y g:i A') }}</span></div>
                    <div class="flex justify-between gap-3"><span class="text-gray-500">Total Points</span><span class="font-medium text-gray-800">{{ rtrim(rtrim(number_format((float) $assignment->max_score, 2), '0'), '.') }} points</span></div>
                    <div class="flex justify-between gap-3"><span class="text-gray-500">Grade Release</span><span class="font-medium text-gray-800">{{ $assignment->typeMeta()['grading'] }}</span></div>
                    <div class="flex justify-between gap-3"><span class="text-gray-500">Late Submission</span><span class="font-medium text-gray-800">{{ $assignment->allow_late ? 'Allowed' : 'Not allowed' }}</span></div>
                    @if($assignment->min_replies > 0)
                        <div class="flex justify-between gap-3"><span class="text-gray-500">Replies Required</span><span class="font-medium text-gray-800">{{ $assignment->min_replies }}</span></div>
                    @endif
                    @if($assignment->require_initial_post)
                        <div class="flex justify-between gap-3"><span class="text-gray-500">Post to Unlock</span><span class="font-medium text-gray-800">Required</span></div>
                    @endif
                    <div class="flex justify-between gap-3"><span class="text-gray-500">Posts</span><span class="font-medium text-gray-800">{{ $allPostsFlat->count() }}</span></div>
                    <div class="flex justify-between gap-3"><span class="text-gray-500">Files</span><span class="font-medium text-gray-800">{{ $files->count() }}</span></div>
                </div>
            </div>

            @if($manageable)
                <div class="bg-white rounded-xl shadow-lg p-5">
                    <h4 class="font-semibold text-gray-800 mb-3">Class Participation</h4>
                    <p class="text-sm text-gray-700">{{ $participants }} / {{ $course->students->count() }} students posted</p>
                    <p class="text-xs text-gray-400 mt-1">{{ $submissions->whereNotNull('score')->count() }} of {{ $submissions->count() }} graded</p>
                </div>
            @else
                <div class="bg-blue-50 border border-blue-200 rounded-xl p-5">
                    <h4 class="font-semibold text-blue-900 mb-3">Your Progress</h4>
                    @if($mySubmission && $mySubmission->isGraded())
                        @php($pct = $assignment->max_score > 0 ? min(100, round(($mySubmission->score / $assignment->max_score) * 100)) : 0)
                        <p class="text-3xl font-bold text-blue-800">{{ $pct }}%</p>
                        <p class="text-sm text-blue-800 mt-1">You've earned <strong>{{ rtrim(rtrim(number_format((float) $mySubmission->score, 2), '0'), '.') }} / {{ rtrim(rtrim(number_format((float) $assignment->max_score, 2), '0'), '.') }}</strong> points</p>
                    @else
                        <p class="text-sm text-blue-800">{{ $mySubmission ? 'Waiting to be graded.' : 'Post in the discussion to participate.' }}</p>
                    @endif

                    @if($assignment->min_replies > 0)
                        <p class="text-xs text-blue-700 mt-2 pt-2 border-t border-blue-200">
                            You've replied to {{ $myReplyCount }} of {{ $assignment->min_replies }} classmates required.
                        </p>
                    @endif
                </div>
            @endif

            <div class="bg-green-50 border border-green-200 rounded-xl p-5">
                <h4 class="font-semibold text-green-900 mb-3">💡 Tips for Discussions</h4>
                <ul class="space-y-1.5 text-xs text-green-800">
                    <li>✔️ Read the prompt carefully.</li>
                    <li>✔️ Share meaningful and respectful responses.</li>
                    <li>✔️ Support your ideas with examples or experiences.</li>
                    <li>✔️ Reply to at least one classmate.</li>
                </ul>
            </div>

            @if(! $manageable && $course->faculty)
                <div class="bg-purple-50 border border-purple-200 rounded-xl p-5">
                    <h4 class="font-semibold text-purple-900 mb-1">💬 Need Assistance?</h4>
                    <p class="text-xs text-purple-800 mb-3">If you have questions about this discussion, message your instructor.</p>
                    <a href="{{ route('messages.create', ['course_id' => $course->id, 'recipient_id' => $course->faculty->id]) }}"
                        class="block text-center bg-white border border-purple-200 text-purple-700 text-sm font-medium py-2 rounded-lg hover:bg-purple-100 transition">
                        ✉️ Send Message
                    </a>
                </div>
            @endif

        </div>

    </div>
</x-app-layout>

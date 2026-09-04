@php
    $flat = $flat ?? false;
    $isMine = $post->user_id === auth()->id();
    $avatarClasses = $isMine ? 'bg-blue-200 text-blue-700' : 'bg-gray-200 text-gray-700';
@endphp

<div class="{{ $depth > 0 ? 'ml-10' : '' }}" x-data="{ replying: false, editing: false }">
    <div class="border rounded-lg p-4 {{ $post->is_pinned ? 'bg-yellow-50 border-yellow-200' : '' }}">
        <div class="flex items-start justify-between gap-3">
            <div class="flex items-start gap-3 min-w-0">
                <span class="w-9 h-9 rounded-full {{ $avatarClasses }} flex items-center justify-center text-xs font-bold shrink-0">{{ $post->author->initials }}</span>
                <div class="min-w-0">
                    <p class="font-semibold text-gray-800 text-sm">
                        {{ $post->author->name }}
                        @if($isMine) <span class="text-gray-400 font-normal">(You)</span> @endif
                    </p>
                    <p class="text-xs text-gray-400">{{ $post->created_at->format('M j, Y g:i A') }}</p>
                </div>
            </div>

            <div class="flex items-center gap-2 shrink-0" x-data="{ menuOpen: false }" @click.outside="menuOpen = false">
                @if($post->is_pinned)
                    <span class="text-xs font-semibold px-2 py-0.5 rounded-full bg-green-100 text-green-700">Instructor Pinned</span>
                @endif

                @if($isMine || $manageable)
                    <div class="relative">
                        <button @click="menuOpen = !menuOpen" type="button" class="text-gray-400 hover:text-gray-600 px-1">⋯</button>
                        <div :class="menuOpen ? '' : 'hidden'" class="absolute right-0 mt-1 w-36 bg-white border rounded-lg shadow-lg z-10 text-sm overflow-hidden">
                            @if($isMine)
                                <button @click="editing = true; menuOpen = false" type="button" class="block w-full text-left px-3 py-2 hover:bg-gray-50 text-blue-600">✏️ Edit</button>
                            @endif
                            @if($manageable)
                                <form method="POST" action="{{ route('discussion.posts.pin', [$course, $assignment, $post]) }}">
                                    @csrf
                                    <button type="submit" class="block w-full text-left px-3 py-2 hover:bg-gray-50 text-gray-700">📌 {{ $post->is_pinned ? 'Unpin' : 'Pin' }}</button>
                                </form>
                            @endif
                            @if($isMine || $manageable)
                                <form method="POST" action="{{ route('discussion.posts.destroy', [$course, $assignment, $post]) }}"
                                    onsubmit="return lmsConfirm(event, 'Delete this post?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="block w-full text-left px-3 py-2 hover:bg-gray-50 text-red-600">🗑 Delete</button>
                                </form>
                            @endif
                        </div>
                    </div>
                @endif
            </div>
        </div>

        <div class="mt-2 pl-12">
            <p :class="editing ? 'hidden' : ''" class="text-sm text-gray-700 whitespace-pre-line">{{ $post->body }}</p>

            @if($isMine)
                <form :class="editing ? '' : 'hidden'" method="POST" action="{{ route('discussion.posts.update', [$course, $assignment, $post]) }}" class="space-y-2">
                    @csrf
                    @method('PUT')
                    <textarea name="body" rows="2" maxlength="5000" class="border-gray-300 rounded-lg shadow-sm block w-full text-sm">{{ $post->body }}</textarea>
                    <div class="flex gap-2">
                        <button type="submit" class="bg-blue-600 text-white px-3 py-1.5 rounded-lg text-xs">Save</button>
                        <button type="button" @click="editing = false" class="border px-3 py-1.5 rounded-lg text-xs text-gray-600">Cancel</button>
                    </div>
                </form>
            @endif

            @if($post->file_path)
                <a href="{{ route('discussion.posts.download', [$course, $assignment, $post]) }}" class="text-blue-600 hover:underline text-sm block mt-2">📎 {{ basename($post->file_path) }}</a>
            @endif

            <div class="flex items-center gap-4 mt-2 text-xs">
                <form method="POST" action="{{ route('discussion.posts.like', [$course, $assignment, $post]) }}">
                    @csrf
                    <button type="submit" class="{{ $post->isLikedBy(auth()->user()) ? 'text-blue-600 font-medium' : 'text-gray-500' }} hover:text-blue-600">
                        👍 Like ({{ $post->likedBy->count() }})
                    </button>
                </form>

                @if(! $flat && $depth === 0)
                    <button @click="replying = !replying" type="button" class="text-gray-500 hover:text-blue-600">💬 Reply</button>
                @endif
            </div>

            @if(! $flat && $depth === 0)
                <form :class="replying ? '' : 'hidden'" method="POST" action="{{ route('discussion.posts.store', [$course, $assignment]) }}" enctype="multipart/form-data" class="mt-3 flex gap-2">
                    @csrf
                    <input type="hidden" name="parent_id" value="{{ $post->id }}">
                    <textarea name="body" rows="1" maxlength="5000" placeholder="Write a reply..." class="border-gray-300 rounded-lg shadow-sm block w-full text-sm"></textarea>
                    <button type="submit" class="bg-blue-600 text-white px-3 py-1.5 rounded-lg text-xs shrink-0 self-end">Reply</button>
                </form>
            @endif
        </div>
    </div>

    @if(! $flat && $post->replies->isNotEmpty())
        <div class="mt-2 space-y-2">
            @foreach($post->replies as $reply)
                @include('discussions.partials.post', ['post' => $reply, 'course' => $course, 'assignment' => $assignment, 'manageable' => $manageable, 'depth' => $depth + 1])
            @endforeach
        </div>
    @endif
</div>

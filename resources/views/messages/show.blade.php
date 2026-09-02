<x-app-layout>

    <div class="bg-white rounded-xl shadow-lg p-6 lg:p-8 max-w-3xl mx-auto">

        <div class="flex items-start justify-between gap-4 mb-6 pb-4 border-b">
            <div class="min-w-0">
                <a href="{{ route('messages.index') }}" class="text-xs text-blue-600 hover:text-blue-800 hover:underline">← Back to Messages</a>
                <h3 class="text-lg font-bold text-gray-800 mt-1 truncate">{{ $conversation->subject }}</h3>
                <p class="text-sm text-gray-500 mt-1">
                    With <span class="font-medium text-gray-700">{{ $other?->name ?? 'Unknown' }}</span>
                    @if($conversation->course)
                        &middot; <span class="text-xs font-normal text-blue-700 bg-blue-50 px-1.5 py-0.5 rounded">{{ $conversation->course->code }}</span>
                    @endif
                </p>
            </div>

            <div class="flex gap-2 shrink-0">
                <form method="POST" action="{{ route('messages.star', $conversation) }}">
                    @csrf
                    @php($isStarred = $conversation->participants->firstWhere('id', auth()->id())?->pivot->is_starred)
                    <button type="submit" title="{{ $isStarred ? 'Unstar' : 'Star' }}"
                        class="border rounded-lg px-3 py-1.5 text-sm hover:bg-gray-50">
                        {{ $isStarred ? '⭐' : '☆' }}
                    </button>
                </form>
                <form method="POST" action="{{ route('messages.archive', $conversation) }}">
                    @csrf
                    @php($isArchived = $conversation->participants->firstWhere('id', auth()->id())?->pivot->is_archived)
                    <button type="submit" title="{{ $isArchived ? 'Unarchive' : 'Archive' }}"
                        class="border rounded-lg px-3 py-1.5 text-sm hover:bg-gray-50">
                        {{ $isArchived ? '📤 Unarchive' : '🗄️ Archive' }}
                    </button>
                </form>
            </div>
        </div>

        @if(session('status'))
            <div class="mb-4 text-sm text-green-700 bg-green-50 border border-green-200 rounded-lg px-4 py-2">
                {{ session('status') }}
            </div>
        @endif

        <div class="space-y-4 mb-6">
            @foreach($conversation->messages as $message)
                @php($isMine = $message->sender_id === auth()->id())
                <div class="flex {{ $isMine ? 'justify-end' : 'justify-start' }}">
                    <div class="max-w-md {{ $isMine ? 'bg-gradient-to-r from-green-500 to-blue-500 text-white' : 'bg-gray-100 text-gray-800' }} rounded-lg px-4 py-2.5">
                        @unless($isMine)
                            <p class="text-xs font-semibold {{ $isMine ? 'text-white/80' : 'text-gray-500' }} mb-1">{{ $message->sender->name }}</p>
                        @endunless
                        <p class="text-sm whitespace-pre-line">{{ $message->body }}</p>
                        <p class="text-[11px] {{ $isMine ? 'text-white/70' : 'text-gray-400' }} mt-1 text-right">{{ $message->created_at->diffForHumans() }}</p>
                    </div>
                </div>
            @endforeach
        </div>

        <form method="POST" action="{{ route('messages.reply', $conversation) }}" class="border-t pt-4 space-y-3"
            x-data="{ submitting: false }"
            @submit="if (submitting) { $event.preventDefault(); return; } submitting = true">
            @csrf
            <textarea name="body" rows="3" required placeholder="Write a reply..."
                class="border-gray-300 rounded-md shadow-sm block w-full text-sm"></textarea>
            <button type="submit" :disabled="submitting"
                class="bg-gradient-to-r from-green-500 to-blue-500 text-white px-5 py-2 rounded-lg shadow hover:opacity-90 text-sm font-medium disabled:opacity-60 disabled:cursor-not-allowed">
                <span x-text="submitting ? 'Sending…' : 'Send Reply'"></span>
            </button>
        </form>

    </div>
</x-app-layout>

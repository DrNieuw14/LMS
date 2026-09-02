<x-app-layout>

    <div class="bg-white rounded-xl shadow-lg p-6 lg:p-8">

        <div class="flex flex-col md:flex-row md:items-start md:justify-between gap-4 mb-6">
            <div>
                <h3 class="text-xl font-bold text-gray-800">Messages</h3>
                <p class="text-sm text-gray-500 mt-1">Communicate with {{ auth()->user()->isFaculty() ? 'faculty and students' : 'your instructors' }}.</p>
            </div>

            @if($courses->isNotEmpty())
                <a href="{{ route('messages.create') }}"
                    class="shrink-0 bg-gradient-to-r from-green-500 to-blue-500 text-white px-4 py-2 rounded-lg shadow hover:opacity-90 text-sm font-medium">
                    + New Message
                </a>
            @endif
        </div>

        <form method="GET" action="{{ route('messages.index') }}" class="flex flex-col sm:flex-row gap-3 mb-6">
            <input type="hidden" name="folder" value="{{ $folder }}">
            <input type="text" name="search" value="{{ $search }}" placeholder="Search subject or message..."
                class="flex-1 rounded-lg border-gray-300 text-sm focus:ring-green-500 focus:border-green-500">

            <select name="course_id" onchange="this.form.submit()"
                class="rounded-lg border-gray-300 text-sm focus:ring-green-500 focus:border-green-500">
                <option value="">All Courses</option>
                @foreach($courses as $course)
                    <option value="{{ $course->id }}" {{ (string) $courseId === (string) $course->id ? 'selected' : '' }}>{{ $course->code }}</option>
                @endforeach
            </select>

            <button type="submit" class="text-sm font-medium text-gray-700 border rounded-lg px-4 py-2 hover:bg-gray-50 transition">
                Search
            </button>

            @if($search || $courseId)
                <a href="{{ route('messages.index', ['folder' => $folder]) }}" class="text-sm font-medium text-blue-600 hover:text-blue-800 hover:underline px-2 py-2">
                    Clear
                </a>
            @endif
        </form>

        <div class="flex flex-col md:flex-row gap-6">

            <!-- Mini sidebar: folders + courses -->
            <div class="md:w-48 shrink-0 space-y-6">
                <div class="space-y-1">
                    @foreach(['inbox' => ['📥', 'Inbox'], 'starred' => ['⭐', 'Important'], 'sent' => ['📤', 'Sent'], 'archived' => ['🗄️', 'Archived']] as $key => $label)
                        <a href="{{ route('messages.index', array_filter(['folder' => $key, 'course_id' => $courseId, 'search' => $search])) }}"
                            class="flex items-center justify-between px-3 py-2 rounded text-sm
                            {{ $folder === $key ? 'bg-gradient-to-r from-green-500 to-blue-500 text-white shadow' : 'hover:bg-gray-100 text-gray-700' }}">
                            <span>{{ $label[0] }} {{ $label[1] }}</span>
                            @if($key === 'inbox' && $unreadCount > 0)
                                <span class="text-xs font-semibold {{ $folder === $key ? 'bg-white/20' : 'bg-red-500 text-white' }} rounded-full px-2 py-0.5">{{ $unreadCount }}</span>
                            @elseif(($counts[$key] ?? 0) > 0)
                                <span class="text-xs {{ $folder === $key ? 'text-white/80' : 'text-gray-400' }}">{{ $counts[$key] }}</span>
                            @endif
                        </a>
                    @endforeach
                </div>

                @if($courses->isNotEmpty())
                    <div>
                        <div class="text-xs font-bold text-gray-400 uppercase px-3 mb-2">Courses</div>
                        <div class="space-y-1">
                            @foreach($courses as $course)
                                <a href="{{ route('messages.index', array_filter(['folder' => $folder, 'course_id' => $course->id, 'search' => $search])) }}"
                                    class="block px-3 py-2 rounded text-sm truncate
                                    {{ (string) $courseId === (string) $course->id ? 'bg-green-100 text-green-800 font-medium' : 'hover:bg-gray-100 text-gray-700' }}">
                                    {{ $course->code }}
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            <!-- Thread list -->
            <div class="flex-1 border-t md:border-t-0 md:border-l md:pl-6 pt-4 md:pt-0">
                @if($conversations->isEmpty())
                    <p class="text-gray-500 text-sm py-8 text-center">No messages here.</p>
                @else
                    <div class="divide-y">
                        @foreach($conversations as $conversation)
                            @php
                                $other = $conversation->otherParticipant(auth()->user());
                                $lastMessage = $conversation->messages->last();
                                $unread = $conversation->isUnreadFor(auth()->user());
                                $pivot = $conversation->participants->firstWhere('id', auth()->id())?->pivot;
                            @endphp
                            <a href="{{ route('messages.show', $conversation) }}"
                                class="flex items-start gap-3 py-4 px-2 -mx-2 rounded-lg hover:bg-gray-50 transition {{ $unread ? 'bg-blue-50/50' : '' }}">
                                <div class="h-10 w-10 rounded-full bg-gradient-to-br from-green-400 to-blue-500 text-white flex items-center justify-center font-semibold shrink-0">
                                    {{ $other ? strtoupper(substr($other->name, 0, 1)) : '?' }}
                                </div>

                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center justify-between gap-2">
                                        <p class="text-sm {{ $unread ? 'font-bold text-gray-900' : 'font-medium text-gray-700' }} truncate">
                                            {{ $other?->name ?? 'Unknown' }}
                                            @if($pivot?->is_starred)
                                                <span class="text-yellow-500">⭐</span>
                                            @endif
                                        </p>
                                        <span class="text-xs text-gray-400 shrink-0">{{ $lastMessage?->created_at->diffForHumans() }}</span>
                                    </div>
                                    <p class="text-sm {{ $unread ? 'font-semibold text-gray-800' : 'text-gray-600' }} truncate">
                                        {{ $conversation->subject }}
                                        @if($conversation->course)
                                            <span class="text-xs font-normal text-blue-700 bg-blue-50 px-1.5 py-0.5 rounded ml-1">{{ $conversation->course->code }}</span>
                                        @endif
                                    </p>
                                    <p class="text-xs text-gray-400 truncate mt-0.5">
                                        {{ $lastMessage && $lastMessage->sender_id === auth()->id() ? 'You: ' : '' }}{{ $lastMessage?->body }}
                                    </p>
                                </div>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>

        </div>

    </div>
</x-app-layout>

@php
    $isMaterial = $item instanceof \App\Models\CourseMaterial;
    $isAssignment = $item instanceof \App\Models\Assignment;
    $isQuiz = $item instanceof \App\Models\Quiz;

    $styles = [
        'lesson' => ['icon' => '📄', 'box' => 'bg-blue-100 text-blue-600', 'label' => 'Lesson'],
        'file' => ['icon' => '📗', 'box' => 'bg-green-100 text-green-600', 'label' => 'File'],
        'video' => ['icon' => '▶️', 'box' => 'bg-purple-100 text-purple-600', 'label' => 'Video'],
        'presentation' => ['icon' => '📊', 'box' => 'bg-amber-100 text-amber-600', 'label' => 'Presentation'],
        'assignment' => ['icon' => '📋', 'box' => 'bg-pink-100 text-pink-600', 'label' => 'Assignment'],
        'quiz' => ['icon' => '❓', 'box' => 'bg-teal-100 text-teal-600', 'label' => 'Quiz'],
    ];

    if ($isMaterial) {
        $style = $styles[$item->type] ?? $styles['file'];
        $url = $item->file_path ? route('materials.download', [$course, $item]) : $item->external_url;
        $dateLabel = $item->created_at->format('M d, Y');
        $due = null;
    } elseif ($isAssignment) {
        $style = $styles['assignment'];
        $url = route('assignments.show', [$course, $item]);
        $dateLabel = $item->created_at->format('M d, Y');
        $due = $item->due_at->format('M d, Y');
    } elseif ($isQuiz) {
        $style = $styles['quiz'];
        $url = auth()->user()->isStudent() ? route('quiz-attempts.take', [$course, $item]) : route('quizzes.show', [$course, $item]);
        $dateLabel = $item->created_at->format('M d, Y');
        $due = $item->available_until?->format('M d, Y');
    }

    $isPublished = $isAssignment ? $item->isPosted() : true;
@endphp

<div x-data="{ editing: false }">
<div class="flex items-center gap-3 border rounded-lg p-3 hover:bg-gray-50">
    <span class="w-9 h-9 rounded-lg flex items-center justify-center text-base shrink-0 {{ $style['box'] }}">{{ $style['icon'] }}</span>

    <a href="{{ $url }}" @if($isMaterial && $item->external_url) target="_blank" @endif class="min-w-0 flex-1">
        <p class="text-sm font-medium text-gray-800 truncate">{{ $item->title }}</p>
        <p class="text-xs text-gray-400">{{ $style['label'] }}</p>
    </a>

    @if($due)
        <span class="text-xs font-medium text-amber-600 shrink-0 whitespace-nowrap">Due: {{ $due }}</span>
    @endif

    <span class="text-xs font-semibold px-2 py-0.5 rounded-full shrink-0 {{ $isPublished ? 'bg-green-100 text-green-700' : 'bg-amber-100 text-amber-700' }}">
        {{ $isPublished ? 'Published' : 'Scheduled' }}
    </span>

    <span class="text-xs text-gray-400 shrink-0 whitespace-nowrap hidden sm:inline">{{ $dateLabel }}</span>

    @if($manageable)
        <div class="relative shrink-0" x-data="{ open: false }">
            <button @click="open = !open" @click.outside="open = false" type="button" class="text-gray-400 hover:text-gray-700 px-1 text-lg leading-none">
                &#8942;
            </button>

            <div :class="open ? '' : 'hidden'" class="absolute right-0 mt-1 w-32 bg-white rounded-lg shadow-lg border text-sm z-10 overflow-hidden">
                @if($isMaterial)
                    <button type="button" @click="editing = true; open = false" class="block w-full text-left px-3 py-2 hover:bg-gray-50 text-blue-600">Edit</button>
                    <form method="POST" action="{{ route('materials.destroy', [$course, $item]) }}"
                        onsubmit="return lmsConfirm(event, 'Remove this material?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="w-full text-left px-3 py-2 hover:bg-gray-50 text-red-600">Remove</button>
                    </form>
                @elseif($isAssignment)
                    <form method="POST" action="{{ route('assignments.destroy', [$course, $item]) }}"
                        onsubmit="return lmsConfirm(event, 'Delete this assignment?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="w-full text-left px-3 py-2 hover:bg-gray-50 text-red-600">Remove</button>
                    </form>
                @elseif($isQuiz)
                    <form method="POST" action="{{ route('quizzes.destroy', [$course, $item]) }}"
                        onsubmit="return lmsConfirm(event, 'Delete this quiz?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="w-full text-left px-3 py-2 hover:bg-gray-50 text-red-600">Remove</button>
                    </form>
                @endif
            </div>
        </div>
    @endif
</div>

@if($isMaterial && $manageable)
    <div :class="editing ? '' : 'hidden'" class="border-x border-b rounded-b-lg p-4 -mt-2 mb-2 bg-gray-50 space-y-3">
        <form method="POST" action="{{ route('materials.update', [$course, $item]) }}" class="space-y-3">
            @csrf
            @method('PUT')

            <div>
                <label class="block text-xs font-medium text-gray-700 mb-1">Title</label>
                <input type="text" name="title" value="{{ $item->title }}" required class="border-gray-300 rounded-md shadow-sm block w-full text-sm">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">Type</label>
                    <select name="type" class="border-gray-300 rounded-md shadow-sm block w-full text-sm">
                        @foreach(\App\Models\CourseMaterial::TYPES as $t)
                            <option value="{{ $t }}" {{ $item->type === $t ? 'selected' : '' }}>{{ ucfirst($t) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">Module</label>
                    <select name="course_module_id" class="border-gray-300 rounded-md shadow-sm block w-full text-sm">
                        <option value="">No module</option>
                        @foreach($course->modules as $mod)
                            <option value="{{ $mod->id }}" {{ (int) $item->course_module_id === $mod->id ? 'selected' : '' }}>{{ $mod->title }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-xs font-medium text-gray-700 mb-1">Description</label>
                <textarea name="description" rows="2" class="border-gray-300 rounded-md shadow-sm block w-full text-sm">{{ $item->description }}</textarea>
            </div>

            <div class="flex gap-2">
                <button type="submit" class="bg-blue-600 text-white px-3 py-1.5 rounded-lg text-xs">Save</button>
                <button type="button" @click="editing = false" class="border px-3 py-1.5 rounded-lg text-xs text-gray-600">Cancel</button>
            </div>
        </form>
    </div>
@endif
</div>

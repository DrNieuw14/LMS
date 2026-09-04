@props(['steps', 'current'])

@php
    $currentIndex = collect($steps)->search(fn ($s) => $s['key'] === $current);
    $currentIndex = $currentIndex === false ? 0 : $currentIndex;
@endphp

<div {{ $attributes->class(['bg-white rounded-xl shadow-lg p-4 lg:p-5 overflow-x-auto']) }}>
    <div class="flex items-center min-w-max">
        @foreach($steps as $i => $step)
            @php
                $state = $i < $currentIndex ? 'done' : ($i === $currentIndex ? 'current' : 'upcoming');
            @endphp

            <div class="flex items-center gap-2 shrink-0">
                <span @class([
                    'w-8 h-8 rounded-full flex items-center justify-center text-sm font-bold shrink-0 border-2',
                    'bg-green-500 border-green-500 text-white' => $state === 'done',
                    'bg-gradient-to-r from-green-500 to-blue-500 border-transparent text-white shadow ring-4 ring-green-100' => $state === 'current',
                    'bg-gray-50 border-gray-300 text-gray-400' => $state === 'upcoming',
                ])>
                    {{ $state === 'done' ? '✓' : $step['icon'] }}
                </span>
                <span @class([
                    'text-sm whitespace-nowrap',
                    'font-semibold text-gray-800' => $state === 'current',
                    'font-medium text-gray-500' => $state === 'done',
                    'text-gray-400' => $state === 'upcoming',
                ])>
                    {{ $step['label'] }}
                </span>
            </div>

            @if(! $loop->last)
                <div @class([
                    'h-0.5 w-8 md:w-12 mx-2 shrink-0',
                    'bg-green-400' => $i < $currentIndex,
                    'bg-gray-200' => $i >= $currentIndex,
                ])></div>
            @endif
        @endforeach
    </div>
</div>

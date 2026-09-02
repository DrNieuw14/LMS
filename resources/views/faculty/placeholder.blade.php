<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ $title }}
        </h2>
    </x-slot>

    <div class="bg-white rounded-xl shadow-lg p-6 lg:p-8 text-center py-16">
        <p class="text-gray-500 text-sm">{{ $title }} is coming soon.</p>
    </div>
</x-app-layout>

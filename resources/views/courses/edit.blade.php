<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Edit Course: {{ $course->code }}
        </h2>
    </x-slot>

    <div class="bg-white rounded-xl shadow-lg p-6 lg:p-8 max-w-2xl">

        <form method="POST" action="{{ route('courses.update', $course) }}" class="space-y-4">
            @csrf
            @method('PUT')

            @include('courses._form')

            <div class="flex justify-end gap-3 pt-2">
                <a href="{{ route('courses.show', $course) }}" class="px-4 py-2 rounded-lg border text-gray-600 hover:bg-gray-50">Cancel</a>
                <button type="submit" class="bg-gradient-to-r from-green-500 to-blue-500 text-white px-4 py-2 rounded-lg shadow hover:opacity-90">
                    Save Changes
                </button>
            </div>
        </form>

    </div>
</x-app-layout>

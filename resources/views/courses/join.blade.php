<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Join a Course
        </h2>
    </x-slot>

    <div class="bg-white rounded-xl shadow-lg p-6 lg:p-8 max-w-md">

        <p class="text-gray-500 text-sm mb-6">
            Enter the class code your instructor shared with you.
        </p>

        @if($errors->any())
            <div class="mb-4 p-3 bg-red-100 text-red-800 rounded-lg text-sm">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('courses.join.store') }}" class="space-y-4">
            @csrf

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Class Code</label>
                <input type="text" name="join_code" value="{{ old('join_code') }}" required autofocus
                    maxlength="6" placeholder="e.g. KAS3P9"
                    class="border-gray-300 rounded-md shadow-sm block w-full text-2xl font-mono tracking-widest text-center uppercase">
            </div>

            <button type="submit" class="w-full bg-gradient-to-r from-green-500 to-blue-500 text-white px-4 py-3 rounded-lg shadow hover:opacity-90 font-semibold">
                Join Course
            </button>
        </form>

    </div>
</x-app-layout>

<x-app-layout>

    <div class="bg-white rounded-xl shadow-lg p-6 lg:p-8">
        <div class="flex flex-col md:flex-row md:items-start md:justify-between gap-4">
            <div class="flex items-start gap-4">
                <span class="w-14 h-14 rounded-xl bg-green-100 flex items-center justify-center text-2xl shrink-0">🤝</span>
                <div>
                    <h3 class="text-xl font-bold text-gray-800">Join a Course</h3>
                    <p class="text-sm text-gray-500 mt-1">Enter the class code provided by your instructor to join the course.</p>
                </div>
            </div>
            <a href="#how-it-works" class="text-sm font-medium text-blue-600 hover:text-blue-800 hover:underline shrink-0">
                ❓ How it works?
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mt-6">

        <div class="bg-white rounded-xl shadow-lg p-6 lg:p-8">
            <h4 class="font-semibold text-gray-800">Enter Class Code</h4>
            <p class="text-sm text-gray-500 mt-1 mb-6">Ask your instructor for the class code, then enter it below.</p>

            @if($errors->any())
                <div class="mb-4 p-3 bg-red-100 text-red-800 rounded-lg text-sm">
                    {{ $errors->first() }}
                </div>
            @endif

            @if(session('status'))
                <div class="mb-4 p-3 bg-green-100 text-green-800 rounded-lg text-sm">
                    {{ session('status') }}
                </div>
            @endif

            <form method="POST" action="{{ route('courses.join.store') }}" class="space-y-4">
                @csrf

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Class Code</label>
                    <input type="text" name="join_code" value="{{ old('join_code') }}" required autofocus
                        maxlength="6" placeholder="e.g., KAS3P9"
                        class="border-gray-300 rounded-lg shadow-sm block w-full text-lg font-mono tracking-widest uppercase focus:ring-green-500 focus:border-green-500">
                    <p class="text-xs text-gray-400 mt-2">The class code is case-insensitive. Make sure to enter it exactly as provided, including any numbers.</p>
                </div>

                <button type="submit" class="w-full bg-gradient-to-r from-green-500 to-blue-500 text-white px-4 py-2.5 rounded-lg shadow hover:opacity-90 font-semibold inline-flex items-center justify-center gap-2">
                    Join Course →
                </button>
            </form>
        </div>

        <div id="how-it-works" class="bg-white rounded-xl shadow-lg p-6 lg:p-8">
            <h4 class="font-semibold text-gray-800 mb-6">How to Join a Course</h4>

            <div class="space-y-6">
                <div class="flex gap-4">
                    <span class="w-8 h-8 rounded-full bg-green-500 text-white flex items-center justify-center text-sm font-bold shrink-0">1</span>
                    <div>
                        <p class="font-medium text-gray-800">Get the Class Code</p>
                        <p class="text-sm text-gray-500 mt-0.5">Ask your instructor for the class code of the course you want to join.</p>
                    </div>
                </div>
                <div class="flex gap-4">
                    <span class="w-8 h-8 rounded-full bg-blue-500 text-white flex items-center justify-center text-sm font-bold shrink-0">2</span>
                    <div>
                        <p class="font-medium text-gray-800">Enter the Code</p>
                        <p class="text-sm text-gray-500 mt-0.5">Type the class code in the field on the left.</p>
                    </div>
                </div>
                <div class="flex gap-4">
                    <span class="w-8 h-8 rounded-full bg-purple-500 text-white flex items-center justify-center text-sm font-bold shrink-0">3</span>
                    <div>
                        <p class="font-medium text-gray-800">Join the Course</p>
                        <p class="text-sm text-gray-500 mt-0.5">Click the Join Course button to enroll in the class.</p>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <div class="bg-white rounded-xl shadow-lg p-6 lg:p-8 mt-6">
        <h4 class="font-semibold text-gray-800">Recently Joined Courses</h4>
        <p class="text-sm text-gray-500 mt-1 mb-4">Courses you have successfully joined.</p>

        @if($recentlyJoined->isEmpty())
            <p class="text-sm text-gray-500">You haven't joined any courses yet. Enter a class code above to get started.</p>
        @else
            <div class="space-y-3">
                @foreach($recentlyJoined as $enrollment)
                    <div class="flex flex-col sm:flex-row sm:items-center gap-4 border rounded-lg p-4">
                        <span class="w-10 h-10 rounded-lg bg-blue-100 text-blue-700 flex items-center justify-center text-lg shrink-0">📖</span>

                        <div class="min-w-0 flex-1">
                            <p class="font-semibold text-gray-800 truncate">{{ $enrollment->course->code }} – {{ $enrollment->course->title }}</p>
                            <p class="text-sm text-gray-500">{{ $enrollment->course->faculty->name }}</p>
                            <p class="text-xs text-gray-400">{{ $enrollment->course->term }} {{ $enrollment->course->school_year }}</p>
                        </div>

                        <div class="text-sm text-gray-500 sm:text-right shrink-0">
                            <p class="text-xs text-gray-400">Joined on</p>
                            <p>{{ $enrollment->enrolled_at?->format('M d, Y') }}</p>
                        </div>

                        <a href="{{ route('courses.show', $enrollment->course) }}"
                            class="text-sm font-medium text-blue-600 border border-blue-200 rounded-lg px-4 py-2 hover:bg-blue-50 transition shrink-0 inline-flex items-center gap-1">
                            Go to Course →
                        </a>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

</x-app-layout>

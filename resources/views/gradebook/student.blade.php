<x-app-layout>

    <div class="bg-white rounded-xl shadow-lg p-6 lg:p-8">

        <div class="flex flex-col md:flex-row md:items-start md:justify-between gap-4 mb-6">
            <div>
                <h3 class="text-xl font-bold text-gray-800">My Grades</h3>
                <p class="text-sm text-gray-500 mt-1">Every graded assignment and quiz across your courses.</p>
            </div>

            @if($average !== null)
                <div class="border rounded-xl p-4 text-center shrink-0">
                    <p class="text-2xl font-bold {{ $average >= 75 ? 'text-green-600' : 'text-amber-600' }}">{{ $average }}%</p>
                    <p class="text-xs text-gray-500 uppercase tracking-wide">Overall Average</p>
                </div>
            @endif
        </div>

        @if($grades->isEmpty())
            <p class="text-gray-500 text-sm">No graded work yet.</p>
        @else
            <div class="space-y-2">
                @foreach($grades as $grade)
                    @php $percent = $grade->max > 0 ? round(($grade->score / $grade->max) * 100) : null; @endphp
                    <div class="flex items-center gap-3 border rounded-lg p-3">
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-medium text-gray-800 truncate">{{ $grade->title }}</p>
                            <p class="text-xs text-gray-400">
                                {{ $grade->course->code }}
                                @if($grade->graded_at)
                                    &middot; {{ $grade->graded_at->format('M d, Y') }}
                                @endif
                                @if($grade->feedback)
                                    &middot; "{{ $grade->feedback }}"
                                @endif
                            </p>
                        </div>

                        <span class="text-sm font-semibold {{ $percent !== null && $percent >= 75 ? 'text-green-600' : 'text-amber-600' }} shrink-0">
                            {{ rtrim(rtrim(number_format($grade->score, 2), '0'), '.') }}/{{ rtrim(rtrim(number_format($grade->max, 2), '0'), '.') }}
                        </span>

                        <span class="text-xs font-semibold px-2 py-0.5 rounded-full shrink-0 {{ $grade->badge }}">{{ $grade->type }}</span>
                    </div>
                @endforeach
            </div>
        @endif

    </div>
</x-app-layout>

<x-app-layout>

    {{--
        Tailwind only scans .blade.php files — these status-badge classes are
        also built as JS/PHP template strings below, so list them here to
        guarantee they're compiled in (same convention as courses/index.blade.php).
        bg-green-100 text-green-700 bg-amber-100 text-amber-700 bg-red-100 text-red-700
    --}}

    <x-flow-stepper :steps="[
        ['key' => 'hub', 'icon' => '📋', 'label' => 'Assessments & Activities'],
        ['key' => 'create', 'icon' => '✏️', 'label' => 'Create'],
        ['key' => 'publish', 'icon' => '🚀', 'label' => 'Publish'],
        ['key' => 'monitor', 'icon' => '👀', 'label' => 'Monitor'],
        ['key' => 'grade', 'icon' => '✅', 'label' => 'Grade'],
        ['key' => 'analyze', 'icon' => '📊', 'label' => 'Analyze'],
    ]" current="analyze" class="print:hidden" />

    <div class="bg-white rounded-xl shadow-lg p-6 lg:p-8 mb-6 mt-6 print:hidden">

        <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-4">
            <div class="flex items-center gap-3">
                <div class="w-11 h-11 rounded-full bg-blue-50 flex items-center justify-center text-xl shrink-0">📊</div>
                <div>
                    <h3 class="text-xl font-bold text-gray-800">Learning Analytics</h3>
                    <p class="text-sm text-gray-500">Track student engagement, assessment performance, and learning progress.</p>
                </div>
            </div>

            @if($courses->isNotEmpty())
                <form method="GET" action="{{ route('analytics.index') }}" class="flex flex-wrap items-end gap-2">
                    <select name="course_id" onchange="this.form.submit()" class="border-gray-300 rounded-md shadow-sm text-sm">
                        @foreach($courses as $c)
                            <option value="{{ $c->id }}" {{ $course && $course->id === $c->id ? 'selected' : '' }}>{{ $c->code }} - {{ $c->title }}</option>
                        @endforeach
                    </select>

                    @if($course)
                        <input type="text" data-flatpickr name="from" value="{{ $from->format('Y-m-d') }}"
                            class="border-gray-300 rounded-md shadow-sm text-sm w-32" placeholder="From" autocomplete="off">
                        <span class="text-gray-400 text-sm self-center">–</span>
                        <input type="text" data-flatpickr name="to" value="{{ $to->format('Y-m-d') }}"
                            class="border-gray-300 rounded-md shadow-sm text-sm w-32" placeholder="To" autocomplete="off">
                        <button type="submit" class="border rounded-md px-3 py-1.5 text-sm text-gray-600 hover:bg-gray-50">Apply</button>
                        <button type="button" onclick="window.print()" class="bg-gradient-to-r from-green-500 to-blue-500 text-white px-4 py-1.5 rounded-md shadow hover:opacity-90 text-sm font-medium">
                            ⬇ Export Report
                        </button>
                    @endif
                </form>
            @endif
        </div>

    </div>

    @if($courses->isEmpty())

        <div class="bg-white rounded-xl shadow-lg p-6 lg:p-8">
            <p class="text-gray-500 text-sm">You have no courses yet.</p>
        </div>

    @elseif(! $course)

        <div class="bg-white rounded-xl shadow-lg p-6 lg:p-8">
            <p class="text-gray-500 text-sm">Select a course to view its analytics.</p>
        </div>

    @else

        <div class="print:block">

            <p class="hidden print:block text-sm text-gray-500 mb-4">{{ $course->code }} - {{ $course->title }} &middot; {{ $from->format('M j') }} – {{ $to->format('M j, Y') }}</p>

            <!-- KPI CARDS -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 mb-6">
                <div class="bg-white rounded-xl shadow-lg p-5">
                    <div class="flex items-center gap-3 mb-2">
                        <span class="w-10 h-10 rounded-lg bg-green-100 text-green-700 flex items-center justify-center">👥</span>
                        <span class="text-xs font-semibold text-gray-500">Total Students</span>
                    </div>
                    <p class="text-2xl font-bold text-gray-800">{{ $kpis['totalStudents'] }}</p>
                    <p class="text-xs text-gray-400">Enrolled in course</p>
                    <a href="{{ route('students.index', ['course_id' => $course->id]) }}" class="text-xs text-blue-600 hover:underline">View students →</a>
                </div>

                <div class="bg-white rounded-xl shadow-lg p-5">
                    <div class="flex items-center gap-3 mb-2">
                        <span class="w-10 h-10 rounded-lg bg-blue-100 text-blue-700 flex items-center justify-center">📨</span>
                        <span class="text-xs font-semibold text-gray-500">Active Students</span>
                    </div>
                    <p class="text-2xl font-bold text-gray-800">{{ $kpis['activeStudents'] }}</p>
                    <p class="text-xs text-gray-400">{{ $kpis['activeStudentsPct'] }}% submitted work in range</p>
                </div>

                <div class="bg-white rounded-xl shadow-lg p-5">
                    <div class="flex items-center gap-3 mb-2">
                        <span class="w-10 h-10 rounded-lg bg-purple-100 text-purple-700 flex items-center justify-center">🎯</span>
                        <span class="text-xs font-semibold text-gray-500">Average Score</span>
                    </div>
                    <p class="text-2xl font-bold text-gray-800">{{ $kpis['averageScore'] !== null ? $kpis['averageScore'].'%' : '—' }}</p>
                    <p class="text-xs text-gray-400">All graded work</p>
                </div>

                <div class="bg-white rounded-xl shadow-lg p-5">
                    <div class="flex items-center gap-3 mb-2">
                        <span class="w-10 h-10 rounded-lg bg-orange-100 text-orange-700 flex items-center justify-center">✅</span>
                        <span class="text-xs font-semibold text-gray-500">Completion Rate</span>
                    </div>
                    <p class="text-2xl font-bold text-gray-800">{{ $kpis['completionRate'] !== null ? $kpis['completionRate'].'%' : '—' }}</p>
                    <p class="text-xs text-gray-400">Assigned work submitted</p>
                </div>

                <div class="bg-white rounded-xl shadow-lg p-5">
                    <div class="flex items-center gap-3 mb-2">
                        <span class="w-10 h-10 rounded-lg bg-red-100 text-red-700 flex items-center justify-center">⚠️</span>
                        <span class="text-xs font-semibold text-gray-500">At-Risk Students</span>
                    </div>
                    <p class="text-2xl font-bold text-gray-800">{{ $kpis['atRiskCount'] }}</p>
                    <p class="text-xs text-gray-400">Need attention</p>
                    <a href="#at-risk" class="text-xs text-red-600 hover:underline">View list →</a>
                </div>
            </div>

            <!-- PERFORMANCE OVERVIEW + ENGAGEMENT -->
            <div class="grid grid-cols-1 xl:grid-cols-[1.3fr_1fr] gap-6 mb-6 items-start">

                <div class="bg-white rounded-xl shadow-lg p-6">
                    <h4 class="font-semibold text-gray-800 mb-4">Course Performance Overview</h4>

                    <div class="space-y-4 mb-6">
                        <div>
                            <div class="flex justify-between text-sm mb-1">
                                <span class="text-gray-600">📋 Assessment Participation <span class="text-xs text-gray-400">— assigned work submitted</span></span>
                                <span class="font-semibold">{{ $kpis['completionRate'] !== null ? $kpis['completionRate'].'%' : '—' }}</span>
                            </div>
                            <div class="h-2 bg-gray-100 rounded-full overflow-hidden">
                                <div class="h-full bg-blue-500" style="width: {{ $kpis['completionRate'] ?? 0 }}%"></div>
                            </div>
                        </div>
                        <div>
                            <div class="flex justify-between text-sm mb-1">
                                <span class="text-gray-600">🎯 Average Performance <span class="text-xs text-gray-400">— all graded work</span></span>
                                <span class="font-semibold">{{ $kpis['averageScore'] !== null ? $kpis['averageScore'].'%' : '—' }}</span>
                            </div>
                            <div class="h-2 bg-gray-100 rounded-full overflow-hidden">
                                <div class="h-full bg-purple-500" style="width: {{ $kpis['averageScore'] ?? 0 }}%"></div>
                            </div>
                        </div>
                    </div>

                    <p class="text-xs font-semibold text-gray-500 mb-2">Average Score Over Time (weekly)</p>
                    <canvas id="weeklyTrendChart" height="90"></canvas>
                </div>

                <div class="bg-white rounded-xl shadow-lg p-6">
                    <h4 class="font-semibold text-gray-800 mb-1">Learning Progress</h4>
                    <p class="text-xs text-gray-500 mb-4">Submission completion by module.</p>

                    @if(count($moduleProgress))
                        <canvas id="moduleProgressChart" height="180"></canvas>
                        <ul class="mt-4 space-y-1.5 text-xs">
                            @foreach($moduleProgress as $i => $m)
                                <li class="flex items-center justify-between">
                                    <span class="flex items-center gap-2 text-gray-600">
                                        <span class="w-2.5 h-2.5 rounded-full" style="background: {{ ['#3b82f6','#8b5cf6','#f97316','#ef4444','#10b981','#06b6d4','#eab308','#ec4899'][$i % 8] }}"></span>
                                        {{ $m['title'] }}
                                    </span>
                                    <span class="font-medium text-gray-700">{{ $m['progress'] }}%</span>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="text-sm text-gray-400">No modules with assignments or quizzes yet.</p>
                    @endif
                </div>

            </div>

            <!-- STUDENT PERFORMANCE TABLE -->
            <div class="bg-white rounded-xl shadow-lg p-6 mb-6">
                <h4 class="font-semibold text-gray-800 mb-1">Student Performance</h4>
                <p class="text-xs text-gray-500 mb-4">Based on submission activity — this app doesn't track logins or material views, so "last activity" here means last submission.</p>

                @if($studentStats->isEmpty())
                    <p class="text-sm text-gray-400">No students enrolled yet.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead>
                                <tr class="text-left text-xs font-bold text-gray-400 uppercase border-b">
                                    <th class="py-2 pr-4">Student</th>
                                    <th class="py-2 pr-4">Last Submission</th>
                                    <th class="py-2 pr-4">Assessments</th>
                                    <th class="py-2 pr-4">Average Score</th>
                                    <th class="py-2 pr-4">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($studentStats as $s)
                                    <tr class="border-b hover:bg-gray-50">
                                        <td class="py-2 pr-4 font-medium text-gray-800">{{ $s->name }}</td>
                                        <td class="py-2 pr-4 text-gray-500">{{ $s->lastSubmission?->diffForHumans() ?? 'Never' }}</td>
                                        <td class="py-2 pr-4 text-gray-600">{{ $s->totalCompleted }} / {{ $s->totalAssigned }}</td>
                                        <td class="py-2 pr-4 text-gray-600">{{ $s->averageScore !== null ? $s->averageScore.'%' : '—' }}</td>
                                        <td class="py-2 pr-4">
                                            <span class="text-xs font-semibold px-2 py-0.5 rounded-full {{ $s->statusBadgeClass }}">{{ $s->statusLabel }}</span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            <!-- ASSESSMENT PERFORMANCE + AT-RISK -->
            <div class="grid grid-cols-1 xl:grid-cols-2 gap-6 mb-6 items-start">

                <div class="bg-white rounded-xl shadow-lg p-6">
                    <div class="flex items-center justify-between mb-1">
                        <h4 class="font-semibold text-gray-800">Assessment Performance</h4>

                        @if($assessableItems->isNotEmpty())
                            <form method="GET" action="{{ route('analytics.index') }}">
                                <input type="hidden" name="course_id" value="{{ $course->id }}">
                                <select name="assessment_key" onchange="this.form.submit()" class="border-gray-300 rounded-md shadow-sm text-xs">
                                    @foreach($assessableItems as $item)
                                        <option value="{{ $item->key }}" {{ $selectedKey === $item->key ? 'selected' : '' }}>{{ $item->title }}</option>
                                    @endforeach
                                </select>
                            </form>
                        @endif
                    </div>
                    <p class="text-xs text-gray-500 mb-4">Quizzes/exams and rubric-graded assessments (Performance Task, Case Study) only — plain-score types don't have a per-item breakdown.</p>

                    @if(! $assessmentPerformance)
                        <p class="text-sm text-gray-400">No quizzes, exams, or rubric-graded assessments in this course yet.</p>
                    @elseif($assessmentPerformance['attemptCount'] === 0)
                        <p class="text-sm text-gray-400">No graded {{ $assessmentPerformance['mode'] === 'quiz' ? 'attempts' : 'submissions' }} yet for "{{ $selectedAssessmentTitle }}".</p>
                    @else
                        <div class="grid grid-cols-2 gap-4 mb-5 text-sm">
                            <div><p class="text-gray-500 text-xs">Average Score</p><p class="text-xl font-bold text-gray-800">{{ $assessmentPerformance['average'] }}%</p></div>
                            <div><p class="text-gray-500 text-xs">Highest Score</p><p class="text-xl font-bold text-green-600">{{ $assessmentPerformance['highest'] }}%</p></div>
                            <div><p class="text-gray-500 text-xs">Lowest Score</p><p class="text-xl font-bold text-red-600">{{ $assessmentPerformance['lowest'] }}%</p></div>
                            <div><p class="text-gray-500 text-xs">Pass Rate (≥{{ (int) $passThreshold }}%)</p><p class="text-xl font-bold text-gray-800">{{ $assessmentPerformance['passRate'] }}%</p></div>
                        </div>

                        <p class="text-xs font-semibold text-gray-500 mb-2">
                            {{ $assessmentPerformance['mode'] === 'quiz' ? 'Question Difficulty Analysis' : 'Rubric Criteria Performance' }}
                            <span class="text-gray-400 font-normal">({{ $assessmentPerformance['mode'] === 'quiz' ? '% answered correctly' : 'average level achieved, as % of Excellent' }})</span>
                        </p>
                        <div class="space-y-2">
                            @foreach($assessmentPerformance['questions'] as $i => $q)
                                <div class="flex items-center gap-3 text-sm">
                                    <span class="text-xs text-gray-400 {{ $assessmentPerformance['mode'] === 'quiz' ? 'w-6' : 'w-24 truncate' }} shrink-0">{{ $assessmentPerformance['mode'] === 'quiz' ? 'Q'.($i + 1) : $q['label'] }}</span>
                                    <div class="flex-1 h-2 bg-gray-100 rounded-full overflow-hidden">
                                        <div class="h-full {{ $q['correctPct'] !== null && $q['correctPct'] < 50 ? 'bg-orange-500' : 'bg-green-500' }}" style="width: {{ $q['correctPct'] ?? 0 }}%"></div>
                                    </div>
                                    <span class="text-xs text-gray-500 w-10 text-right">{{ $q['correctPct'] !== null ? $q['correctPct'].'%' : '—' }}</span>
                                    @if($q['correctPct'] !== null && $q['correctPct'] < 50)
                                        <span title="Most students struggled here">⚠️</span>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="bg-white rounded-xl shadow-lg p-6" id="at-risk">
                    <h4 class="font-semibold text-gray-800 mb-1">At-Risk Students</h4>
                    <p class="text-xs text-gray-500 mb-4">Below {{ (int) $passThreshold }}% average, or missing 2+ assignments/quizzes.</p>

                    @if($atRisk->isEmpty())
                        <p class="text-sm text-gray-400">No at-risk students right now. 🎉</p>
                    @else
                        <div class="space-y-3">
                            @foreach($atRisk as $s)
                                <div class="border rounded-lg p-3 flex items-center justify-between gap-3">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <div class="w-9 h-9 rounded-full bg-red-100 text-red-700 text-xs font-bold flex items-center justify-center shrink-0">
                                            {{ strtoupper(substr($s->name, 0, 1)) }}
                                        </div>
                                        <div class="min-w-0">
                                            <p class="font-medium text-gray-800 text-sm truncate">{{ $s->name }}</p>
                                            <p class="text-xs text-gray-500">
                                                {{ $s->missing }} missing assignment(s)/quiz(zes){{ $s->averageScore !== null ? ', average ' . $s->averageScore . '%' : '' }}
                                            </p>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-2 shrink-0">
                                        <a href="{{ route('students.index', ['course_id' => $course->id, 'search' => $s->name]) }}"
                                            class="border rounded-lg px-3 py-1.5 text-xs text-gray-600 hover:bg-gray-50">View</a>
                                        <a href="{{ route('messages.create', ['course_id' => $course->id, 'recipient_id' => $s->id]) }}"
                                            class="border rounded-lg px-3 py-1.5 text-xs text-gray-600 hover:bg-gray-50">✉️</a>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

            </div>

            @if(count($surveyStats))
                <!-- SURVEY RESPONSE RATES -->
                <div class="bg-white rounded-xl shadow-lg p-6 mb-6">
                    <h4 class="font-semibold text-gray-800 mb-1">Survey Response Rates</h4>
                    <p class="text-xs text-gray-500 mb-4">Surveys are ungraded feedback, so they're tracked separately from assignment/quiz completion above — this is response rate, not a score.</p>

                    <div class="space-y-3">
                        @foreach($surveyStats as $survey)
                            <div>
                                <div class="flex justify-between text-sm mb-1">
                                    <span class="text-gray-700 truncate">📊 {{ $survey['title'] }}</span>
                                    <span class="font-semibold text-gray-800 shrink-0">{{ $survey['responseCount'] }} / {{ $survey['totalStudents'] }} responded</span>
                                </div>
                                <div class="h-2 bg-gray-100 rounded-full overflow-hidden">
                                    <div class="h-full bg-cyan-500" style="width: {{ $survey['responseRate'] ?? 0 }}%"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <!-- INSIGHTS -->
            <div class="bg-white rounded-xl shadow-lg p-6 print:hidden">
                <h4 class="font-semibold text-gray-800 mb-4">Insights &amp; Recommendations</h4>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    @php
                        $insights = [];

                        if ($kpis['activeStudentsPct'] >= 75) {
                            $insights[] = ['icon' => '📈', 'color' => 'green', 'title' => 'Great Engagement!', 'text' => $kpis['activeStudentsPct'].'% of students submitted work in this period.'];
                        } elseif ($kpis['totalStudents'] > 0) {
                            $insights[] = ['icon' => '📉', 'color' => 'orange', 'title' => 'Engagement Dip', 'text' => 'Only '.$kpis['activeStudentsPct'].'% of students submitted work in this period.'];
                        }

                        $weakestModule = collect($moduleProgress)->sortBy('progress')->first();
                        if ($weakestModule && $weakestModule['progress'] < 70) {
                            $insights[] = ['icon' => '⚠️', 'color' => 'orange', 'title' => 'Focus on '.$weakestModule['title'], 'text' => 'Lowest submission rate at '.$weakestModule['progress'].'%. Consider a review session.'];
                        }

                        if ($kpis['atRiskCount'] > 0) {
                            $insights[] = ['icon' => '👥', 'color' => 'purple', 'title' => $kpis['atRiskCount'].' Student(s) Need Attention', 'text' => 'Reach out to at-risk students to offer support.'];
                        }

                        if ($kpis['averageScore'] !== null && $kpis['averageScore'] >= 75) {
                            $insights[] = ['icon' => '📊', 'color' => 'blue', 'title' => 'Solid Performance', 'text' => 'Course average is '.$kpis['averageScore'].'% across all graded work.'];
                        }
                    @endphp

                    @forelse($insights as $insight)
                        <div class="border rounded-xl p-4 bg-{{ $insight['color'] }}-50 border-{{ $insight['color'] }}-200">
                            <p class="text-2xl mb-1">{{ $insight['icon'] }}</p>
                            <p class="font-semibold text-{{ $insight['color'] }}-800 text-sm">{{ $insight['title'] }}</p>
                            <p class="text-xs text-{{ $insight['color'] }}-700 mt-1">{{ $insight['text'] }}</p>
                        </div>
                    @empty
                        <p class="text-sm text-gray-400">Not enough graded work yet to generate insights.</p>
                    @endforelse
                </div>
            </div>

        </div>

        <script>
            document.addEventListener('DOMContentLoaded', function () {
                if (!window.Chart) return;

                const trendCtx = document.getElementById('weeklyTrendChart');
                if (trendCtx) {
                    new Chart(trendCtx, {
                        type: 'line',
                        data: {
                            labels: @json(collect($weeklyTrend)->pluck('label')),
                            datasets: [{
                                label: 'Average Score',
                                data: @json(collect($weeklyTrend)->pluck('average')),
                                borderColor: '#16a34a',
                                backgroundColor: 'rgba(22,163,74,0.1)',
                                tension: 0.3,
                                spanGaps: true,
                                fill: true,
                            }],
                        },
                        options: {
                            plugins: { legend: { display: false } },
                            scales: { y: { min: 0, max: 100, ticks: { callback: (v) => v + '%' } } },
                        },
                    });
                }

                const moduleCtx = document.getElementById('moduleProgressChart');
                if (moduleCtx) {
                    new Chart(moduleCtx, {
                        type: 'doughnut',
                        data: {
                            labels: @json(collect($moduleProgress)->pluck('title')),
                            datasets: [{
                                data: @json(collect($moduleProgress)->pluck('progress')),
                                backgroundColor: ['#3b82f6','#8b5cf6','#f97316','#ef4444','#10b981','#06b6d4','#eab308','#ec4899'],
                                borderWidth: 0,
                            }],
                        },
                        options: {
                            plugins: { legend: { display: false } },
                            cutout: '70%',
                        },
                    });
                }

            });
        </script>

    @endif

</x-app-layout>

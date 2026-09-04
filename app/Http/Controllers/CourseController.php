<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\CourseSchedule;
use App\Models\Enrollment;
use App\Models\Role;
use App\Models\User;
use App\Services\CourseRecommendationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CourseController extends Controller
{
    public function __construct(private CourseRecommendationService $recommendations)
    {
    }

    public function index(Request $request): View
    {
        $user = Auth::user();
        $stats = null;
        $terms = collect();
        $recommended = collect();

        if ($user->isFaculty()) {
            $allCourses = $user->coursesTaught()->get();
            $stats = [
                'total' => $allCourses->count(),
                'active' => $allCourses->where('status', 'active')->count(),
                'draft' => $allCourses->where('status', 'draft')->count(),
                'archived' => $allCourses->where('status', 'archived')->count(),
            ];
            $terms = $allCourses->pluck('term')->unique()->sort()->values();

            $query = $user->coursesTaught()
                ->withCount(['students', 'materials as lessons_count', 'assignments', 'quizzes']);

            if ($search = $request->query('search')) {
                $query->where(fn ($q) => $q->where('title', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%"));
            }
            if ($term = $request->query('term')) {
                $query->where('term', $term);
            }
            if ($status = $request->query('status')) {
                $query->where('status', $status);
            }

            $courses = $query->latest()->get();
        } elseif ($user->isStudent()) {
            $allCourses = $user->coursesEnrolled()->get();
            $stats = [
                'total' => $allCourses->count(),
                'active' => $allCourses->where('status', 'active')->count(),
                'archived' => $allCourses->where('status', 'archived')->count(),
            ];
            $terms = $allCourses->pluck('term')->unique()->sort()->values();

            $query = $user->coursesEnrolled()
                ->with('faculty')
                ->withCount(['materials as lessons_count', 'assignments', 'quizzes']);

            if ($search = $request->query('search')) {
                $query->where(fn ($q) => $q->where('title', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%"));
            }
            if ($term = $request->query('term')) {
                $query->where('term', $term);
            }
            if ($status = $request->query('status')) {
                $query->where('status', $status);
            }

            $courses = $query->latest()->get();
            $recommended = $this->recommendations->recommend($user);
        } else {
            $courses = Course::with('faculty')->latest()->get();
        }

        return view('courses.index', [
            'courses' => $courses,
            'stats' => $stats,
            'terms' => $terms,
            'recommended' => $recommended,
        ]);
    }

    public function create(): View
    {
        return view('courses.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:20'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:500'],
            'program' => ['nullable', 'string', 'max:255'],
            'year_level' => ['nullable', 'string', Rule::in(Course::YEAR_LEVELS)],
            'section' => ['nullable', 'string', 'max:20'],
            'units' => ['nullable', 'integer', 'min:1', 'max:12'],
            'term' => ['required', 'string', Rule::in(Course::SEMESTERS)],
            'school_year' => ['required', 'string', 'max:20'],
            'status' => ['required', 'in:draft,active,archived'],
            'schedules' => ['nullable', 'array'],
            'schedules.*.session_type' => ['nullable', Rule::in(CourseSchedule::SESSION_TYPES)],
            'schedules.*.days' => ['nullable', 'array'],
            'schedules.*.days.*' => [Rule::in(CourseSchedule::DAYS)],
            'schedules.*.start_time' => ['nullable', 'date_format:H:i'],
            'schedules.*.end_time' => ['nullable', 'date_format:H:i'],
            'schedules.*.room' => ['nullable', 'string', 'max:100'],
            'students' => ['nullable', 'array'],
            'students.*' => ['nullable', 'string'],
        ]);

        $studentRoleId = Role::where('name', 'Student')->value('id');
        $notFound = [];

        $course = DB::transaction(function () use ($data, $studentRoleId, &$notFound) {
            $course = Auth::user()->coursesTaught()->create([
                'code' => $data['code'],
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'program' => $data['program'] ?? null,
                'year_level' => $data['year_level'] ?? null,
                'section' => $data['section'] ?? null,
                'units' => $data['units'] ?? null,
                'term' => $data['term'],
                'school_year' => $data['school_year'],
                'status' => $data['status'],
            ]);

            foreach ($data['schedules'] ?? [] as $row) {
                foreach ($row['days'] ?? [] as $day) {
                    $course->schedules()->create([
                        'day_of_week' => $day,
                        'session_type' => $row['session_type'] ?? 'Lecture',
                        'start_time' => $row['start_time'] ?? null,
                        'end_time' => $row['end_time'] ?? null,
                        'room' => $row['room'] ?? null,
                    ]);
                }
            }

            foreach (array_filter($data['students'] ?? []) as $studentNumber) {
                $student = User::where('student_number', trim($studentNumber))
                    ->where('role_id', $studentRoleId)
                    ->first();

                if (! $student) {
                    $notFound[] = $studentNumber;
                    continue;
                }

                Enrollment::create([
                    'course_id' => $course->id,
                    'student_id' => $student->id,
                    'status' => 'enrolled',
                    'enrolled_at' => now(),
                ]);
            }

            return $course;
        });

        $status = 'Course created.';

        if ($notFound) {
            $status .= ' No student account found for: '.implode(', ', $notFound).'.';
        }

        return redirect()->route('courses.show', $course)->with('status', $status);
    }

    public function show(Course $course): View
    {
        $this->authorizeView($course);

        $course->load([
            'faculty',
            'students',
            'schedules',
            'modules',
            'materials.uploader',
            'announcements.poster',
            'assignments.submissions',
            'quizzes.attempts',
        ]);

        $toGradeCount = 0;

        if ($course->isManageableBy(Auth::user())) {
            $toGradeCount = $course->assignments->sum(fn ($a) => $a->submissions->whereNull('score')->count())
                + $course->quizzes->sum(fn ($q) => $q->attempts->where('needs_manual_grading', true)->count());
        }

        return view('courses.show', ['course' => $course, 'toGradeCount' => $toGradeCount]);
    }

    public function edit(Course $course): View
    {
        $this->authorizeManage($course);

        return view('courses.edit', ['course' => $course]);
    }

    public function update(Request $request, Course $course): RedirectResponse
    {
        $this->authorizeManage($course);

        $data = $request->validate([
            'code' => ['required', 'string', 'max:20'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:500'],
            'program' => ['nullable', 'string', 'max:255'],
            'year_level' => ['nullable', 'string', Rule::in(Course::YEAR_LEVELS)],
            'section' => ['nullable', 'string', 'max:20'],
            'units' => ['nullable', 'integer', 'min:1', 'max:12'],
            'term' => ['required', 'string', Rule::in(Course::SEMESTERS)],
            'school_year' => ['required', 'string', 'max:20'],
            'status' => ['required', 'in:draft,active,archived'],
        ]);

        $course->update($data);

        return redirect()->route('courses.show', $course)->with('status', 'Course updated.');
    }

    public function destroy(Course $course): RedirectResponse
    {
        $this->authorizeManage($course);

        $course->delete();

        return redirect()->route('courses.index')->with('status', 'Course deleted.');
    }

    public function regenerateJoinCode(Course $course): RedirectResponse
    {
        $this->authorizeManage($course);

        $course->regenerateJoinCode();

        return redirect()->route('courses.show', $course)->with('status', 'New join code generated: '.$course->join_code);
    }

    public function uploadSyllabus(Request $request, Course $course): RedirectResponse
    {
        $this->authorizeManage($course);

        $data = $request->validate([
            'syllabus' => ['required', 'file', 'mimes:pdf', 'max:20480'],
        ]);

        if ($course->syllabus_path) {
            Storage::disk('local')->delete($course->syllabus_path);
        }

        $path = $data['syllabus']->store("course-syllabi/{$course->id}", 'local');

        $course->update(['syllabus_path' => $path]);

        return back()->with('status', 'Syllabus uploaded.');
    }

    public function downloadSyllabus(Course $course): StreamedResponse
    {
        $this->authorizeView($course);

        abort_unless($course->syllabus_path, 404);

        return Storage::disk('local')->response($course->syllabus_path, $course->code.' Syllabus.pdf');
    }

    public function destroySyllabus(Course $course): RedirectResponse
    {
        $this->authorizeManage($course);

        if ($course->syllabus_path) {
            Storage::disk('local')->delete($course->syllabus_path);
            $course->update(['syllabus_path' => null]);
        }

        return back()->with('status', 'Syllabus removed.');
    }

    /**
     * Faculty may view only their own courses; Admin may view any; Student
     * only their enrolled courses. Route middleware already restricts this
     * action to the three known roles — this is the per-record check.
     */
    private function authorizeView(Course $course): void
    {
        abort_unless($course->isViewableBy(Auth::user()), 403);
    }

    /**
     * Only the owning Faculty or an Admin may edit/update/delete a course.
     */
    private function authorizeManage(Course $course): void
    {
        abort_unless($course->isManageableBy(Auth::user()), 403);
    }
}

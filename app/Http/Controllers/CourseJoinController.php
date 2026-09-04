<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Enrollment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class CourseJoinController extends Controller
{
    public function create(): View
    {
        $recentlyJoined = Enrollment::with('course.faculty')
            ->where('student_id', Auth::id())
            ->where('status', 'enrolled')
            ->latest('enrolled_at')
            ->take(5)
            ->get();

        return view('courses.join', ['recentlyJoined' => $recentlyJoined]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'join_code' => ['required', 'string'],
        ]);

        $code = strtoupper(trim($data['join_code']));

        $course = Course::where('join_code', $code)->first();

        if (! $course) {
            return back()->withErrors(['join_code' => 'That code doesn\'t match any course.'])->withInput();
        }

        if ($course->status !== 'active') {
            return back()->withErrors(['join_code' => 'This course isn\'t currently accepting new students.'])->withInput();
        }

        $student = Auth::user();

        $existing = Enrollment::where('course_id', $course->id)->where('student_id', $student->id)->first();

        if ($existing && $existing->status === 'enrolled') {
            return redirect()->route('courses.show', $course)->with('status', 'You are already enrolled in this course.');
        }

        if ($existing) {
            $existing->update(['status' => 'enrolled', 'enrolled_at' => now()]);
        } else {
            Enrollment::create([
                'course_id' => $course->id,
                'student_id' => $student->id,
                'status' => 'enrolled',
                'enrolled_at' => now(),
            ]);
        }

        return redirect()->route('courses.show', $course)->with('status', 'You joined '.$course->code.' — '.$course->title.'.');
    }
}

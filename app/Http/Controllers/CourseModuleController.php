<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\CourseModule;
use App\Services\CourseNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CourseModuleController extends Controller
{
    public function __construct(private CourseNotificationService $notifier)
    {
    }

    public function store(Request $request, Course $course): RedirectResponse
    {
        abort_unless($course->isManageableBy(Auth::user()), 403);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
        ]);

        $module = $course->modules()->create([
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'sort_order' => $course->modules()->count(),
        ]);

        $this->notifier->notifyEnrolledStudents(
            $course,
            'module_added',
            'New module added',
            "\"{$module->title}\" was added to {$course->code}.",
            $this->contentTab($course)
        );

        return redirect($this->contentTab($course))->with('status', 'Module added.');
    }

    public function update(Request $request, Course $course, CourseModule $module): RedirectResponse
    {
        abort_unless($course->isManageableBy(Auth::user()), 403);
        abort_unless($module->course_id === $course->id, 404);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
        ]);

        $module->update([
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
        ]);

        return redirect($this->contentTab($course))->with('status', 'Module updated.');
    }

    public function destroy(Course $course, CourseModule $module): RedirectResponse
    {
        abort_unless($course->isManageableBy(Auth::user()), 403);
        abort_unless($module->course_id === $course->id, 404);

        $module->delete();

        return redirect($this->contentTab($course))->with('status', 'Module removed. Its content was kept, ungrouped.');
    }

    private function contentTab(Course $course): string
    {
        return route('courses.show', $course).'#content';
    }
}

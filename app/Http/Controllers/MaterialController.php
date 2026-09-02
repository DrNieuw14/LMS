<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\CourseMaterial;
use App\Services\CourseNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MaterialController extends Controller
{
    public function __construct(private CourseNotificationService $notifier)
    {
    }

    public function store(Request $request, Course $course): RedirectResponse
    {
        abort_unless($course->isManageableBy(Auth::user()), 403);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::in(CourseMaterial::TYPES)],
            'description' => ['nullable', 'string'],
            'section_label' => ['nullable', 'string', 'max:100'],
            'course_module_id' => ['nullable', 'exists:course_modules,id'],
            'file' => ['nullable', 'file', 'max:20480'],
            'external_url' => ['nullable', 'url'],
        ]);

        if (! $request->hasFile('file') && empty($data['external_url'])) {
            return redirect($this->contentTab($course))->withErrors(['file' => 'Attach a file or provide a link.'])->withInput();
        }

        $filePath = null;
        $fileType = null;

        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $filePath = $file->store("course-materials/{$course->id}", 'local');
            $fileType = $file->getClientOriginalExtension();
        }

        $material = $course->materials()->create([
            'title' => $data['title'],
            'type' => $data['type'],
            'description' => $data['description'] ?? null,
            'section_label' => $data['section_label'] ?? null,
            'course_module_id' => $data['course_module_id'] ?? null,
            'file_path' => $filePath,
            'file_type' => $fileType,
            'external_url' => $data['external_url'] ?? null,
            'uploaded_by' => Auth::id(),
        ]);

        $this->notifier->notifyEnrolledStudents(
            $course,
            'material_posted',
            'New material posted',
            "\"{$material->title}\" (".ucfirst($material->type).") was added to {$course->code}.",
            $this->contentTab($course)
        );

        return redirect($this->contentTab($course))->with('status', 'Material added.');
    }

    public function update(Request $request, Course $course, CourseMaterial $material): RedirectResponse
    {
        abort_unless($course->isManageableBy(Auth::user()), 403);
        abort_unless($material->course_id === $course->id, 404);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::in(CourseMaterial::TYPES)],
            'description' => ['nullable', 'string'],
            'course_module_id' => ['nullable', 'exists:course_modules,id'],
        ]);

        $material->update([
            'title' => $data['title'],
            'type' => $data['type'],
            'description' => $data['description'] ?? null,
            'course_module_id' => $data['course_module_id'] ?? null,
        ]);

        return redirect($this->contentTab($course))->with('status', 'Material updated.');
    }

    public function destroy(Course $course, CourseMaterial $material): RedirectResponse
    {
        abort_unless($course->isManageableBy(Auth::user()), 403);
        abort_unless($material->course_id === $course->id, 404);

        if ($material->file_path) {
            Storage::disk('local')->delete($material->file_path);
        }

        $material->delete();

        return redirect($this->contentTab($course))->with('status', 'Material removed.');
    }

    public function download(Course $course, CourseMaterial $material): StreamedResponse
    {
        abort_unless($course->isViewableBy(Auth::user()), 403);
        abort_unless($material->course_id === $course->id, 404);
        abort_unless($material->file_path, 404);

        return Storage::disk('local')->download($material->file_path, $material->title.'.'.$material->file_type);
    }

    private function contentTab(Course $course): string
    {
        return route('courses.show', $course).'#content';
    }
}

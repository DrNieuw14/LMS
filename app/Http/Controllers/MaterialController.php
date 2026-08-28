<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\CourseMaterial;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MaterialController extends Controller
{
    public function store(Request $request, Course $course): RedirectResponse
    {
        abort_unless($course->isManageableBy(Auth::user()), 403);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'section_label' => ['nullable', 'string', 'max:100'],
            'file' => ['nullable', 'file', 'max:20480'],
            'external_url' => ['nullable', 'url'],
        ]);

        if (! $request->hasFile('file') && empty($data['external_url'])) {
            return back()->withErrors(['file' => 'Attach a file or provide a link.'])->withInput();
        }

        $filePath = null;
        $fileType = null;

        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $filePath = $file->store("course-materials/{$course->id}", 'local');
            $fileType = $file->getClientOriginalExtension();
        }

        $course->materials()->create([
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'section_label' => $data['section_label'] ?? null,
            'file_path' => $filePath,
            'file_type' => $fileType,
            'external_url' => $data['external_url'] ?? null,
            'uploaded_by' => Auth::id(),
        ]);

        return back()->with('status', 'Material added.');
    }

    public function destroy(Course $course, CourseMaterial $material): RedirectResponse
    {
        abort_unless($course->isManageableBy(Auth::user()), 403);
        abort_unless($material->course_id === $course->id, 404);

        if ($material->file_path) {
            Storage::disk('local')->delete($material->file_path);
        }

        $material->delete();

        return back()->with('status', 'Material removed.');
    }

    public function download(Course $course, CourseMaterial $material): StreamedResponse
    {
        abort_unless($course->isViewableBy(Auth::user()), 403);
        abort_unless($material->course_id === $course->id, 404);
        abort_unless($material->file_path, 404);

        return Storage::disk('local')->download($material->file_path, $material->title.'.'.$material->file_type);
    }
}

<?php

namespace App\Http\Controllers\Teacher;

use App\Enums\FileKind;
use App\Http\Controllers\Controller;
use App\Models\Material;
use App\Models\MaterialFile;
use App\Models\Subject;
use App\Services\ApprovalService;
use App\Services\FileService;
use App\Support\ContentEditing;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MaterialController extends Controller
{
    public function __construct(private ApprovalService $approval, private FileService $files) {}

    public function create(Request $request, Subject $subject): Response
    {
        $this->authorize('teach', $subject->course);

        return Inertia::render('teacher/MaterialForm', [
            'subject' => ['id' => $subject->id, 'title' => $subject->title, 'course_id' => $subject->course_id, 'course' => $subject->course->title],
            'material' => null,
        ]);
    }

    public function store(Request $request, Subject $subject): RedirectResponse
    {
        $this->authorize('teach', $subject->course);
        $data = $this->validated($request);
        $material = $subject->materials()->create([
            ...$data,
            'author_id' => $request->user()->id,
            'status' => $this->approval->initialStatus($request->user()),
            'sort_order' => $data['sort_order'] ?? ((int) $subject->materials()->max('sort_order') + 1),
        ]);
        $this->toast($request->user()->isAdmin() ? 'Materi diterbitkan.' : 'Materi disimpan sebagai draf.');

        return redirect()->route('teacher.materials.edit', $material);
    }

    public function edit(Material $material): Response
    {
        $this->authorize('update', $material);
        $material->load('subject.course', 'files');

        return Inertia::render('teacher/MaterialForm', [
            'subject' => ['id' => $material->subject->id, 'title' => $material->subject->title, 'course_id' => $material->subject->course_id, 'course' => $material->subject->course->title],
            'material' => [
                'id' => $material->id,
                'title' => $material->title,
                'body' => $material->body,
                'youtube_url' => $material->youtube_url,
                'allow_download' => $material->allow_download,
                'sort_order' => $material->sort_order,
                'status' => $material->status->value,
                'status_label' => $material->status->label(),
                'review_note' => $material->review_note,
                'files' => $material->files->map(fn (MaterialFile $f) => [
                    'id' => $f->id,
                    'kind' => $f->kind->value,
                    'name' => $f->original_name,
                    'size' => $f->size_bytes,
                    'url' => $this->files->url($f->r2_path),
                ]),
            ],
        ]);
    }

    public function update(Request $request, Material $material): RedirectResponse
    {
        $this->authorize('update', $material);
        $material->update([
            ...$this->validated($request),
            'status' => ContentEditing::statusAfterEdit($request->user(), $material->status),
        ]);
        $this->toast('Materi disimpan.');

        return back();
    }

    public function destroy(Material $material): RedirectResponse
    {
        $this->authorize('delete', $material);
        $courseId = $material->subject->course_id;
        foreach ($material->files as $file) {
            $this->files->delete($file->r2_path);
        }
        $material->delete();
        $this->toast('Materi dihapus.');

        return redirect()->route('teacher.courses.show', $courseId);
    }

    public function submit(Material $material): RedirectResponse
    {
        $this->authorize('update', $material);
        $this->approval->submit($material);
        $this->toast('Materi diajukan untuk terbit.');

        return back();
    }

    public function uploadFile(Request $request, Material $material): RedirectResponse
    {
        $this->authorize('update', $material);
        $request->validate([
            'file' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:'.FileService::MAX_KB],
        ], ['file.max' => 'Ukuran file maksimal 2 MB.']);

        $file = $request->file('file');
        $kind = strtolower($file->getClientOriginalExtension()) === 'pdf' || $file->getMimeType() === 'application/pdf' ? FileKind::Pdf : FileKind::Image;
        $material->files()->create([
            'kind' => $kind,
            'original_name' => mb_substr($file->getClientOriginalName(), 0, 255),
            'r2_path' => $this->files->store($file, 'materials/'.$material->id),
            'size_bytes' => $file->getSize(),
        ]);
        $this->toast('File diunggah.');

        return back();
    }

    public function destroyFile(Material $material, MaterialFile $file): RedirectResponse
    {
        $this->authorize('update', $material);
        abort_unless($file->material_id === $material->id, 404);
        $this->files->delete($file->r2_path);
        $file->delete();
        $this->toast('File dihapus.');

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'body' => ['nullable', 'string', 'max:100000'],
            'youtube_url' => ['nullable', 'url', 'regex:~^https?://(www\.|m\.)?(youtube\.com|youtu\.be)/~'],
            'allow_download' => ['boolean'],
            'sort_order' => ['nullable', 'integer'],
        ], ['youtube_url.regex' => 'Link video harus dari YouTube.']);
        $data['body'] = ContentEditing::clean($data['body'] ?? null);
        $data['allow_download'] = (bool) ($data['allow_download'] ?? false);

        return $data;
    }
}

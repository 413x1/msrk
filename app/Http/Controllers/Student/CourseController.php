<?php

namespace App\Http\Controllers\Student;

use App\Enums\AccessCategory;
use App\Enums\ContentStatus;
use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Material;
use App\Models\MaterialFile;
use App\Models\Product;
use App\Services\AccessService;
use App\Services\FileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CourseController extends Controller
{
    public function __construct(private AccessService $access, private FileService $files) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $courses = Course::published()->with('examCategory', 'accessCategories')->orderBy('title')->get();

        return Inertia::render('student/Courses', [
            'courses' => $courses->map(function (Course $c) use ($user) {
                $ids = $c->orderedPublishedMaterialIds();
                $done = $ids ? $user->materialProgress()->whereIn('material_id', $ids)->count() : 0;

                return [
                    'id' => $c->id,
                    'title' => $c->title,
                    'description' => $c->description,
                    'category' => $c->examCategory->name,
                    'access_categories' => $c->accessCategoryValues(),
                    'can_access' => $this->access->canAccess($user, $c),
                    'progress' => count($ids) ? (int) round($done / count($ids) * 100) : 0,
                    'material_count' => count($ids),
                ];
            })->sortByDesc('can_access')->values(),
        ]);
    }

    public function show(Request $request, Course $course): Response
    {
        $user = $request->user();
        $canManage = $this->access->canManage($user, $course);
        abort_unless($course->status === ContentStatus::Terbit || $canManage, 404);

        $canAccess = $this->access->canAccess($user, $course);
        $done = $user->materialProgress()->pluck('material_id')->all();
        $course->load(['subjects.materials' => fn ($q) => $q->where('status', ContentStatus::Terbit), 'examCategory', 'teachers']);

        $ordered = $course->orderedPublishedMaterialIds();
        $locked = [];
        foreach ($ordered as $i => $id) {
            $locked[$id] = $course->is_sequential && ! $canManage && $i > 0 && ! in_array($ordered[$i - 1], $done, true);
        }

        return Inertia::render('student/Course', [
            'course' => [
                'id' => $course->id,
                'title' => $course->title,
                'description' => $course->description,
                'category' => $course->examCategory->name,
                'is_sequential' => $course->is_sequential,
                'teachers' => $course->teachers->pluck('name'),
            ],
            'canAccess' => $canAccess,
            'subjects' => $course->subjects->map(fn ($s) => [
                'id' => $s->id,
                'title' => $s->title,
                'materials' => $s->materials->map(fn ($m) => [
                    'id' => $m->id,
                    'title' => $m->title,
                    'done' => in_array($m->id, $done, true),
                    'locked' => $locked[$m->id] ?? false,
                    'has_video' => (bool) $m->youtube_url,
                ]),
            ]),
            'progress' => count($ordered) ? (int) round(count(array_intersect($ordered, $done)) / count($ordered) * 100) : 0,
            'testSets' => $course->testSets()->published()->get(['id', 'title', 'type'])->map(fn ($t) => ['id' => $t->id, 'title' => $t->title, 'type' => $t->type->label()]),
            'products' => $canAccess ? [] : $this->productsFor($course),
        ]);
    }

    public function material(Request $request, Material $material): Response|RedirectResponse
    {
        $user = $request->user();
        $material->load('subject.course', 'files');
        $course = $material->subject->course;

        if (! $this->access->canAccess($user, $material)) {
            abort_unless($course->status === ContentStatus::Terbit, 404);
            $this->toast('Konten ini butuh paket aktif.', 'error');

            return redirect()->route('courses.show', $course);
        }
        if ($this->access->isMaterialLocked($user, $material)) {
            $this->toast('Selesaikan materi sebelumnya terlebih dulu.', 'warning');

            return redirect()->route('courses.show', $course);
        }

        $ids = $course->orderedPublishedMaterialIds();
        $idx = array_search($material->id, $ids, true);
        $canModerate = $this->access->canManage($user, $course);

        return Inertia::render('student/Material', [
            'material' => [
                'id' => $material->id,
                'title' => $material->title,
                'body' => $material->body,
                'youtube_id' => $material->youtubeId(),
                'allow_download' => $material->allow_download,
                'status' => $material->status->value,
                'subject' => ['id' => $material->subject->id, 'title' => $material->subject->title],
                'course' => ['id' => $course->id, 'title' => $course->title],
                'images' => $material->files->where('kind.value', 'image')->values()->map(fn (MaterialFile $f) => [
                    'id' => $f->id,
                    'url' => $this->files->url($f->r2_path),
                ]),
                'pdfs' => $material->files->where('kind.value', 'pdf')->values()->map(fn (MaterialFile $f) => [
                    'id' => $f->id,
                    'name' => $f->original_name ?: 'Dokumen',
                    'url' => $this->files->url($f->r2_path),
                ]),
            ],
            'done' => $user->materialProgress()->where('material_id', $material->id)->exists(),
            'prevId' => $idx !== false && $idx > 0 ? $ids[$idx - 1] : null,
            'nextId' => $idx !== false && $idx < count($ids) - 1 ? $ids[$idx + 1] : null,
            'watermark' => $user->name.' · '.$user->email,
            'discussions' => DiscussionController::threadsFor($material, $user, $canModerate, $this->files),
            'subjectDiscussions' => DiscussionController::threadsFor($material->subject, $user, $canModerate, $this->files),
            'canModerate' => $canModerate,
        ]);
    }

    public function complete(Request $request, Material $material): RedirectResponse
    {
        $user = $request->user();
        abort_unless($this->access->canAccess($user, $material), 403, 'Konten ini butuh paket aktif.');
        abort_if($this->access->isMaterialLocked($user, $material), 403, 'Selesaikan materi sebelumnya terlebih dulu.');

        $user->materialProgress()->firstOrCreate(['material_id' => $material->id], ['completed_at' => now()]);
        $this->toast('Materi ditandai selesai.');

        return back();
    }

    /**
     * Download (only when allowed, BR-14): redirect to a 5-minute signed URL.
     */
    public function download(Request $request, Material $material, MaterialFile $file): RedirectResponse
    {
        abort_unless($file->material_id === $material->id, 404);
        abort_unless($this->access->canAccess($request->user(), $material), 403, 'Konten ini butuh paket aktif.');
        abort_unless($material->allow_download || $this->access->canManage($request->user(), $material), 403, 'Dokumen ini tidak bisa diunduh.');

        $url = $this->files->url($file->r2_path);
        abort_if($url === null, 404);

        return redirect()->away($url);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function productsFor(Course $course): array
    {
        return Product::purchasable()
            ->where(fn ($q) => $q->whereHas('items', fn ($i) => $i->where('item_type', 'course')->where('item_id', $course->id))
                ->orWhere(fn ($q) => $q->where('type', 'monthly')->when(! $course->hasAccessCategory(AccessCategory::Bulanan), fn ($q) => $q->whereRaw('1=0')))
                ->orWhere(fn ($q) => $q->where('type', 'yearly')->when(! $course->hasAccessCategory(AccessCategory::Tahunan), fn ($q) => $q->whereRaw('1=0'))))
            ->get()
            ->map(fn ($p) => ['id' => $p->id, 'title' => $p->title, 'price' => $p->price, 'type_label' => $p->type->label()])
            ->all();
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ContentStatus;
use App\Enums\PriceStatus;
use App\Http\Controllers\Controller;
use App\Models\Material;
use App\Models\Product;
use App\Models\Question;
use App\Models\TestSet;
use App\Services\ApprovalService;
use App\Services\FileService;
use App\Support\RichText;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Approval queue: materials, questions, test sets, prices (BR-11, BR-43). */
class ApprovalController extends Controller
{
    public function __construct(private ApprovalService $approval, private FileService $files) {}

    public function index(): Response
    {
        $pending = ContentStatus::Menunggu;

        return Inertia::render('admin/Approvals', [
            'materials' => Material::where('status', $pending)->with('author:id,name', 'subject.course:id,title', 'files')->oldest('updated_at')->get()
                ->map(fn (Material $m) => [
                    'id' => $m->id,
                    'title' => $m->title,
                    'author' => $m->author->name,
                    'where' => $m->subject->course->title.' › '.$m->subject->title,
                    'body' => $m->body,
                    'youtube_url' => $m->youtube_url,
                    'files' => $m->files->map(fn ($f) => ['name' => $f->original_name, 'kind' => $f->kind->value, 'url' => $this->files->url($f->r2_path)]),
                ]),
            'questions' => Question::where('status', $pending)->with('owner:id,name', 'options', 'difficultyLevel:id,name', 'group:id,title,passage')->oldest('updated_at')->limit(100)->get()
                ->map(fn (Question $q) => [
                    'id' => $q->id,
                    'author' => $q->owner->name,
                    'body' => RichText::forQuestion($q->body, $q->text_format, $this->files),
                    'text_format' => $q->text_format->value,
                    'image_url' => $this->files->url($q->image_path),
                    'passage' => RichText::forDisplay($q->group?->passage, $this->files),
                    'difficulty' => $q->difficultyLevel->name,
                    'scoring_mode' => $q->scoring_mode->label(),
                    'explanation' => RichText::forQuestion($q->explanation, $q->text_format, $this->files),
                    'options' => $q->options->map(fn ($o) => ['label' => $o->label, 'body' => RichText::forQuestion($o->body, $q->text_format, $this->files), 'score' => (float) $o->score, 'image_url' => $this->files->url($o->image_path)]),
                ]),
            'testSets' => TestSet::where('status', $pending)->with('owner:id,name', 'subtests', 'examCategory:id,name')->oldest('updated_at')->get()
                ->map(fn (TestSet $t) => [
                    'id' => $t->id,
                    'title' => $t->title,
                    'author' => $t->owner->name,
                    'type' => $t->type->label(),
                    'category' => $t->examCategory->name,
                    'minutes' => $t->durationMinutes(),
                    'subtests' => $t->subtests->pluck('name'),
                ]),
            'prices' => Product::where('price_status', PriceStatus::Menunggu)->whereNotNull('proposed_price')->with('creator:id,name')->get()
                ->map(fn (Product $p) => [
                    'id' => $p->id,
                    'title' => $p->title,
                    'author' => $p->creator->name,
                    'type' => $p->type->label(),
                    'price' => $p->price,
                    'proposed_price' => $p->proposed_price,
                ]),
        ]);
    }

    public function approve(Request $request, string $type, int $id): RedirectResponse
    {
        if ($type === 'price') {
            $this->approval->approvePrice($request->user(), Product::findOrFail($id));
        } else {
            $this->approval->approve($request->user(), $this->find($type, $id));
        }
        $this->toast('Disetujui.');

        return back();
    }

    public function reject(Request $request, string $type, int $id): RedirectResponse
    {
        $note = $request->validate(['note' => ['required', 'string', 'max:2000']], ['note.required' => 'Isi catatan penolakan.'])['note'];
        if ($type === 'price') {
            $this->approval->rejectPrice($request->user(), Product::findOrFail($id), $note);
        } else {
            $this->approval->reject($request->user(), $this->find($type, $id), $note);
        }
        $this->toast('Ditolak.');

        return back();
    }

    private function find(string $type, int $id): Material|Question|TestSet
    {
        return match ($type) {
            'material' => Material::findOrFail($id),
            'question' => Question::findOrFail($id),
            'test_set' => TestSet::findOrFail($id),
            default => abort(404),
        };
    }
}

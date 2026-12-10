<?php

namespace App\Http\Controllers\Teacher;

use App\Enums\AccessCategory;
use App\Enums\ContentStatus;
use App\Enums\SelectionMode;
use App\Enums\TestSetType;
use App\Enums\TimerMode;
use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\DifficultyLevel;
use App\Models\ExamCategory;
use App\Models\Material;
use App\Models\Question;
use App\Models\Subject;
use App\Models\TestSet;
use App\Services\ApprovalService;
use App\Support\ContentEditing;
use App\Support\RichText;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class TestSetController extends Controller
{
    public function __construct(private ApprovalService $approval) {}

    public function index(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('teacher/TestSets', [
            'testSets' => TestSet::query()
                ->with('examCategory', 'owner:id,name', 'accessCategories')
                ->withCount('subtests', 'attempts')
                ->when(! $user->isAdmin(), fn ($q) => $q->where('owner_id', $user->id))
                ->latest()->get()
                ->map(fn (TestSet $t) => [
                    'id' => $t->id,
                    'title' => $t->title,
                    'type_label' => $t->type->label(),
                    'category' => $t->examCategory->name,
                    'status' => $t->status->value,
                    'status_label' => $t->status->label(),
                    'review_note' => $t->review_note,
                    'owner' => $t->owner->name,
                    'subtests_count' => $t->subtests_count,
                    'attempts_count' => $t->attempts_count,
                    'access_categories' => $t->accessCategoryValues(),
                ]),
        ]);
    }

    public function create(Request $request): Response
    {
        return Inertia::render('teacher/TestSetForm', [...$this->formOptions($request), 'testSet' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $testSet = DB::transaction(function () use ($request, $user) {
            $data = $this->validated($request);
            $testSet = TestSet::create([...$data['attributes'], 'owner_id' => $user->id, 'status' => $this->approval->initialStatus($user)]);
            $this->syncSubtests($testSet, $data['subtests']);
            if ($user->isAdmin()) {
                $testSet->syncAccessCategories($data['access_categories']);
            }

            return $testSet;
        });
        $this->toast($user->isAdmin() ? 'Test set diterbitkan.' : 'Test set disimpan sebagai draf.');

        return redirect()->route('teacher.test-sets.edit', $testSet);
    }

    public function edit(Request $request, TestSet $testSet): Response
    {
        $this->authorize('update', $testSet);
        $testSet->load('subtests.questions:id', 'accessCategories');

        return Inertia::render('teacher/TestSetForm', [
            ...$this->formOptions($request, $testSet),
            'testSet' => [
                'id' => $testSet->id,
                'title' => $testSet->title,
                'description' => $testSet->description,
                'type' => $testSet->type->value,
                'exam_category_id' => $testSet->exam_category_id,
                'timer_mode' => $testSet->timer_mode->value,
                'total_minutes' => $testSet->total_minutes,
                'selection_mode' => $testSet->selection_mode->value,
                'max_attempts' => $testSet->max_attempts,
                'linkable' => $testSet->linkable_type ? $testSet->linkable_type.':'.$testSet->linkable_id : null,
                'status' => $testSet->status->value,
                'status_label' => $testSet->status->label(),
                'review_note' => $testSet->review_note,
                'access_categories' => $testSet->accessCategoryValues(),
                'subtests' => $testSet->subtests->map(fn ($s) => [
                    'id' => $s->id,
                    'name' => $s->name,
                    'minutes' => $s->minutes,
                    'question_count' => $s->question_count,
                    'difficulty_level_id' => $s->difficulty_level_id,
                    'question_ids' => $s->questions->pluck('id'),
                ]),
            ],
        ]);
    }

    public function update(Request $request, TestSet $testSet): RedirectResponse
    {
        $this->authorize('update', $testSet);
        DB::transaction(function () use ($request, $testSet) {
            $data = $this->validated($request);
            $testSet->update([...$data['attributes'], 'status' => ContentEditing::statusAfterEdit($request->user(), $testSet->status)]);
            $this->syncSubtests($testSet, $data['subtests']);
            if ($request->user()->isAdmin()) {
                $testSet->syncAccessCategories($data['access_categories']);
            }
        });
        $this->toast('Test set disimpan.');

        return back();
    }

    public function destroy(TestSet $testSet): RedirectResponse
    {
        $this->authorize('delete', $testSet);
        if ($testSet->attempts()->exists()) {
            $this->toast('Test set sudah dikerjakan peserta dan tidak bisa dihapus.', 'error');

            return back();
        }
        $testSet->delete();
        $this->toast('Test set dihapus.');

        return redirect()->route('teacher.test-sets.index');
    }

    public function submit(TestSet $testSet): RedirectResponse
    {
        $this->authorize('update', $testSet);
        $this->approval->submit($testSet);
        $this->toast('Test set diajukan untuk terbit.');

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(Request $request, ?TestSet $testSet = null): array
    {
        $user = $request->user();
        $courses = $user->isAdmin() ? Course::with('subjects.materials')->get() : $user->taughtCourses()->with('subjects.materials')->get();
        $linkables = [];
        foreach ($courses as $c) {
            $linkables[] = ['value' => 'course:'.$c->id, 'label' => 'Kursus: '.$c->title];
            foreach ($c->subjects as $s) {
                $linkables[] = ['value' => 'subject:'.$s->id, 'label' => '— Subject: '.$s->title];
                foreach ($s->materials as $m) {
                    $linkables[] = ['value' => 'material:'.$m->id, 'label' => '—— Materi: '.$m->title];
                }
            }
        }

        $ownerId = $testSet->owner_id ?? $user->id;
        $ownerIsAdmin = $testSet ? $testSet->owner->isAdmin() : $user->isAdmin();

        return [
            'types' => TestSetType::options(),
            'timerModes' => TimerMode::options(),
            'selectionModes' => SelectionMode::options(),
            'categories' => ExamCategory::orderBy('sort_order')->get(['id', 'name']),
            'difficulties' => DifficultyLevel::orderBy('sort_order')->get(['id', 'name']),
            'accessCategories' => AccessCategory::options(),
            'linkables' => $linkables,
            'canSetAccess' => $user->isAdmin(),
            // BR-20: teachers use their own published questions; admin may use anyone's.
            'questionBank' => Question::query()
                ->where('status', ContentStatus::Terbit)
                ->when(! $ownerIsAdmin, fn ($q) => $q->where('owner_id', $ownerId))
                ->with('difficultyLevel:id,name', 'group:id,title')
                ->latest()->limit(1000)->get()
                ->map(fn ($q) => [
                    'id' => $q->id,
                    'body' => RichText::excerpt($q->body, $q->text_format, 140),
                    'text_format' => $q->text_format->value,
                    'difficulty' => $q->difficultyLevel->name,
                    'group' => $q->group?->title,
                ]),
        ];
    }

    /**
     * @return array{attributes: array<string, mixed>, subtests: array<int, array<string, mixed>>, access_categories: array<int, string>}
     */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'type' => ['required', Rule::enum(TestSetType::class)],
            'exam_category_id' => ['required', 'exists:exam_categories,id'],
            'timer_mode' => ['required', Rule::enum(TimerMode::class)],
            'total_minutes' => ['nullable', 'required_if:timer_mode,overall', 'integer', 'min:1', 'max:600'],
            'selection_mode' => ['required', Rule::enum(SelectionMode::class)],
            'max_attempts' => ['nullable', 'integer', 'min:1', 'max:100'],
            'linkable' => ['nullable', 'string', 'regex:/^(course|subject|material):\d+$/'],
            'access_categories' => ['array'],
            'access_categories.*' => [Rule::enum(AccessCategory::class)],
            'subtests' => ['required', 'array', 'min:1', 'max:20'],
            'subtests.*.id' => ['nullable', 'integer'],
            'subtests.*.name' => ['required', 'string', 'max:100'],
            'subtests.*.minutes' => ['nullable', 'required_if:timer_mode,per_subtest', 'integer', 'min:1', 'max:600'],
            'subtests.*.question_count' => ['nullable', 'required_if:selection_mode,random', 'integer', 'min:1', 'max:500'],
            'subtests.*.difficulty_level_id' => ['nullable', 'exists:difficulty_levels,id'],
            'subtests.*.question_ids' => ['array'],
            'subtests.*.question_ids.*' => ['integer', 'exists:questions,id'],
        ], [
            'total_minutes.required_if' => 'Isi durasi total untuk timer keseluruhan.',
            'subtests.*.minutes.required_if' => 'Isi durasi setiap subtes untuk timer per subtes.',
            'subtests.*.question_count.required_if' => 'Isi jumlah soal setiap subtes untuk pemilihan acak.',
        ]);

        [$linkType, $linkId] = isset($data['linkable']) ? explode(':', $data['linkable']) : [null, null];
        if ($linkType) {
            $model = match ($linkType) {
                'course' => Course::find($linkId),
                'subject' => Subject::find($linkId)?->course,
                'material' => Material::find($linkId)?->subject?->course,
                default => null,
            };
            if (! $model || ! $request->user()->can('teach', $model)) {
                throw ValidationException::withMessages(['linkable' => 'Tautan hanya ke kursus yang Anda ampu.']);
            }
        }

        if ($data['selection_mode'] === SelectionMode::FixedShuffled->value) {
            $user = $request->user();
            foreach ($data['subtests'] as $i => $s) {
                $ids = $s['question_ids'] ?? [];
                if (! $ids) {
                    throw ValidationException::withMessages(["subtests.$i.question_ids" => 'Pilih soal untuk subtes '.$s['name'].'.']);
                }
                if (! $user->isAdmin() && Question::whereIn('id', $ids)->where('owner_id', '!=', $user->id)->exists()) {
                    throw ValidationException::withMessages(["subtests.$i.question_ids" => 'Hanya soal dari bank soal Anda sendiri.']);
                }
            }
        }

        return [
            'attributes' => [
                'title' => $data['title'],
                'description' => ContentEditing::clean($data['description'] ?? null),
                'type' => $data['type'],
                'exam_category_id' => $data['exam_category_id'],
                'timer_mode' => $data['timer_mode'],
                'total_minutes' => $data['timer_mode'] === 'overall' ? $data['total_minutes'] : null,
                'selection_mode' => $data['selection_mode'],
                'max_attempts' => $data['max_attempts'] ?? null,
                'linkable_type' => $linkType,
                'linkable_id' => $linkId,
            ],
            'subtests' => $data['subtests'],
            'access_categories' => $data['access_categories'] ?? [],
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $subtests
     */
    private function syncSubtests(TestSet $testSet, array $subtests): void
    {
        $keep = [];
        foreach (array_values($subtests) as $i => $s) {
            $attrs = [
                'name' => $s['name'],
                'sort_order' => $i,
                'minutes' => $testSet->timer_mode === TimerMode::PerSubtest ? $s['minutes'] : null,
                'question_count' => $testSet->selection_mode === SelectionMode::Random ? $s['question_count'] : null,
                'difficulty_level_id' => $s['difficulty_level_id'] ?? null,
            ];
            $subtest = ! empty($s['id']) ? $testSet->subtests()->whereKey($s['id'])->first() : null;
            $subtest ? $subtest->update($attrs) : $subtest = $testSet->subtests()->create($attrs);

            $pivot = [];
            if ($testSet->selection_mode === SelectionMode::FixedShuffled) {
                foreach (array_values(array_unique($s['question_ids'] ?? [])) as $order => $qid) {
                    $pivot[$qid] = ['sort_order' => $order];
                }
            }
            $subtest->questions()->sync($pivot);
            $keep[] = $subtest->id;
        }
        $testSet->subtests()->whereNotIn('id', $keep)->delete();
    }
}

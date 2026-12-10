<?php

namespace App\Http\Controllers\Teacher;

use App\Enums\ContentStatus;
use App\Enums\ScoringMode;
use App\Enums\TextFormat;
use App\Http\Controllers\Controller;
use App\Imports\QuestionsImport;
use App\Models\AttemptQuestion;
use App\Models\DifficultyLevel;
use App\Models\ExamCategory;
use App\Models\Question;
use App\Models\QuestionGroup;
use App\Services\ApprovalService;
use App\Services\FileService;
use App\Support\ContentEditing;
use App\Support\QuestionTemplate;
use App\Support\RichText;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class QuestionController extends Controller
{
    public function __construct(private ApprovalService $approval, private FileService $files) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $questions = Question::query()
            ->with('difficultyLevel', 'owner:id,name', 'group:id,title')
            ->when(! $user->isAdmin(), fn ($q) => $q->where('owner_id', $user->id))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('kesulitan'), fn ($q) => $q->where('difficulty_level_id', $request->integer('kesulitan')))
            ->when($request->filled('q'), fn ($q) => $q->where('body', 'like', '%'.str_replace(['%', '_'], ['%', '_'], (string) $request->string('q')).'%'))
            ->latest()
            ->paginate(25)->withQueryString()
            ->through(fn (Question $q) => [
                'id' => $q->id,
                'body' => RichText::excerpt($q->body, $q->text_format, 160),
                'text_format' => $q->text_format->value,
                'difficulty' => $q->difficultyLevel->name,
                'scoring_mode' => $q->scoring_mode->label(),
                'status' => $q->status->value,
                'status_label' => $q->status->label(),
                'owner' => $q->owner->name,
                'group' => $q->group?->title,
                'review_note' => $q->review_note,
            ]);

        return Inertia::render('teacher/Questions', [
            'questions' => $questions,
            'filters' => $request->only('status', 'kesulitan', 'q'),
            'difficulties' => DifficultyLevel::orderBy('sort_order')->get(['id', 'name']),
            'statuses' => ContentStatus::options(),
        ]);
    }

    public function create(Request $request): Response
    {
        return Inertia::render('teacher/QuestionForm', [...$this->formOptions($request), 'question' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $question = DB::transaction(function () use ($request, $user) {
            $data = $this->validated($request, null);
            $question = Question::create([
                ...$data['question'],
                'owner_id' => $user->id,
                'status' => $this->approval->initialStatus($user),
            ]);
            $this->syncOptions($request, $question, $data['options']);
            $this->storeImages($request, $question);

            return $question;
        });
        $this->toast('Soal disimpan.');

        return $request->boolean('again')
            ? redirect()->route('teacher.questions.create', ['group' => $question->question_group_id])
            : redirect()->route('teacher.questions.edit', $question);
    }

    public function edit(Request $request, Question $question): Response
    {
        $this->authorize('update', $question);
        $question->load('options');

        return Inertia::render('teacher/QuestionForm', [
            ...$this->formOptions($request),
            'question' => [
                'id' => $question->id,
                'body' => RichText::forQuestion($question->body, $question->text_format, $this->files),
                'text_format' => $question->text_format->value,
                'image_url' => $this->files->url($question->image_path),
                'question_group_id' => $question->question_group_id,
                'exam_category_id' => $question->exam_category_id,
                'difficulty_level_id' => $question->difficulty_level_id,
                'scoring_mode' => $question->scoring_mode->value,
                'explanation' => RichText::forQuestion($question->explanation, $question->text_format, $this->files),
                'explanation_image_url' => $this->files->url($question->explanation_image),
                'explanation_video_url' => $question->explanation_video_url,
                'status' => $question->status->value,
                'status_label' => $question->status->label(),
                'review_note' => $question->review_note,
                'options' => $question->options->map(fn ($o) => [
                    'id' => $o->id,
                    'body' => RichText::forQuestion($o->body, $question->text_format, $this->files),
                    'score' => (float) $o->score,
                    'image_url' => $this->files->url($o->image_path),
                ]),
            ],
        ]);
    }

    public function update(Request $request, Question $question): RedirectResponse
    {
        $this->authorize('update', $question);
        DB::transaction(function () use ($request, $question) {
            $data = $this->validated($request, $question);
            $question->update([
                ...$data['question'],
                'status' => ContentEditing::statusAfterEdit($request->user(), $question->status),
            ]);
            $this->syncOptions($request, $question, $data['options']);
            $this->storeImages($request, $question);
        });
        $this->toast('Soal disimpan.');

        return back();
    }

    public function destroy(Question $question): RedirectResponse
    {
        $this->authorize('delete', $question);
        if ($question->hasMany(AttemptQuestion::class)->exists()) {
            $this->toast('Soal sudah pernah dikerjakan peserta dan tidak bisa dihapus.', 'error');

            return back();
        }
        $question->delete();
        $this->toast('Soal dihapus.');

        return redirect()->route('teacher.questions.index');
    }

    public function submit(Question $question): RedirectResponse
    {
        $this->authorize('update', $question);
        $this->approval->submit($question);
        $this->toast('Soal diajukan untuk terbit.');

        return back();
    }

    /** Submit all of the teacher's drafts at once. */
    public function submitAll(Request $request): RedirectResponse
    {
        $count = Question::query()->where('owner_id', $request->user()->id)
            ->whereIn('status', [ContentStatus::Draf, ContentStatus::Ditolak])
            ->update(['status' => ContentStatus::Menunggu]);
        $this->toast($count.' soal diajukan untuk terbit.');

        return back();
    }

    public function storeGroup(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'passage' => ['nullable', 'string', 'max:50000'],
            'image' => ['nullable', 'image', 'mimes:'.FileService::IMAGE_MIMES, 'max:'.FileService::MAX_KB],
        ]);
        $group = QuestionGroup::create([
            'owner_id' => $request->user()->id,
            'title' => $data['title'],
            'passage' => RichText::sanitize($data['passage'] ?? null),
            'image_path' => $request->hasFile('image') ? $this->files->store($request->file('image'), 'questions') : null,
        ]);
        $this->toast('Bacaan dibuat. Sekarang tambahkan soal di dalamnya.');

        return redirect()->route('teacher.questions.create', ['group' => $group->id]);
    }

    /** Image pasted or dropped into the rich text editor. */
    public function uploadImage(Request $request): JsonResponse
    {
        $request->validate(
            ['image' => ['required', 'image', 'mimes:'.FileService::IMAGE_MIMES, 'max:'.FileService::MAX_KB]],
            ['image.max' => 'Ukuran gambar maksimal 2 MB.', 'image.mimes' => 'Gambar harus JPG, PNG, atau WebP.'],
        );
        $path = $this->files->store($request->file('image'), RichText::IMAGE_DIRECTORY);

        return response()->json(['file' => $path, 'url' => $this->files->url($path, 60)]);
    }

    public function template(): BinaryFileResponse
    {
        return Excel::download(new QuestionTemplate, 'template-import-soal.xlsx');
    }

    public function import(Request $request): RedirectResponse
    {
        $request->validate(['file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:'.FileService::MAX_KB]]);
        $import = new QuestionsImport($request->user(), $this->approval->initialStatus($request->user()));
        Excel::import($import, $request->file('file'));

        if ($import->errors) {
            $this->toast($import->imported.' soal diimport. '.count($import->errors).' baris gagal: '.implode('; ', array_slice($import->errors, 0, 5)), 'warning');
        } else {
            $this->toast($import->imported.' soal diimport. Unggah gambar lewat halaman edit soal bila perlu.');
        }

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(Request $request): array
    {
        $user = $request->user();

        return [
            'difficulties' => DifficultyLevel::orderBy('sort_order')->get(['id', 'name']),
            'categories' => ExamCategory::orderBy('sort_order')->get(['id', 'name']),
            'groups' => QuestionGroup::query()->when(! $user->isAdmin(), fn ($q) => $q->where('owner_id', $user->id))->latest()->get(['id', 'title']),
            'scoringModes' => ScoringMode::options(),
            'defaultGroupId' => $request->integer('group') ?: null,
        ];
    }

    /**
     * @return array{question: array<string, mixed>, options: array<int, array<string, mixed>>}
     */
    private function validated(Request $request, ?Question $question): array
    {
        $user = $request->user();
        $data = $request->validate([
            'text_format' => ['required', Rule::enum(TextFormat::class)],
            'body' => ['nullable', 'string', 'max:100000'],
            'image' => ['nullable', 'image', 'mimes:'.FileService::IMAGE_MIMES, 'max:'.FileService::MAX_KB],
            'question_group_id' => ['nullable', Rule::exists('question_groups', 'id')->where(fn ($q) => $user->isAdmin() ? $q : $q->where('owner_id', $user->id))],
            'exam_category_id' => ['nullable', 'exists:exam_categories,id'],
            'difficulty_level_id' => ['required', 'exists:difficulty_levels,id'],
            'scoring_mode' => ['required', Rule::enum(ScoringMode::class)],
            'explanation' => ['nullable', 'string', 'max:100000'],
            'explanation_image' => ['nullable', 'image', 'mimes:'.FileService::IMAGE_MIMES, 'max:'.FileService::MAX_KB],
            'explanation_video_url' => ['nullable', 'url', 'regex:~(youtube\.com|youtu\.be|tiktok\.com|instagram\.com|facebook\.com|fb\.watch)~i'],
            'options' => ['required', 'array', 'min:2', 'max:10'], // BR-25: default 5, can change per question
            'options.*.id' => ['nullable', 'integer'],
            'options.*.body' => ['nullable', 'string', 'max:20000'],
            'options.*.score' => ['required', 'numeric', 'min:0', 'max:1000'],
            'options.*.image' => ['nullable', 'image', 'mimes:'.FileService::IMAGE_MIMES, 'max:'.FileService::MAX_KB],
        ], [
            'explanation_video_url.regex' => 'Link video harus dari YouTube, TikTok, Instagram, atau Facebook.',
            'options.min' => 'Minimal 2 pilihan jawaban.',
        ]);

        $format = TextFormat::from($data['text_format']);
        $body = RichText::clean($data['body'] ?? null, $format);
        if ($body === null && ! $request->hasFile('image') && ! $question?->image_path) {
            throw ValidationException::withMessages(['body' => 'Isi teks soal atau unggah gambar soal.']);
        }

        $scores = array_map(fn ($o) => (float) $o['score'], $data['options']);
        if ($data['scoring_mode'] === ScoringMode::SingleKey->value
            && count(array_filter($scores, fn ($s) => $s > 0)) !== 1) {
            throw ValidationException::withMessages(['options' => 'Mode satu kunci: tepat satu pilihan harus memiliki bobot lebih dari 0.']);
        }
        if ($scores === [] || max($scores) <= 0) {
            throw ValidationException::withMessages(['options' => 'Minimal satu pilihan harus memiliki skor.']);
        }

        return [
            'question' => [
                'body' => $body,
                'text_format' => $format,
                'question_group_id' => $data['question_group_id'] ?? null,
                'exam_category_id' => $data['exam_category_id'] ?? null,
                'difficulty_level_id' => $data['difficulty_level_id'],
                'scoring_mode' => $data['scoring_mode'],
                'explanation' => RichText::clean($data['explanation'] ?? null, $format),
                'explanation_video_url' => $data['explanation_video_url'] ?? null,
            ],
            'options' => array_map(fn (array $o) => [...$o, 'body' => RichText::clean($o['body'] ?? null, $format)], $data['options']),
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $options
     */
    private function syncOptions(Request $request, Question $question, array $options): void
    {
        $keep = [];
        $i = 0;
        foreach ($options as $key => $o) {
            $attrs = [
                'label' => mb_chr(65 + $i),
                'body' => $o['body'],
                'score' => $o['score'],
                'sort_order' => $i,
            ];
            $i++;
            $option = ! empty($o['id']) ? $question->options()->whereKey($o['id'])->first() : null;
            $option ? $option->update($attrs) : $option = $question->options()->create($attrs);

            if ($request->hasFile("options.$key.image")) {
                $option->update(['image_path' => $this->files->store($request->file("options.$key.image"), 'questions')]);
            }
            $keep[] = $option->id;
        }
        $question->options()->whereNotIn('id', $keep)->delete();
    }

    private function storeImages(Request $request, Question $question): void
    {
        if ($request->hasFile('image')) {
            $question->update(['image_path' => $this->files->store($request->file('image'), 'questions')]);
        }
        if ($request->hasFile('explanation_image')) {
            $question->update(['explanation_image' => $this->files->store($request->file('explanation_image'), 'questions')]);
        }
    }
}

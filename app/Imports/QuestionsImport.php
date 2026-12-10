<?php

namespace App\Imports;

use App\Enums\ContentStatus;
use App\Enums\ScoringMode;
use App\Enums\TextFormat;
use App\Models\DifficultyLevel;
use App\Models\ExamCategory;
use App\Models\Question;
use App\Models\QuestionGroup;
use App\Models\User;
use App\Support\ContentEditing;
use App\Support\RichText;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

/**
 * FR-TEST-07: bulk import from the Excel template (see App\Support\QuestionTemplate).
 * Images are uploaded afterwards from the question edit page.
 */
class QuestionsImport implements ToCollection, WithHeadingRow
{
    public int $imported = 0;

    /** @var array<int, string> */
    public array $errors = [];

    /** @var array<string, int> */
    private array $groups = [];

    public function __construct(private User $owner, private ContentStatus $status) {}

    public function collection(Collection $rows): void
    {
        $difficulties = DifficultyLevel::all()->keyBy(fn ($d) => mb_strtolower($d->name));
        $categories = ExamCategory::all()->keyBy(fn ($c) => mb_strtolower($c->name));
        $defaultDifficulty = DifficultyLevel::orderBy('sort_order')->first();

        foreach ($rows as $i => $row) {
            $line = $i + 2; // heading row is line 1
            $body = trim((string) ($row['soal'] ?? ''));
            if ($body === '') {
                continue;
            }

            $optionTexts = [];
            foreach (range('a', 'j') as $letter) {
                $text = trim((string) ($row['pilihan_'.$letter] ?? ''));
                if ($text !== '') {
                    $optionTexts[$letter] = $text;
                }
            }
            if (count($optionTexts) < 2) {
                $this->errors[] = "baris $line: minimal 2 pilihan";

                continue;
            }

            $mode = mb_strtolower(trim((string) ($row['mode'] ?? 'single_key'))) === 'per_option' ? ScoringMode::PerOption : ScoringMode::SingleKey;
            $scores = [];
            if ($mode === ScoringMode::SingleKey) {
                $key = mb_strtolower(trim((string) ($row['kunci'] ?? '')));
                if (! isset($optionTexts[$key])) {
                    $this->errors[] = "baris $line: kunci tidak valid";

                    continue;
                }
                $weight = is_numeric($row['bobot'] ?? null) ? (float) $row['bobot'] : 1.0;
                foreach ($optionTexts as $letter => $_) {
                    $scores[$letter] = $letter === $key ? $weight : 0.0;
                }
            } else {
                foreach ($optionTexts as $letter => $_) {
                    $scores[$letter] = max(0.0, (float) ($row['skor_'.$letter] ?? 0));
                }
                if ($scores === [] || max($scores) <= 0) {
                    $this->errors[] = "baris $line: skor per pilihan kosong";

                    continue;
                }
            }

            $difficulty = $difficulties->get(mb_strtolower(trim((string) ($row['kesulitan'] ?? '')))) ?? $defaultDifficulty;
            if ($difficulty === null) {
                $this->errors[] = "baris $line: label kesulitan belum diatur admin";

                continue;
            }

            DB::transaction(function () use ($row, $body, $optionTexts, $scores, $mode, $difficulty, $categories) {
                $question = Question::create([
                    'owner_id' => $this->owner->id,
                    'question_group_id' => $this->groupId($row),
                    'exam_category_id' => $categories->get(mb_strtolower(trim((string) ($row['kategori'] ?? ''))))?->id,
                    'body' => ContentEditing::mathText($body),
                    'difficulty_level_id' => $difficulty->id,
                    'scoring_mode' => $mode,
                    // Sel Excel berisi teks biasa (+ rumus LaTeX), jadi format LaTeX.
                    'text_format' => TextFormat::Latex,
                    'explanation' => ContentEditing::mathText((string) ($row['pembahasan'] ?? '')),
                    'explanation_video_url' => trim((string) ($row['video_pembahasan'] ?? '')) ?: null,
                    'status' => $this->status,
                ]);
                $i = 0;
                foreach ($optionTexts as $letter => $text) {
                    $question->options()->create([
                        'label' => mb_chr(65 + $i),
                        'body' => ContentEditing::mathText($text),
                        'score' => $scores[$letter] ?? 0.0,
                        'sort_order' => $i++,
                    ]);
                }
            });
            $this->imported++;
        }
    }

    /**
     * @param  Collection<string, mixed>  $row
     */
    private function groupId(Collection $row): ?int
    {
        $title = trim((string) ($row['kelompok'] ?? ''));
        if ($title === '') {
            return null;
        }
        if (! isset($this->groups[$title])) {
            $this->groups[$title] = QuestionGroup::create([
                'owner_id' => $this->owner->id,
                'title' => $title,
                'passage' => RichText::fromPlain((string) ($row['bacaan'] ?? '')),
            ])->id;
        }

        return $this->groups[$title];
    }
}

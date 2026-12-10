<?php

use App\Models\DifficultyLevel;
use App\Models\ExamCategory;
use App\Models\Question;
use App\Support\QuestionTemplate;
use Illuminate\Http\UploadedFile;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;

test('template Excel berisi rumus bisa diimpor tanpa rumus rusak', function () {
    foreach (['mudah', 'sedang', 'sulit'] as $i => $name) {
        DifficultyLevel::firstOrCreate(['name' => $name], ['sort_order' => $i]);
    }
    foreach (['CPNS', 'SNBT'] as $name) {
        ExamCategory::factory()->create(['name' => $name]);
    }
    $teacher = teacher();
    $file = UploadedFile::fake()->createWithContent('soal.xlsx', Excel::raw(new QuestionTemplate, ExcelFormat::XLSX));

    $this->actingAs($teacher)->post(route('teacher.questions.import'), ['file' => $file])->assertRedirect();

    $q = Question::with('options')->where('owner_id', $teacher->id)->where('body', 'like', 'Nilai dari%')->firstOrFail();
    expect($q->body)->toBe('Nilai dari $\frac{1}{2} + \frac{3}{4}$ adalah ...')
        ->and($q->explanation)->toBe('Samakan penyebut: $\frac{2}{4} + \frac{3}{4} = \frac{5}{4}$.')
        ->and($q->options->pluck('body')->all())->toContain('$\frac{5}{4}$')
        ->and((float) $q->options->firstWhere('label', 'B')->score)->toBe(5.0)
        ->and(Question::where('owner_id', $teacher->id)->count())->toBe(4);
});

test('guru menyimpan soal berisi rumus LaTeX tanpa teks terpotong', function () {
    $teacher = teacher();

    $this->actingAs($teacher)->post(route('teacher.questions.store'), [
        'body' => 'Jika $a<b$ dan $b<c$, maka $$\frac{a}{c} < 1$$',
        'difficulty_level_id' => difficulty()->id,
        'scoring_mode' => 'single_key',
        'text_format' => 'latex',
        'explanation' => 'Karena $a<c$ dan $c>0$.',
        'options' => [
            ['body' => '$x<1$', 'score' => 5],
            ['body' => '$x \ge 1$', 'score' => 0],
        ],
    ])->assertSessionHasNoErrors()->assertRedirect();

    $q = Question::with('options')->latest('id')->firstOrFail();
    expect($q->body)->toBe('Jika $a<b$ dan $b<c$, maka $$\frac{a}{c} < 1$$')
        ->and($q->explanation)->toBe('Karena $a<c$ dan $c>0$.')
        ->and($q->options->pluck('body')->all())->toBe(['$x<1$', '$x \ge 1$']);
});

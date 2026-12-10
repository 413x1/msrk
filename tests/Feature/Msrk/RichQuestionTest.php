<?php

use App\Enums\TextFormat;
use App\Models\Question;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(fn () => Storage::fake(config('msrk.files_disk')));

test('guru menempel gambar ke editor: gambar tersimpan di folder soal', function () {
    $response = $this->actingAs(teacher())
        ->post(route('teacher.questions.image'), ['image' => UploadedFile::fake()->image('tempel.png', 300, 200)])
        ->assertOk()
        ->assertJsonStructure(['file', 'url']);

    expect($response->json('file'))->toStartWith('questions/inline/');
    Storage::disk(config('msrk.files_disk'))->assertExists($response->json('file'));
});

test('unggah gambar editor menolak file bukan gambar dan peserta', function () {
    $this->actingAs(teacher())
        ->post(route('teacher.questions.image'), ['image' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf')])
        ->assertSessionHasErrors('image');

    $this->actingAs(User::factory()->create())
        ->post(route('teacher.questions.image'), ['image' => UploadedFile::fake()->image('a.png')])
        ->assertForbidden();
});

test('soal editor biasa disimpan sebagai HTML bersih beserta gambar tempelan', function () {
    $teacher = teacher();
    $file = $this->actingAs($teacher)
        ->post(route('teacher.questions.image'), ['image' => UploadedFile::fake()->image('a.png')])
        ->json('file');

    $this->actingAs($teacher)->post(route('teacher.questions.store'), [
        'text_format' => 'rich',
        'body' => '<p>Perhatikan <strong>gambar</strong> berikut:</p><p><img src="https://signed.test/x" data-file="'.$file.'"></p><script>alert(1)</script>',
        'difficulty_level_id' => difficulty()->id,
        'scoring_mode' => 'single_key',
        'explanation' => '<p>Karena H<sub>2</sub>O adalah air.</p>',
        'options' => [
            ['body' => '<p><em>Benar</em></p>', 'score' => 5],
            ['body' => '<p>Salah</p>', 'score' => 0],
        ],
    ])->assertSessionHasNoErrors()->assertRedirect();

    $q = Question::with('options')->latest('id')->firstOrFail();
    expect($q->text_format)->toBe(TextFormat::Rich)
        ->and($q->body)->toBe('<p>Perhatikan <strong>gambar</strong> berikut:</p><p><img data-file="'.$file.'" /></p>')
        ->and($q->explanation)->toBe('<p>Karena H<sub>2</sub>O adalah air.</p>')
        ->and($q->options->first()->body)->toBe('<p><em>Benar</em></p>');

    // Halaman edit mengirim gambar dengan URL bertanda tangan.
    $this->actingAs($teacher)->get(route('teacher.questions.edit', $q))
        ->assertInertia(fn ($page) => $page
            ->where('question.text_format', 'rich')
            ->where('question.body', fn (string $body) => str_contains($body, '<img src="') && str_contains($body, 'data-file="'.$file.'"')));
});

test('soal editor biasa yang kosong ditolak', function () {
    $this->actingAs(teacher())->post(route('teacher.questions.store'), [
        'text_format' => 'rich',
        'body' => '<p></p><p>  </p>',
        'difficulty_level_id' => difficulty()->id,
        'scoring_mode' => 'single_key',
        'options' => [['body' => 'a', 'score' => 1], ['body' => 'b', 'score' => 0]],
    ])->assertSessionHasErrors(['body' => 'Isi teks soal atau unggah gambar soal.']);
});

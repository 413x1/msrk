<?php

use App\Support\RichText;

const INLINE_IMG = 'questions/inline/123e4567-e89b-12d3-a456-426614174000.png';

test('format dasar dipertahankan, skrip dan atribut berbahaya dibuang', function () {
    $html = '<p onclick="x()">Nilai <strong>x</strong> dan H<sub>2</sub>O, 10<sup>3</sup></p>'
        .'<script>alert(1)</script><iframe src="https://evil.test"></iframe>'
        .'<ul><li><em>satu</em></li></ul><a href="javascript:alert(1)">klik</a>';

    $clean = RichText::sanitize($html);

    expect($clean)
        ->toContain('<p>Nilai <strong>x</strong> dan H<sub>2</sub>O, 10<sup>3</sup></p>')
        ->toContain('<ul><li><em>satu</em></li></ul>')
        ->not->toContain('script')
        ->not->toContain('iframe')
        ->not->toContain('onclick')
        ->not->toContain('javascript');
});

test('gambar hanya disimpan jika menunjuk folder gambar soal', function () {
    $clean = RichText::sanitize(
        '<p>a</p><img src="https://x.test/a.png" data-file="'.INLINE_IMG.'">'
        .'<img src="https://evil.test/b.png"><img data-file="../.env"><img data-file="materials/x.png">'
    );

    expect($clean)->toBe('<p>a</p><img data-file="'.INLINE_IMG.'" />');
});

test('isi kosong menjadi null, gambar saja tetap disimpan', function () {
    expect(RichText::sanitize('<p></p><p>   </p>'))->toBeNull()
        ->and(RichText::sanitize(null))->toBeNull()
        ->and(RichText::sanitize('<p><img data-file="'.INLINE_IMG.'"></p>'))->not->toBeNull();
});

test('rumus dengan tanda < tetap utuh sebagai teks', function () {
    $clean = RichText::sanitize('<p>Jika $a&lt;b$ maka benar</p>');

    expect(RichText::toText($clean))->toBe('Jika $a<b$ maka benar');
});

test('teks biasa dari Excel menjadi paragraf aman', function () {
    expect(RichText::fromPlain("Baris <b>1</b>\nbaris 2\n\nParagraf 2"))
        ->toBe('<p>Baris &lt;b&gt;1&lt;/b&gt;<br>'."\n".'baris 2</p><p>Paragraf 2</p>');
});

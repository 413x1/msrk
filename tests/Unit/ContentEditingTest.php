<?php

use App\Support\ContentEditing;

test('teks soal LaTeX disimpan utuh, termasuk tanda <', function () {
    expect(ContentEditing::mathText('  Jika $a<b$ dan $c>d$, maka \frac{1}{2}  '))
        ->toBe('Jika $a<b$ dan $c>d$, maka \frac{1}{2}');
});

test('teks soal kosong menjadi null dan karakter kontrol dibuang', function () {
    expect(ContentEditing::mathText('   '))->toBeNull()
        ->and(ContentEditing::mathText(null))->toBeNull()
        ->and(ContentEditing::mathText("x\x07y"))->toBe('xy');
});

test('cuplikan tidak memotong rumus di tengah', function (string $text, int $width, string $expected) {
    expect(ContentEditing::mathExcerpt($text, $width))->toBe($expected);
})->with([
    'rumus inline terpotong' => ['Hitung $\frac{1}{2} + \frac{3}{4}$ lalu kalikan', 12, 'Hitung…'],
    'rumus sebelum titik potong utuh' => ['Diketahui $x = 3$ dan $y = 4$, maka', 25, 'Diketahui $x = 3$ dan…'],
    'dolar biasa diabaikan' => ['Harga \$5 dan $a<b$ benar', 22, 'Harga \$5 dan $a<b$ be…'],
    'kurung LaTeX' => ['Nilai \(x^2 + y^2\) adalah', 10, 'Nilai…'],
    'rumus blok' => ['$$\int_0^1 x\,dx$$ selesai panjang', 12, '…'],
    'tanpa rumus' => ['Teks biasa tanpa rumus sama sekali', 10, 'Teks biasa…'],
    'teks pendek tidak diubah' => ['$x$', 10, '$x$'],
]);

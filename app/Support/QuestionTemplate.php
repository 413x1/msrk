<?php

namespace App\Support;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

/**
 * Excel template for question import. Format is a proposal (open question in DECISIONS.md).
 */
class QuestionTemplate implements FromArray, ShouldAutoSize, WithHeadings
{
    /**
     * @return array<int, string>
     */
    public function headings(): array
    {
        return [
            'soal', 'pilihan_a', 'pilihan_b', 'pilihan_c', 'pilihan_d', 'pilihan_e',
            'mode', 'kunci', 'bobot', 'skor_a', 'skor_b', 'skor_c', 'skor_d', 'skor_e',
            'kesulitan', 'kategori', 'pembahasan', 'video_pembahasan', 'kelompok', 'bacaan',
        ];
    }

    /**
     * @return array<int, array<int, string|int>>
     */
    public function array(): array
    {
        return [
            ['Ibu kota Indonesia adalah ...', 'Bandung', 'Jakarta', 'Surabaya', 'Medan', 'Makassar', 'single_key', 'B', 5, '', '', '', '', '', 'mudah', 'CPNS', 'Jakarta adalah ibu kota.', '', '', ''],
            ['Rekan kerja Anda membuat kesalahan. Sikap Anda ...', 'Membiarkan', 'Melapor ke atasan', 'Menegur dengan sopan', 'Membantu memperbaiki', 'Menyalahkan', 'per_option', '', '', 1, 3, 4, 5, 2, 'sedang', 'CPNS', '', '', '', ''],
            // Rumus LaTeX ditulis di antara $...$ (dalam baris) atau $$...$$ (baris sendiri).
            ['Nilai dari $\frac{1}{2} + \frac{3}{4}$ adalah ...', '$\frac{4}{6}$', '$\frac{5}{4}$', '$1$', '$\frac{3}{8}$', '$\frac{1}{4}$', 'single_key', 'B', 5, '', '', '', '', '', 'mudah', 'SNBT', 'Samakan penyebut: $\frac{2}{4} + \frac{3}{4} = \frac{5}{4}$.', '', '', ''],
            ['Gagasan utama paragraf adalah ...', 'Opsi A', 'Opsi B', 'Opsi C', 'Opsi D', 'Opsi E', 'single_key', 'C', 1, '', '', '', '', '', 'sulit', 'SNBT', '', '', 'Bacaan 1', 'Teks bacaan bersama untuk beberapa soal.'],
        ];
    }
}

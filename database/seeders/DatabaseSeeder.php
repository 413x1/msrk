<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\BankAccount;
use App\Models\Course;
use App\Models\DifficultyLevel;
use App\Models\ExamCategory;
use App\Models\Material;
use App\Models\Product;
use App\Models\Question;
use App\Models\TestSet;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Demo data (TESTING_STRATEGY): 1 admin, 2 guru, 10 peserta, 1 kategori, 1 kursus, 1 test set.
 * All demo passwords: "password".
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(ReferenceDataSeeder::class);

        $admin = User::factory()->admin()->create([
            'name' => 'Admin MSRK', 'username' => 'admin', 'email' => 'admin@msrk.test',
        ]);
        $teacherA = User::factory()->create(['name' => 'Guru Satu', 'username' => 'guru1', 'email' => 'guru1@msrk.test']);
        $teacherB = User::factory()->create(['name' => 'Guru Dua', 'username' => 'guru2', 'email' => 'guru2@msrk.test']);
        $teacherA->grantRole(UserRole::Guru);
        $teacherB->grantRole(UserRole::Guru);
        User::factory()->create(['name' => 'Peserta Demo', 'username' => 'peserta', 'email' => 'peserta@msrk.test']);
        User::factory(9)->create();

        BankAccount::create(['bank_name' => 'BCA', 'account_number' => '1234567890', 'holder_name' => 'MSRK Edukasi', 'is_active' => true]);

        $cpns = ExamCategory::where('name', 'CPNS')->first();
        $mudah = DifficultyLevel::where('name', 'mudah')->first();

        $course = Course::create([
            'exam_category_id' => $cpns->id,
            'title' => 'Persiapan SKD CPNS',
            'description' => 'Materi TWK, TIU, dan TKP untuk Seleksi Kompetensi Dasar CPNS.',
            'is_sequential' => true,
            'status' => 'terbit',
        ]);
        $course->teachers()->sync([$teacherA->id, $teacherB->id]);
        $course->syncAccessCategories(['gratis']);

        foreach (['TWK' => 'Tes Wawasan Kebangsaan', 'TIU' => 'Tes Intelegensia Umum', 'TKP' => 'Tes Karakteristik Pribadi'] as $i => $title) {
            $subject = $course->subjects()->create(['title' => "$i: $title", 'sort_order' => array_search($i, ['TWK', 'TIU', 'TKP'])]);
            foreach ([1, 2] as $n) {
                Material::create([
                    'subject_id' => $subject->id,
                    'author_id' => $n === 1 ? $teacherA->id : $teacherB->id,
                    'title' => "Pengantar $i bagian $n",
                    'body' => "Ringkasan materi $title bagian $n.\n\nPelajari konsep dasarnya, lalu kerjakan latihan di akhir subject.",
                    'youtube_url' => null,
                    'sort_order' => $n,
                    'status' => 'terbit',
                ]);
            }
        }

        $testSet = TestSet::create([
            'owner_id' => $admin->id,
            'exam_category_id' => $cpns->id,
            'type' => 'tryout',
            'title' => 'Tryout SKD CPNS #1',
            'description' => 'Simulasi SKD dengan tiga subtes.',
            'timer_mode' => 'overall',
            'total_minutes' => 30,
            'selection_mode' => 'fixed_shuffled',
            'max_attempts' => 3,
            'linkable_type' => 'course',
            'linkable_id' => $course->id,
            'status' => 'terbit',
        ]);

        foreach (['TWK', 'TIU', 'TKP'] as $order => $name) {
            $subtest = $testSet->subtests()->create(['name' => $name, 'sort_order' => $order]);
            for ($n = 1; $n <= 5; $n++) {
                $question = Question::create([
                    'owner_id' => $teacherA->id,
                    'exam_category_id' => $cpns->id,
                    'body' => "Contoh soal $name nomor $n. Pilih jawaban yang paling tepat.",
                    'difficulty_level_id' => $mudah->id,
                    'scoring_mode' => $name === 'TKP' ? 'per_option' : 'single_key',
                    'explanation' => "Pembahasan soal $name nomor $n.",
                    'status' => 'terbit',
                ]);
                foreach (['A', 'B', 'C', 'D', 'E'] as $k => $label) {
                    $question->options()->create([
                        'label' => $label,
                        'body' => "Pilihan $label",
                        'score' => $name === 'TKP' ? $k + 1 : ($k === ($n % 5) ? 5 : 0),
                        'sort_order' => $k,
                    ]);
                }
                $subtest->questions()->attach($question->id, ['sort_order' => $n]);
            }
        }

        $product = Product::create([
            'type' => 'single', 'title' => 'Tryout SKD CPNS #1', 'description' => 'Akses tryout selama 1 bulan.',
            'price' => 25000, 'price_status' => 'disetujui', 'created_by' => $admin->id, 'is_active' => true,
        ]);
        $product->items()->create(['item_type' => 'test_set', 'item_id' => $testSet->id]);
        $testSet->syncAccessCategories(['satuan', 'bulanan']);

        Product::create([
            'type' => 'monthly', 'title' => 'Langganan Bulanan', 'description' => 'Semua konten langganan bulanan selama 1 bulan.',
            'price' => 99000, 'price_status' => 'disetujui', 'created_by' => $admin->id, 'is_active' => true,
        ]);
    }
}

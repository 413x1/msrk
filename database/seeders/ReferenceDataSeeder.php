<?php

namespace Database\Seeders;

use App\Models\DifficultyLevel;
use App\Models\ExamCategory;
use Illuminate\Database\Seeder;

/** Reference data needed in every environment (also production). */
class ReferenceDataSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['mudah', 'sedang', 'sulit'] as $i => $name) { // FR-TEST-05
            DifficultyLevel::firstOrCreate(['name' => $name], ['sort_order' => $i]);
        }
        foreach (['SNBT', 'CPNS', 'BUMN'] as $i => $name) {
            ExamCategory::firstOrCreate(['name' => $name], ['sort_order' => $i]);
        }
    }
}

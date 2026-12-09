<?php

namespace Database\Factories;

use App\Models\ExamCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ExamCategory> */
class ExamCategoryFactory extends Factory
{
    public function definition(): array
    {
        return ['name' => fake()->randomElement(['SNBT', 'CPNS', 'BUMN']), 'description' => null, 'sort_order' => 0];
    }
}

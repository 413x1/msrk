<?php

namespace Database\Factories;

use App\Models\ExamCategory;
use App\Models\TestSet;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<TestSet> */
class TestSetFactory extends Factory
{
    public function definition(): array
    {
        return [
            'owner_id' => User::factory()->admin(),
            'exam_category_id' => ExamCategory::factory(),
            'type' => 'tryout',
            'title' => 'Tryout '.fake()->word().' '.fake()->word(),
            'timer_mode' => 'overall',
            'total_minutes' => 60,
            'selection_mode' => 'fixed_shuffled',
            'status' => 'terbit',
        ];
    }

    /** @param array<int, string> $categories */
    public function withAccess(array $categories): static
    {
        return $this->afterCreating(fn (TestSet $t) => $t->syncAccessCategories($categories));
    }
}

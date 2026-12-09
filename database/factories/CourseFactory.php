<?php

namespace Database\Factories;

use App\Models\Course;
use App\Models\ExamCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Course> */
class CourseFactory extends Factory
{
    public function definition(): array
    {
        return [
            'exam_category_id' => ExamCategory::factory(),
            'title' => 'Kursus '.fake()->word().' '.fake()->word(),
            'description' => fake()->sentence(),
            'is_sequential' => false,
            'status' => 'terbit',
        ];
    }

    /** @param array<int, string> $categories */
    public function withAccess(array $categories): static
    {
        return $this->afterCreating(fn (Course $c) => $c->syncAccessCategories($categories));
    }
}

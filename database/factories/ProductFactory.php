<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Product> */
class ProductFactory extends Factory
{
    public function definition(): array
    {
        return [
            'type' => 'single',
            'title' => 'Paket '.fake()->word().' '.fake()->word(),
            'price' => 50000,
            'price_status' => 'disetujui',
            'created_by' => User::factory()->admin(),
            'is_active' => true,
        ];
    }
}

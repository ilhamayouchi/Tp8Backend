<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition(): array
    {
        return [
            'name' => fake()->word().' '.fake()->unique()->numberBetween(1000, 99999),
            'description' => fake()->sentence(),
            'price' => fake()->randomFloat(2, 10, 15000),
            'quantity' => fake()->numberBetween(0, 100),
            'category_id' => null,
        ];
    }
}

<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Category>
 */
class CategoryFactory extends Factory
{
    public function definition(): array
    {
        $colors = ['#4f46e5', '#0ea5e9', '#10b981', '#f59e0b', '#ef4444', '#ec4899', '#8b5cf6', '#14b8a6'];
        $icons = ['bi-tag', 'bi-cart', 'bi-cup-hot', 'bi-car-front', 'bi-house', 'bi-bag', 'bi-heart-pulse', 'bi-film'];

        return [
            'user_id' => User::factory(),
            'name' => fake()->unique()->words(2, true),
            'color' => fake()->randomElement($colors),
            'icon' => fake()->randomElement($icons),
            'is_default' => false,
        ];
    }

    public function defaultCategory(): static
    {
        return $this->state(fn () => [
            'user_id' => null,
            'is_default' => true,
        ]);
    }
}

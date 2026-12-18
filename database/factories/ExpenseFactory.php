<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Expense;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Expense>
 */
class ExpenseFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'category_id' => Category::factory(),
            'recurring_expense_id' => null,
            'amount' => fake()->randomFloat(2, 25, 15000),
            'date' => fake()->dateTimeBetween('-5 months', 'now')->format('Y-m-d'),
            'payment_method' => fake()->randomElement(array_keys(Expense::PAYMENT_METHODS)),
            'note' => fake()->optional(0.85)->sentence(4),
        ];
    }
}

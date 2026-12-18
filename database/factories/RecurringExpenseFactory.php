<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Expense;
use App\Models\RecurringExpense;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RecurringExpense>
 */
class RecurringExpenseFactory extends Factory
{
    public function definition(): array
    {
        $startDate = now()->startOfMonth()->toDateString();

        return [
            'user_id' => User::factory(),
            'category_id' => Category::factory(),
            'amount' => fake()->randomFloat(2, 200, 20000),
            'payment_method' => fake()->randomElement(array_keys(Expense::PAYMENT_METHODS)),
            'note' => fake()->sentence(3),
            'frequency' => fake()->randomElement(array_keys(RecurringExpense::FREQUENCIES)),
            'start_date' => $startDate,
            'next_run_date' => $startDate,
            'last_run_date' => null,
            'is_active' => true,
        ];
    }
}

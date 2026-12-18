<?php

namespace Database\Seeders;

use App\Models\Budget;
use App\Models\Category;
use App\Models\Expense;
use App\Models\RecurringExpense;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoDataSeeder extends Seeder
{
    /**
     * Seed a demo user with realistic INR expenses, custom category, budgets, and recurring items.
     */
    public function run(): void
    {
        $user = User::query()->firstOrCreate(
            ['email' => 'demo@expensetracker.test'],
            [
                'name' => 'Demo User',
                'password' => 'password',
                'email_verified_at' => now(),
            ]
        );

        $categories = Category::forUser($user)->get();
        if ($categories->isEmpty()) {
            $this->call(CategorySeeder::class);
            $categories = Category::forUser($user)->get();
        }

        $customCat = Category::query()->firstOrCreate(
            ['user_id' => $user->id, 'name' => 'Subscriptions'],
            ['color' => '#6366f1', 'icon' => 'bi-collection-play', 'is_default' => false]
        );

        $allCategories = $categories->push($customCat)->unique('id');

        if ($user->expenses()->count() === 0) {
            foreach ($allCategories->take(6) as $cat) {
                Expense::factory()
                    ->count(6)
                    ->for($user)
                    ->for($cat)
                    ->create([
                        'date' => fn () => now()->subDays(random_int(0, 165))->toDateString(),
                    ]);
            }

            // Ensure current month has rich sample data
            foreach ($allCategories->take(4) as $cat) {
                Expense::factory()
                    ->count(2)
                    ->for($user)
                    ->for($cat)
                    ->create([
                        'date' => fn () => now()->startOfMonth()->addDays(random_int(0, max(0, now()->day - 1)))->toDateString(),
                    ]);
            }
        }

        $now = now();
        foreach ($allCategories->take(4) as $cat) {
            Budget::query()->firstOrCreate(
                [
                    'user_id' => $user->id,
                    'category_id' => $cat->id,
                    'year' => (int) $now->year,
                    'month' => (int) $now->month,
                ],
                ['amount' => random_int(5, 20) * 1000]
            );
        }

        $rentCat = $allCategories->firstWhere('name', 'Rent & Utilities') ?? $allCategories->first();
        RecurringExpense::query()->firstOrCreate(
            [
                'user_id' => $user->id,
                'note' => 'Monthly Apartment Rent',
            ],
            [
                'category_id' => $rentCat->id,
                'amount' => 18500.00,
                'payment_method' => 'bank',
                'frequency' => 'monthly',
                'start_date' => $now->copy()->startOfMonth()->toDateString(),
                'next_run_date' => $now->copy()->addMonthNoOverflow()->startOfMonth()->toDateString(),
                'last_run_date' => $now->copy()->startOfMonth()->toDateString(),
                'is_active' => true,
            ]
        );
    }
}

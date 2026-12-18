<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Seed default system-wide categories available to all users.
     */
    public function run(): void
    {
        $defaults = [
            ['name' => 'Food & Dining', 'color' => '#ef4444', 'icon' => 'bi-cup-hot'],
            ['name' => 'Groceries', 'color' => '#16a34a', 'icon' => 'bi-cart4'],
            ['name' => 'Transport & Fuel', 'color' => '#0284c7', 'icon' => 'bi-car-front'],
            ['name' => 'Rent & Utilities', 'color' => '#7c3aed', 'icon' => 'bi-house-door'],
            ['name' => 'Shopping', 'color' => '#ec4899', 'icon' => 'bi-bag'],
            ['name' => 'Healthcare', 'color' => '#14b8a6', 'icon' => 'bi-heart-pulse'],
            ['name' => 'Entertainment', 'color' => '#f59e0b', 'icon' => 'bi-film'],
            ['name' => 'Bills & Recharge', 'color' => '#4f46e5', 'icon' => 'bi-receipt'],
            ['name' => 'Education', 'color' => '#0ea5e9', 'icon' => 'bi-book'],
            ['name' => 'Travel', 'color' => '#f97316', 'icon' => 'bi-airplane'],
            ['name' => 'Other', 'color' => '#64748b', 'icon' => 'bi-tag'],
        ];

        foreach ($defaults as $item) {
            Category::query()->firstOrCreate(
                ['user_id' => null, 'name' => $item['name']],
                [
                    'color' => $item['color'],
                    'icon' => $item['icon'],
                    'is_default' => true,
                ]
            );
        }
    }
}

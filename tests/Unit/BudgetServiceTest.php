<?php

namespace Tests\Unit;

use App\Models\Budget;
use App\Models\Category;
use App\Models\Expense;
use App\Models\User;
use App\Services\BudgetService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BudgetServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_calculates_budget_thresholds_for_normal_warning_and_alert(): void
    {
        $user = User::factory()->create();
        $catOk = Category::factory()->defaultCategory()->create(['name' => 'A_Groceries']);
        $catWarn = Category::factory()->defaultCategory()->create(['name' => 'B_Dining']);
        $catOver = Category::factory()->defaultCategory()->create(['name' => 'C_Shopping']);

        Budget::factory()->for($user)->for($catOk)->create(['amount' => 10000, 'year' => 2026, 'month' => 12]);
        Budget::factory()->for($user)->for($catWarn)->create(['amount' => 5000, 'year' => 2026, 'month' => 12]);
        Budget::factory()->for($user)->for($catOver)->create(['amount' => 2000, 'year' => 2026, 'month' => 12]);

        Expense::factory()->for($user)->for($catOk)->create(['amount' => 4000, 'date' => '2026-12-05']);
        Expense::factory()->for($user)->for($catWarn)->create(['amount' => 4250, 'date' => '2026-12-06']);
        Expense::factory()->for($user)->for($catOver)->create(['amount' => 2500, 'date' => '2026-12-07']);

        $service = app(BudgetService::class);
        $progress = $service->getMonthlyProgress($user, 2026, 12);

        $this->assertCount(3, $progress);

        $this->assertSame('success', $progress[0]['status']);
        $this->assertSame(40.0, $progress[0]['percentage']);

        $this->assertSame('warning', $progress[1]['status']);
        $this->assertSame(85.0, $progress[1]['percentage']);

        $this->assertSame('danger', $progress[2]['status']);
        $this->assertSame(125.0, $progress[2]['percentage']);
        $this->assertSame(100, $progress[2]['progressWidth']);
    }
}

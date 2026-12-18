<?php

namespace Tests\Unit;

use App\Models\Category;
use App\Models\Expense;
use App\Models\User;
use App\Services\DashboardReportService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardReportServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_computes_monthly_totals_comparison_top_category_and_trends(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $food = Category::factory()->defaultCategory()->create(['name' => 'Food', 'color' => '#ef4444']);
        $travel = Category::factory()->defaultCategory()->create(['name' => 'Travel', 'color' => '#0284c7']);

        $refDate = Carbon::create(2026, 12, 15);

        // Current month (Dec 2026): Food = 3000, Travel = 1500 -> Total 4500
        Expense::factory()->for($user)->for($food)->create(['amount' => 3000.00, 'date' => '2026-12-10']);
        Expense::factory()->for($user)->for($travel)->create(['amount' => 1500.00, 'date' => '2026-12-12']);

        // Previous month (Nov 2026): Total = 3000 -> +50.0%
        Expense::factory()->for($user)->for($food)->create(['amount' => 3000.00, 'date' => '2026-11-18']);

        // Earlier month (Aug 2026): Total = 1000
        Expense::factory()->for($user)->for($travel)->create(['amount' => 1000.00, 'date' => '2026-08-05']);

        // Other user's data must not affect calculations
        Expense::factory()->for($otherUser)->for($food)->create(['amount' => 99999.00, 'date' => '2026-12-14']);

        $service = app(DashboardReportService::class);
        $summary = $service->getSummary($user, $refDate);

        $this->assertEquals(4500.00, $summary['thisMonthTotal']);
        $this->assertEquals(3000.00, $summary['lastMonthTotal']);
        $this->assertEquals(50.0, $summary['monthChangePercent']);
        $this->assertSame('Food', $summary['topCategory']->name);
        $this->assertEquals(3000.00, (float) $summary['topCategory']->total);

        $this->assertSame(['Food', 'Travel'], $summary['categoryChart']['labels']);
        $this->assertSame([3000.0, 1500.0], $summary['categoryChart']['values']);

        $this->assertCount(6, $summary['sixMonthTrend']['labels']);
        $this->assertSame('Jul 2026', $summary['sixMonthTrend']['labels'][0]);
        $this->assertSame('Dec 2026', $summary['sixMonthTrend']['labels'][5]);
        $this->assertSame([0.0, 1000.0, 0.0, 0.0, 3000.0, 4500.0], $summary['sixMonthTrend']['values']);
        $this->assertCount(4, $summary['recentTransactions']);
    }
}

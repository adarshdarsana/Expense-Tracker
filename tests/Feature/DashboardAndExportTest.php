<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Expense;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardAndExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_renders_user_totals_and_recent_transactions(): void
    {
        $user = User::factory()->create();
        $food = Category::factory()->defaultCategory()->create(['name' => 'Food & Dining']);

        Expense::factory()->for($user)->for($food)->create([
            'amount' => 1500.00,
            'date' => now()->toDateString(),
            'note' => 'Team Dinner',
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('₹1,500.00')
            ->assertSee('Food &amp; Dining', false)
            ->assertSee('Team Dinner');
    }

    public function test_csv_export_respects_filters_user_isolation_and_formula_sanitization(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $food = Category::factory()->defaultCategory()->create(['name' => 'Food']);
        $travel = Category::factory()->defaultCategory()->create(['name' => 'Travel']);

        Expense::factory()->for($user)->for($food)->create([
            'amount' => 250.00,
            'date' => '2026-12-10',
            'payment_method' => 'upi',
            'note' => '=SUM(A1:A2)',
        ]);

        Expense::factory()->for($user)->for($travel)->create([
            'amount' => 900.00,
            'date' => '2026-12-11',
            'payment_method' => 'cash',
            'note' => 'Train Ticket',
        ]);

        Expense::factory()->for($otherUser)->for($food)->create([
            'amount' => 5000.00,
            'date' => '2026-12-10',
            'payment_method' => 'upi',
            'note' => 'Secret Other User Note',
        ]);

        $response = $this->actingAs($user)
            ->get(route('expenses.export', ['category_id' => $food->id]));

        $response->assertOk();
        $content = $response->streamedContent();

        $this->assertStringContainsString("'=SUM(A1:A2)", $content);
        $this->assertStringContainsString('250.00', $content);
        $this->assertStringNotContainsString('Train Ticket', $content);
        $this->assertStringNotContainsString('Secret Other User Note', $content);
    }
}

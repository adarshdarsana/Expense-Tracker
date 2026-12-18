<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Expense;
use App\Models\RecurringExpense;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BudgetAndRecurringTest extends TestCase
{
    use RefreshDatabase;

    public function test_budget_crud_and_threshold_alerts_render(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->defaultCategory()->create(['name' => 'Groceries']);

        $this->actingAs($user)
            ->post(route('budgets.store'), [
                'category_id' => $category->id,
                'amount' => '1000.00',
                'year' => (int) now()->year,
                'month' => (int) now()->month,
            ])
            ->assertRedirect(route('budgets.index', ['year' => (int) now()->year, 'month' => (int) now()->month]));

        Expense::factory()->for($user)->for($category)->create([
            'amount' => 850.00,
            'date' => now()->toDateString(),
        ]);

        $this->actingAs($user)
            ->get(route('budgets.index'))
            ->assertOk()
            ->assertSee('Groceries')
            ->assertSee('85%')
            ->assertSee('Approaching Limit (80%+)');
    }

    public function test_recurring_expense_command_creates_due_expense_and_advances_next_run_date(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->defaultCategory()->create(['name' => 'Rent']);

        $schedule = RecurringExpense::factory()->for($user)->for($category)->create([
            'amount' => 15000.00,
            'payment_method' => 'bank',
            'frequency' => 'monthly',
            'start_date' => '2026-12-01',
            'next_run_date' => '2026-12-01',
            'last_run_date' => null,
            'note' => 'House Rent',
            'is_active' => true,
        ]);

        $this->artisan('app:process-recurring-expenses', ['--date' => '2026-12-01'])
            ->assertSuccessful();

        $created = Expense::query()
            ->where('recurring_expense_id', $schedule->id)
            ->firstOrFail();

        $this->assertSame($user->id, $created->user_id);
        $this->assertSame('15000.00', $created->amount);
        $this->assertSame('2026-12-01', $created->date->toDateString());

        $schedule->refresh();
        $this->assertSame('2026-12-01', $schedule->last_run_date->toDateString());
        $this->assertSame('2027-01-01', $schedule->next_run_date->toDateString());

        // Running again on same date should not create duplicate expense
        $this->artisan('app:process-recurring-expenses', ['--date' => '2026-12-01'])
            ->assertSuccessful();

        $this->assertSame(1, Expense::query()->where('recurring_expense_id', $schedule->id)->count());
    }
}

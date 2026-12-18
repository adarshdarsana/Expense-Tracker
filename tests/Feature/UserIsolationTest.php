<?php

namespace Tests\Feature;

use App\Models\Budget;
use App\Models\Category;
use App\Models\Expense;
use App\Models\RecurringExpense;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_cannot_access_or_modify_another_users_expenses_categories_budgets_or_recurring(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        $defaultCategory = Category::factory()->defaultCategory()->create(['name' => 'Food']);
        $userBCategory = Category::factory()->for($userB)->create(['name' => 'B Secret Cat']);
        $userBExpense = Expense::factory()->for($userB)->for($userBCategory)->create(['note' => 'B Private Expense']);
        $userBBudget = Budget::factory()->for($userB)->for($defaultCategory)->create();
        $userBRecurring = RecurringExpense::factory()->for($userB)->for($defaultCategory)->create();

        // User A cannot see User B's expense in list
        $this->actingAs($userA)
            ->get(route('expenses.index'))
            ->assertOk()
            ->assertDontSee('B Private Expense');

        // User A cannot edit, update, or delete User B's expense
        $this->actingAs($userA)->get(route('expenses.edit', $userBExpense))->assertForbidden();
        $this->actingAs($userA)->put(route('expenses.update', $userBExpense), [
            'amount' => 100,
            'category_id' => $defaultCategory->id,
            'date' => '2026-12-12',
            'payment_method' => 'cash',
        ])->assertForbidden();
        $this->actingAs($userA)->delete(route('expenses.destroy', $userBExpense))->assertForbidden();

        // User A cannot attach User B's custom category to an expense
        $this->actingAs($userA)->post(route('expenses.store'), [
            'amount' => 250,
            'category_id' => $userBCategory->id,
            'date' => '2026-12-12',
            'payment_method' => 'upi',
        ])->assertSessionHasErrors('category_id');

        // User A cannot edit/delete User B's category OR system default category
        $this->actingAs($userA)->get(route('categories.edit', $userBCategory))->assertForbidden();
        $this->actingAs($userA)->delete(route('categories.destroy', $userBCategory))->assertForbidden();
        $this->actingAs($userA)->get(route('categories.edit', $defaultCategory))->assertForbidden();
        $this->actingAs($userA)->delete(route('categories.destroy', $defaultCategory))->assertForbidden();

        // User A cannot edit/delete User B's budget
        $this->actingAs($userA)->get(route('budgets.edit', $userBBudget))->assertForbidden();
        $this->actingAs($userA)->delete(route('budgets.destroy', $userBBudget))->assertForbidden();

        // User A cannot edit/toggle/delete User B's recurring expense
        $this->actingAs($userA)->get(route('recurring-expenses.edit', $userBRecurring))->assertForbidden();
        $this->actingAs($userA)->patch(route('recurring-expenses.toggle', $userBRecurring))->assertForbidden();
        $this->actingAs($userA)->delete(route('recurring-expenses.destroy', $userBRecurring))->assertForbidden();
    }
}

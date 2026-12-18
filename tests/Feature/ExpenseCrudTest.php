<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Expense;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExpenseCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_create_view_filter_update_and_delete_expense(): void
    {
        $user = User::factory()->create();
        $food = Category::factory()->defaultCategory()->create(['name' => 'Food']);
        $travel = Category::factory()->defaultCategory()->create(['name' => 'Travel']);

        // Store
        $this->actingAs($user)
            ->post(route('expenses.store'), [
                'amount' => '450.50',
                'category_id' => $food->id,
                'date' => '2026-12-10',
                'payment_method' => 'upi',
                'note' => 'Masala Dosa Lunch',
            ])
            ->assertRedirect(route('expenses.index'))
            ->assertSessionHas('success');

        $expense = Expense::query()->firstOrFail();
        $this->assertSame($user->id, $expense->user_id);
        $this->assertSame('450.50', $expense->amount);

        // Second expense for filtering test
        Expense::factory()->for($user)->for($travel)->create([
            'amount' => 1200.00,
            'date' => '2026-12-01',
            'payment_method' => 'card',
            'note' => 'Cab to Airport',
        ]);

        // Filter by category and search
        $this->actingAs($user)
            ->get(route('expenses.index', ['category_id' => $food->id, 'search' => 'Dosa']))
            ->assertOk()
            ->assertSee('Masala Dosa Lunch')
            ->assertDontSee('Cab to Airport');

        // Update
        $this->actingAs($user)
            ->put(route('expenses.update', $expense), [
                'amount' => '525.00',
                'category_id' => $food->id,
                'date' => '2026-12-11',
                'payment_method' => 'cash',
                'note' => 'Updated Lunch',
            ])
            ->assertRedirect(route('expenses.index'));

        $this->assertDatabaseHas('expenses', [
            'id' => $expense->id,
            'amount' => '525.00',
            'payment_method' => 'cash',
            'note' => 'Updated Lunch',
        ]);

        // Delete
        $this->actingAs($user)
            ->delete(route('expenses.destroy', $expense))
            ->assertRedirect(route('expenses.index'));

        $this->assertDatabaseMissing('expenses', ['id' => $expense->id]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRecurringExpenseRequest;
use App\Http\Requests\UpdateRecurringExpenseRequest;
use App\Models\Category;
use App\Models\Expense;
use App\Models\RecurringExpense;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RecurringExpenseController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', RecurringExpense::class);

        $schedules = RecurringExpense::query()
            ->with('category')
            ->forUser($request->user())
            ->orderByDesc('is_active')
            ->orderBy('next_run_date')
            ->paginate(15);

        return view('recurring.index', [
            'schedules' => $schedules,
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', RecurringExpense::class);

        $categories = Category::query()
            ->forUser($request->user())
            ->orderBy('name')
            ->get();

        return view('recurring.create', [
            'categories' => $categories,
            'paymentMethods' => Expense::PAYMENT_METHODS,
            'frequencies' => RecurringExpense::FREQUENCIES,
        ]);
    }

    public function store(StoreRecurringExpenseRequest $request): RedirectResponse
    {
        $this->authorize('create', RecurringExpense::class);

        $data = $request->validated();
        $data['user_id'] = $request->user()->id;
        $data['next_run_date'] = $data['next_run_date'] ?? $data['start_date'];
        $data['is_active'] = $request->boolean('is_active', true);

        RecurringExpense::query()->create($data);

        return redirect()
            ->route('recurring-expenses.index')
            ->with('success', 'Recurring expense schedule created.');
    }

    public function edit(Request $request, RecurringExpense $recurringExpense): View
    {
        $this->authorize('update', $recurringExpense);

        $categories = Category::query()
            ->forUser($request->user())
            ->orderBy('name')
            ->get();

        return view('recurring.edit', [
            'schedule' => $recurringExpense,
            'categories' => $categories,
            'paymentMethods' => Expense::PAYMENT_METHODS,
            'frequencies' => RecurringExpense::FREQUENCIES,
        ]);
    }

    public function update(UpdateRecurringExpenseRequest $request, RecurringExpense $recurringExpense): RedirectResponse
    {
        $this->authorize('update', $recurringExpense);

        $data = $request->validated();
        $data['next_run_date'] = $data['next_run_date'] ?? $recurringExpense->next_run_date->toDateString();
        $data['is_active'] = $request->boolean('is_active', false);

        $recurringExpense->update($data);

        return redirect()
            ->route('recurring-expenses.index')
            ->with('success', 'Recurring expense schedule updated.');
    }

    public function destroy(RecurringExpense $recurringExpense): RedirectResponse
    {
        $this->authorize('delete', $recurringExpense);

        $recurringExpense->delete();

        return redirect()
            ->route('recurring-expenses.index')
            ->with('success', 'Recurring expense schedule deleted.');
    }

    public function toggle(RecurringExpense $recurringExpense): RedirectResponse
    {
        $this->authorize('update', $recurringExpense);

        $recurringExpense->update([
            'is_active' => ! $recurringExpense->is_active,
        ]);

        $status = $recurringExpense->is_active ? 'resumed' : 'paused';

        return redirect()
            ->route('recurring-expenses.index')
            ->with('success', "Recurring schedule {$status}.");
    }
}

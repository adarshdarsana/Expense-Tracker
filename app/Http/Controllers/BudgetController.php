<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBudgetRequest;
use App\Http\Requests\UpdateBudgetRequest;
use App\Models\Budget;
use App\Models\Category;
use App\Services\BudgetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BudgetController extends Controller
{
    public function __construct(
        private readonly BudgetService $budgetService
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Budget::class);

        $year = (int) $request->integer('year', (int) now()->year);
        $month = (int) $request->integer('month', (int) now()->month);
        $month = max(1, min(12, $month));
        $year = max(2000, min(2100, $year));

        $progress = $this->budgetService->getMonthlyProgress($request->user(), $year, $month);

        return view('budgets.index', [
            'progress' => $progress,
            'year' => $year,
            'month' => $month,
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Budget::class);

        $categories = Category::query()
            ->forUser($request->user())
            ->orderBy('name')
            ->get();

        return view('budgets.create', [
            'categories' => $categories,
            'year' => (int) $request->integer('year', (int) now()->year),
            'month' => (int) $request->integer('month', (int) now()->month),
        ]);
    }

    public function store(StoreBudgetRequest $request): RedirectResponse
    {
        $this->authorize('create', Budget::class);

        $data = $request->validated();
        $data['user_id'] = $request->user()->id;

        $budget = Budget::query()->create($data);

        return redirect()
            ->route('budgets.index', ['year' => $budget->year, 'month' => $budget->month])
            ->with('success', 'Monthly budget created successfully.');
    }

    public function edit(Request $request, Budget $budget): View
    {
        $this->authorize('update', $budget);

        $categories = Category::query()
            ->forUser($request->user())
            ->orderBy('name')
            ->get();

        return view('budgets.edit', [
            'budget' => $budget,
            'categories' => $categories,
        ]);
    }

    public function update(UpdateBudgetRequest $request, Budget $budget): RedirectResponse
    {
        $this->authorize('update', $budget);

        $budget->update($request->validated());

        return redirect()
            ->route('budgets.index', ['year' => $budget->year, 'month' => $budget->month])
            ->with('success', 'Monthly budget updated successfully.');
    }

    public function destroy(Budget $budget): RedirectResponse
    {
        $this->authorize('delete', $budget);

        $year = $budget->year;
        $month = $budget->month;
        $budget->delete();

        return redirect()
            ->route('budgets.index', ['year' => $year, 'month' => $month])
            ->with('success', 'Monthly budget deleted successfully.');
    }
}

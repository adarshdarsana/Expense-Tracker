<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreExpenseRequest;
use App\Http\Requests\UpdateExpenseRequest;
use App\Models\Category;
use App\Models\Expense;
use App\Services\ExpenseExportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExpenseController extends Controller
{
    public function __construct(
        private readonly ExpenseExportService $exportService
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Expense::class);

        $user = $request->user();
        $filters = $request->only(['start_date', 'end_date', 'category_id', 'payment_method', 'search']);

        $baseQuery = Expense::query()
            ->forUser($user)
            ->filter($filters);

        $filteredTotal = (clone $baseQuery)->sum('amount');
        $filteredCount = (clone $baseQuery)->count();

        $expenses = $baseQuery
            ->with('category')
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $categories = Category::query()
            ->forUser($user)
            ->orderBy('name')
            ->get();

        return view('expenses.index', [
            'expenses' => $expenses,
            'categories' => $categories,
            'paymentMethods' => Expense::PAYMENT_METHODS,
            'filters' => $filters,
            'filteredTotal' => $filteredTotal,
            'filteredCount' => $filteredCount,
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Expense::class);

        $categories = Category::query()
            ->forUser($request->user())
            ->orderBy('name')
            ->get();

        return view('expenses.create', [
            'categories' => $categories,
            'paymentMethods' => Expense::PAYMENT_METHODS,
        ]);
    }

    public function store(StoreExpenseRequest $request): RedirectResponse
    {
        $this->authorize('create', Expense::class);

        $data = $request->validated();
        $data['user_id'] = $request->user()->id;

        Expense::query()->create($data);

        return redirect()
            ->route('expenses.index')
            ->with('success', 'Expense added successfully.');
    }

    public function edit(Request $request, Expense $expense): View
    {
        $this->authorize('update', $expense);

        $categories = Category::query()
            ->forUser($request->user())
            ->orderBy('name')
            ->get();

        return view('expenses.edit', [
            'expense' => $expense,
            'categories' => $categories,
            'paymentMethods' => Expense::PAYMENT_METHODS,
        ]);
    }

    public function update(UpdateExpenseRequest $request, Expense $expense): RedirectResponse
    {
        $this->authorize('update', $expense);

        $expense->update($request->validated());

        return redirect()
            ->route('expenses.index')
            ->with('success', 'Expense updated successfully.');
    }

    public function destroy(Expense $expense): RedirectResponse
    {
        $this->authorize('delete', $expense);

        $expense->delete();

        return redirect()
            ->route('expenses.index')
            ->with('success', 'Expense deleted successfully.');
    }

    public function export(Request $request): StreamedResponse
    {
        $this->authorize('viewAny', Expense::class);

        $filters = $request->only(['start_date', 'end_date', 'category_id', 'payment_method', 'search']);

        return $this->exportService->streamCsv($request->user(), $filters);
    }
}

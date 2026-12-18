@extends('layouts.app')

@section('title', 'Expenses — ' . config('app.name'))

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Expenses</h1>
        <p class="text-muted mb-0">
            Showing {{ $filteredCount }} {{ \Illuminate\Support\Str::plural('expense', $filteredCount) }}
            totalling <span class="fw-semibold text-body">{{ \App\Support\Currency::formatInr($filteredTotal) }}</span>
        </p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('expenses.export', request()->query()) }}" class="btn btn-outline-success">
            <i class="bi bi-download me-1"></i>Export CSV
        </a>
        <a href="{{ route('expenses.create') }}" class="btn btn-primary">
            <i class="bi bi-plus-lg me-1"></i>Add Expense
        </a>
    </div>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <form action="{{ route('expenses.index') }}" method="GET" class="row g-3 align-items-end">
            <div class="col-md-3 col-lg-2">
                <label for="start_date" class="form-label small fw-semibold">From Date</label>
                <input type="date" id="start_date" name="start_date" class="form-control form-control-sm" value="{{ $filters['start_date'] ?? '' }}">
            </div>
            <div class="col-md-3 col-lg-2">
                <label for="end_date" class="form-label small fw-semibold">To Date</label>
                <input type="date" id="end_date" name="end_date" class="form-control form-control-sm" value="{{ $filters['end_date'] ?? '' }}">
            </div>
            <div class="col-md-3 col-lg-2">
                <label for="category_id" class="form-label small fw-semibold">Category</label>
                <select id="category_id" name="category_id" class="form-select form-select-sm">
                    <option value="">All Categories</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) ($filters['category_id'] ?? '') === (string) $category->id)>
                            {{ $category->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 col-lg-2">
                <label for="payment_method" class="form-label small fw-semibold">Payment</label>
                <select id="payment_method" name="payment_method" class="form-select form-select-sm">
                    <option value="">All Methods</option>
                    @foreach ($paymentMethods as $key => $label)
                        <option value="{{ $key }}" @selected(($filters['payment_method'] ?? '') === $key)>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-8 col-lg-2">
                <label for="search" class="form-label small fw-semibold">Search</label>
                <input type="text" id="search" name="search" class="form-control form-control-sm" value="{{ $filters['search'] ?? '' }}" placeholder="Note, category, amount...">
            </div>
            <div class="col-md-4 col-lg-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm flex-grow-1">
                    <i class="bi bi-funnel me-1"></i>Filter
                </button>
                <a href="{{ route('expenses.index') }}" class="btn btn-outline-secondary btn-sm" title="Reset filters">
                    <i class="bi bi-x-lg"></i>
                </a>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    @if ($expenses->isEmpty())
        <div class="card-body">
            <x-empty-state
                icon="bi-receipt"
                title="No expenses found"
                message="Try adjusting your filters or record a new expense to start tracking your spending."
                :action-url="route('expenses.create')"
                action-label="Add Expense"
            />
        </div>
    @else
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Date</th>
                        <th>Category</th>
                        <th>Note</th>
                        <th>Payment</th>
                        <th class="text-end">Amount</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($expenses as $expense)
                        <tr>
                            <td class="text-nowrap">{{ $expense->date->format('d M Y') }}</td>
                            <td>
                                <span class="category-badge border" style="background-color: {{ $expense->category->color }}15; border-color: {{ $expense->category->color }}40 !important; color: {{ $expense->category->color }};">
                                    <i class="bi {{ $expense->category->icon }}"></i>
                                    {{ $expense->category->name }}
                                </span>
                            </td>
                            <td>
                                <span class="text-body">{{ $expense->note ?: '—' }}</span>
                                @if ($expense->recurring_expense_id)
                                    <span class="badge bg-info-subtle text-info ms-1" title="Generated from recurring schedule">
                                        <i class="bi bi-arrow-repeat"></i>
                                    </span>
                                @endif
                            </td>
                            <td>
                                <span class="badge text-bg-secondary">{{ $expense->payment_method_label }}</span>
                            </td>
                            <td class="text-end fw-semibold text-nowrap">
                                {{ \App\Support\Currency::formatInr($expense->amount) }}
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('expenses.edit', $expense) }}" class="btn btn-sm btn-outline-primary table-action-btn" title="Edit">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <button
                                    type="button"
                                    class="btn btn-sm btn-outline-danger table-action-btn"
                                    title="Delete"
                                    data-bs-toggle="modal"
                                    data-bs-target="#deleteConfirmModal"
                                    data-action="{{ route('expenses.destroy', $expense) }}"
                                    data-message="Delete expense of {{ \App\Support\Currency::formatInr($expense->amount) }} on {{ $expense->date->format('d M Y') }}?"
                                >
                                    <i class="bi bi-trash"></i>
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if ($expenses->hasPages())
            <div class="card-footer bg-transparent border-top d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="text-muted small">
                    Showing {{ $expenses->firstItem() }}–{{ $expenses->lastItem() }} of {{ $expenses->total() }}
                </div>
                <div>
                    {{ $expenses->links() }}
                </div>
            </div>
        @endif
    @endif
</div>
@endsection

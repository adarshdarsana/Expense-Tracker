@extends('layouts.app')

@section('title', 'Dashboard — ' . config('app.name'))

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Dashboard</h1>
        <p class="text-muted mb-0">Spending overview for {{ $summary['currentMonthLabel'] }}</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('expenses.index') }}" class="btn btn-outline-secondary">
            <i class="bi bi-list-ul me-1"></i>All Expenses
        </a>
        <a href="{{ route('expenses.create') }}" class="btn btn-primary">
            <i class="bi bi-plus-lg me-1"></i>Add Expense
        </a>
    </div>
</div>

@if ($budgetAlerts->isNotEmpty())
    <div class="alert alert-warning d-flex align-items-start gap-2 mb-4" role="alert">
        <i class="bi bi-exclamation-triangle-fill fs-5 mt-1"></i>
        <div class="flex-grow-1">
            <div class="fw-bold mb-1">Monthly Budget Alerts</div>
            <ul class="mb-0 ps-3 small">
                @foreach ($budgetAlerts as $alert)
                    <li>
                        <strong>{{ $alert['budget']->category->name }}</strong>:
                        {{ \App\Support\Currency::formatInr($alert['spent']) }} of
                        {{ \App\Support\Currency::formatInr($alert['limit']) }}
                        ({{ $alert['percentage'] }}% — {{ $alert['statusLabel'] }})
                    </li>
                @endforeach
            </ul>
        </div>
        <a href="{{ route('budgets.index') }}" class="btn btn-sm btn-outline-dark">Manage</a>
    </div>
@endif

@php
    $changePct = $summary['monthChangePercent'];
    if ($changePct === null) {
        $comparisonText = 'No spending recorded in ' . $summary['lastMonthLabel'];
        $comparisonClass = 'text-muted';
    } elseif ($changePct > 0) {
        $comparisonText = '+' . $changePct . '% vs ' . $summary['lastMonthLabel'];
        $comparisonClass = 'text-danger';
    } elseif ($changePct < 0) {
        $comparisonText = $changePct . '% vs ' . $summary['lastMonthLabel'];
        $comparisonClass = 'text-success';
    } else {
        $comparisonText = 'Same as ' . $summary['lastMonthLabel'];
        $comparisonClass = 'text-muted';
    }
@endphp

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <x-stat-card
            title="This Month ({{ $summary['currentMonthLabel'] }})"
            :value="\App\Support\Currency::formatInr($summary['thisMonthTotal'])"
            icon="bi-wallet2"
            icon-bg="bg-primary-subtle text-primary"
            :subtitle="$comparisonText"
            :subtitle-class="$comparisonClass"
        />
    </div>
    <div class="col-md-4">
        <x-stat-card
            title="Last Month ({{ $summary['lastMonthLabel'] }})"
            :value="\App\Support\Currency::formatInr($summary['lastMonthTotal'])"
            icon="bi-calendar-check"
            icon-bg="bg-info-subtle text-info"
            subtitle="Previous billing cycle"
        />
    </div>
    <div class="col-md-4">
        <x-stat-card
            title="Top Category"
            :value="$summary['topCategory'] ? $summary['topCategory']->name : 'None'"
            icon="bi-award"
            icon-bg="bg-warning-subtle text-warning"
            :subtitle="$summary['topCategory'] ? \App\Support\Currency::formatInr($summary['topCategory']->total) . ' this month' : 'No expenses yet'"
        />
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-transparent py-3">
                <h2 class="h6 fw-bold mb-0">
                    <i class="bi bi-pie-chart me-1 text-primary"></i>Spending by Category ({{ $summary['currentMonthLabel'] }})
                </h2>
            </div>
            <div class="card-body">
                @if (empty($summary['categoryChart']['values']))
                    <x-empty-state
                        icon="bi-pie-chart"
                        title="No category data this month"
                        message="Add expenses for this month to view your category breakdown."
                        :action-url="route('expenses.create')"
                        action-label="Add Expense"
                    />
                @else
                    <div class="chart-container">
                        <canvas
                            id="categoryDonutChart"
                            data-chart='@json($summary["categoryChart"])'
                        ></canvas>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-transparent py-3">
                <h2 class="h6 fw-bold mb-0">
                    <i class="bi bi-bar-chart me-1 text-primary"></i>6-Month Spending Trend
                </h2>
            </div>
            <div class="card-body">
                <div class="chart-container">
                    <canvas
                        id="monthlyTrendBarChart"
                        data-chart='@json($summary["sixMonthTrend"])'
                    ></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-transparent py-3 d-flex justify-content-between align-items-center">
        <h2 class="h6 fw-bold mb-0">
            <i class="bi bi-clock-history me-1 text-primary"></i>Recent Transactions
        </h2>
        <a href="{{ route('expenses.index') }}" class="btn btn-sm btn-outline-primary">View All</a>
    </div>
    @if ($summary['recentTransactions']->isEmpty())
        <div class="card-body">
            <x-empty-state
                icon="bi-receipt"
                title="No transactions recorded"
                message="Your latest expenses will appear here once you add them."
                :action-url="route('expenses.create')"
                action-label="Add First Expense"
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
                        <th>Method</th>
                        <th class="text-end">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($summary['recentTransactions'] as $tx)
                        <tr>
                            <td class="text-nowrap">{{ $tx->date->format('d M Y') }}</td>
                            <td>
                                <span class="category-badge border" style="background-color: {{ $tx->category->color }}15; border-color: {{ $tx->category->color }}40 !important; color: {{ $tx->category->color }};">
                                    <i class="bi {{ $tx->category->icon }}"></i>
                                    {{ $tx->category->name }}
                                </span>
                            </td>
                            <td>{{ $tx->note ?: '—' }}</td>
                            <td><span class="badge text-bg-secondary">{{ $tx->payment_method_label }}</span></td>
                            <td class="text-end fw-semibold text-nowrap">{{ \App\Support\Currency::formatInr($tx->amount) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection

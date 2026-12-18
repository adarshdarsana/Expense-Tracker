@extends('layouts.app')

@section('title', 'Monthly Budgets — ' . config('app.name'))

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Monthly Budgets</h1>
        <p class="text-muted mb-0">Track spending limits with automatic 80% warnings and 100% alerts.</p>
    </div>
    <a href="{{ route('budgets.create', ['year' => $year, 'month' => $month]) }}" class="btn btn-primary">
        <i class="bi bi-plus-lg me-1"></i>Set Budget
    </a>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <form action="{{ route('budgets.index') }}" method="GET" class="row g-3 align-items-end">
            <div class="col-sm-4 col-md-3">
                <label for="month" class="form-label small fw-semibold">Month</label>
                <select id="month" name="month" class="form-select form-select-sm">
                    @for ($m = 1; $m <= 12; $m++)
                        <option value="{{ $m }}" @selected($month === $m)>
                            {{ \Carbon\Carbon::create()->month($m)->format('F') }}
                        </option>
                    @endfor
                </select>
            </div>
            <div class="col-sm-4 col-md-3">
                <label for="year" class="form-label small fw-semibold">Year</label>
                <input type="number" id="year" name="year" min="2000" max="2100" class="form-control form-control-sm" value="{{ $year }}">
            </div>
            <div class="col-sm-4 col-md-2">
                <button type="submit" class="btn btn-primary btn-sm w-100">
                    <i class="bi bi-search me-1"></i>View Period
                </button>
            </div>
        </form>
    </div>
</div>

@if ($progress->isEmpty())
    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <x-empty-state
                icon="bi-pie-chart"
                title="No budgets for {{ \Carbon\Carbon::create($year, $month, 1)->format('F Y') }}"
                message="Create a category budget for this month to monitor spending thresholds."
                :action-url="route('budgets.create', ['year' => $year, 'month' => $month])"
                action-label="Set Budget"
            />
        </div>
    </div>
@else
    <div class="row g-3">
        @foreach ($progress as $item)
            @php
                $budget = $item['budget'];
                $barClass = match ($item['status']) {
                    'danger' => 'bg-danger',
                    'warning' => 'bg-warning',
                    default => 'bg-success',
                };
                $badgeClass = match ($item['status']) {
                    'danger' => 'text-bg-danger',
                    'warning' => 'text-bg-warning',
                    default => 'text-bg-success',
                };
            @endphp
            <div class="col-md-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div>
                                <span class="category-badge border mb-1" style="background-color: {{ $budget->category->color }}15; border-color: {{ $budget->category->color }}40 !important; color: {{ $budget->category->color }};">
                                    <i class="bi {{ $budget->category->icon }}"></i>
                                    {{ $budget->category->name }}
                                </span>
                                <div class="small text-muted mt-1">
                                    Spent: <strong>{{ \App\Support\Currency::formatInr($item['spent']) }}</strong>
                                    of {{ \App\Support\Currency::formatInr($item['limit']) }}
                                </div>
                            </div>
                            <div class="d-flex align-items-center gap-1">
                                <span class="badge {{ $badgeClass }}">{{ $item['percentage'] }}%</span>
                                <a href="{{ route('budgets.edit', $budget) }}" class="btn btn-sm btn-outline-primary table-action-btn" title="Edit">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <button
                                    type="button"
                                    class="btn btn-sm btn-outline-danger table-action-btn"
                                    title="Delete"
                                    data-bs-toggle="modal"
                                    data-bs-target="#deleteConfirmModal"
                                    data-action="{{ route('budgets.destroy', $budget) }}"
                                    data-message="Delete budget for {{ $budget->category->name }}?"
                                >
                                    <i class="bi bi-trash"></i>
                                </button>
                            </div>
                        </div>

                        <div class="progress mb-2" style="height: 10px;" role="progressbar" aria-valuenow="{{ $item['progressWidth'] }}" aria-valuemin="0" aria-valuemax="100">
                            <div class="progress-bar {{ $barClass }}" style="width: {{ $item['progressWidth'] }}%"></div>
                        </div>

                        <div class="d-flex justify-content-between small">
                            <span class="fw-semibold text-{{ $item['status'] }}">{{ $item['statusLabel'] }}</span>
                            <span class="text-muted">
                                @if ($item['spent'] > $item['limit'])
                                    Over by {{ \App\Support\Currency::formatInr($item['spent'] - $item['limit']) }}
                                @else
                                    Remaining: {{ \App\Support\Currency::formatInr($item['remaining']) }}
                                @endif
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endif
@endsection

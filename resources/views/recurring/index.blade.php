@extends('layouts.app')

@section('title', 'Recurring Expenses — ' . config('app.name'))

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Recurring Expenses</h1>
        <p class="text-muted mb-0">Automated schedules processed daily by the Laravel scheduler.</p>
    </div>
    <a href="{{ route('recurring-expenses.create') }}" class="btn btn-primary">
        <i class="bi bi-plus-lg me-1"></i>New Schedule
    </a>
</div>

<div class="card border-0 shadow-sm">
    @if ($schedules->isEmpty())
        <div class="card-body">
            <x-empty-state
                icon="bi-arrow-repeat"
                title="No recurring schedules yet"
                message="Automate rent, subscriptions, or EMIs by creating a recurring expense schedule."
                :action-url="route('recurring-expenses.create')"
                action-label="Create Schedule"
            />
        </div>
    @else
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Category</th>
                        <th>Note</th>
                        <th>Frequency</th>
                        <th>Next Run</th>
                        <th>Status</th>
                        <th class="text-end">Amount</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($schedules as $schedule)
                        <tr>
                            <td>
                                <span class="category-badge border" style="background-color: {{ $schedule->category->color }}15; border-color: {{ $schedule->category->color }}40 !important; color: {{ $schedule->category->color }};">
                                    <i class="bi {{ $schedule->category->icon }}"></i>
                                    {{ $schedule->category->name }}
                                </span>
                            </td>
                            <td>
                                <div>{{ $schedule->note ?: '—' }}</div>
                                <small class="text-muted">{{ \App\Models\Expense::PAYMENT_METHODS[$schedule->payment_method] ?? $schedule->payment_method }}</small>
                            </td>
                            <td>
                                <span class="badge text-bg-light border">
                                    {{ \App\Models\RecurringExpense::FREQUENCIES[$schedule->frequency] ?? $schedule->frequency }}
                                </span>
                            </td>
                            <td class="text-nowrap">
                                {{ $schedule->next_run_date->format('d M Y') }}
                                @if ($schedule->last_run_date)
                                    <div class="small text-muted">Last: {{ $schedule->last_run_date->format('d M Y') }}</div>
                                @endif
                            </td>
                            <td>
                                @if ($schedule->is_active)
                                    <span class="badge text-bg-success">Active</span>
                                @else
                                    <span class="badge text-bg-secondary">Paused</span>
                                @endif
                            </td>
                            <td class="text-end fw-semibold text-nowrap">{{ \App\Support\Currency::formatInr($schedule->amount) }}</td>
                            <td class="text-end text-nowrap">
                                <form action="{{ route('recurring-expenses.toggle', $schedule) }}" method="POST" class="d-inline">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-sm btn-outline-secondary table-action-btn" title="{{ $schedule->is_active ? 'Pause' : 'Resume' }}">
                                        <i class="bi {{ $schedule->is_active ? 'bi-pause-fill' : 'bi-play-fill' }}"></i>
                                    </button>
                                </form>
                                <a href="{{ route('recurring-expenses.edit', $schedule) }}" class="btn btn-sm btn-outline-primary table-action-btn" title="Edit">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <button
                                    type="button"
                                    class="btn btn-sm btn-outline-danger table-action-btn"
                                    title="Delete"
                                    data-bs-toggle="modal"
                                    data-bs-target="#deleteConfirmModal"
                                    data-action="{{ route('recurring-expenses.destroy', $schedule) }}"
                                    data-message="Delete recurring schedule '{{ $schedule->note ?: $schedule->category->name }}'?"
                                >
                                    <i class="bi bi-trash"></i>
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if ($schedules->hasPages())
            <div class="card-footer bg-transparent">
                {{ $schedules->links() }}
            </div>
        @endif
    @endif
</div>
@endsection

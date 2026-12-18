@extends('layouts.app')

@section('title', 'Edit Expense — ' . config('app.name'))

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h1 class="h3 fw-bold mb-0">Edit Expense</h1>
            <a href="{{ route('expenses.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i>Back to Expenses
            </a>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <x-expense-form
                    :action="route('expenses.update', $expense)"
                    method="PUT"
                    :expense="$expense"
                    :categories="$categories"
                    :payment-methods="$paymentMethods"
                    submit-label="Update Expense"
                />
            </div>
        </div>
    </div>
</div>
@endsection

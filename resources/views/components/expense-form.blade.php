@props([
    'action',
    'method' => 'POST',
    'expense' => null,
    'categories',
    'paymentMethods',
    'submitLabel' => 'Save Expense',
])

<form action="{{ $action }}" method="POST">
    @csrf
    @if (strtoupper($method) !== 'POST')
        @method($method)
    @endif

    <div class="row g-3">
        <div class="col-md-6">
            <label for="amount" class="form-label fw-semibold">Amount (INR) <span class="text-danger">*</span></label>
            <div class="input-group">
                <span class="input-group-text">₹</span>
                <input
                    type="number"
                    step="0.01"
                    min="0.01"
                    max="999999999.99"
                    id="amount"
                    name="amount"
                    class="form-control @error('amount') is-invalid @enderror"
                    value="{{ old('amount', $expense?->amount) }}"
                    placeholder="0.00"
                    required
                    autofocus
                >
                @error('amount')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>

        <div class="col-md-6">
            <label for="date" class="form-label fw-semibold">Date <span class="text-danger">*</span></label>
            <input
                type="date"
                id="date"
                name="date"
                class="form-control @error('date') is-invalid @enderror"
                value="{{ old('date', $expense?->date?->format('Y-m-d') ?? now()->format('Y-m-d')) }}"
                required
            >
            @error('date')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="col-md-6">
            <label for="category_id" class="form-label fw-semibold">Category <span class="text-danger">*</span></label>
            <select
                id="category_id"
                name="category_id"
                class="form-select @error('category_id') is-invalid @enderror"
                required
            >
                <option value="">Select category...</option>
                @foreach ($categories as $category)
                    <option
                        value="{{ $category->id }}"
                        @selected((string) old('category_id', $expense?->category_id) === (string) $category->id)
                    >
                        {{ $category->name }}{{ $category->user_id ? ' (Custom)' : '' }}
                    </option>
                @endforeach
            </select>
            @error('category_id')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="col-md-6">
            <label for="payment_method" class="form-label fw-semibold">Payment Method <span class="text-danger">*</span></label>
            <select
                id="payment_method"
                name="payment_method"
                class="form-select @error('payment_method') is-invalid @enderror"
                required
            >
                @foreach ($paymentMethods as $key => $label)
                    <option
                        value="{{ $key }}"
                        @selected(old('payment_method', $expense?->payment_method ?? 'upi') === $key)
                    >
                        {{ $label }}
                    </option>
                @endforeach
            </select>
            @error('payment_method')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="col-12">
            <label for="note" class="form-label fw-semibold">Note</label>
            <textarea
                id="note"
                name="note"
                rows="3"
                maxlength="500"
                class="form-control @error('note') is-invalid @enderror"
                placeholder="Optional description (e.g., Lunch with team, Metro card recharge)"
            >{{ old('note', $expense?->note) }}</textarea>
            @error('note')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="col-12 d-flex justify-content-end gap-2 pt-2">
            <a href="{{ route('expenses.index') }}" class="btn btn-outline-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-check2-circle me-1"></i>{{ $submitLabel }}
            </button>
        </div>
    </div>
</form>

@extends('layouts.app')

@section('title', 'Categories — ' . config('app.name'))

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Categories</h1>
        <p class="text-muted mb-0">Manage your custom categories alongside system defaults.</p>
    </div>
    <a href="{{ route('categories.create') }}" class="btn btn-primary">
        <i class="bi bi-plus-lg me-1"></i>New Custom Category
    </a>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-transparent py-3">
                <h2 class="h6 fw-bold mb-0">Your Custom Categories</h2>
            </div>
            <div class="card-body p-0">
                @if ($customCategories->isEmpty())
                    <x-empty-state
                        icon="bi-tags"
                        title="No custom categories yet"
                        message="Create custom categories with your own color and icon for personalized tracking."
                        :action-url="route('categories.create')"
                        action-label="Create Category"
                    />
                @else
                    <div class="list-group list-group-flush">
                        @foreach ($customCategories as $category)
                            <div class="list-group-item d-flex justify-content-between align-items-center py-3">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="category-badge border" style="background-color: {{ $category->color }}15; border-color: {{ $category->color }}40 !important; color: {{ $category->color }};">
                                        <i class="bi {{ $category->icon }}"></i>
                                        {{ $category->name }}
                                    </span>
                                    <span class="text-muted small">({{ $category->expenses_count }} expenses)</span>
                                </div>
                                <div class="d-flex gap-1">
                                    <a href="{{ route('categories.edit', $category) }}" class="btn btn-sm btn-outline-primary" title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <button
                                        type="button"
                                        class="btn btn-sm btn-outline-danger"
                                        title="Delete"
                                        data-bs-toggle="modal"
                                        data-bs-target="#deleteConfirmModal"
                                        data-action="{{ route('categories.destroy', $category) }}"
                                        data-message="Delete custom category '{{ $category->name }}'?"
                                    >
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-transparent py-3">
                <h2 class="h6 fw-bold mb-0">Default Categories</h2>
            </div>
            <div class="card-body p-0">
                <div class="list-group list-group-flush">
                    @foreach ($defaultCategories as $category)
                        <div class="list-group-item d-flex justify-content-between align-items-center py-3">
                            <div class="d-flex align-items-center gap-2">
                                <span class="category-badge border" style="background-color: {{ $category->color }}15; border-color: {{ $category->color }}40 !important; color: {{ $category->color }};">
                                    <i class="bi {{ $category->icon }}"></i>
                                    {{ $category->name }}
                                </span>
                            </div>
                            <span class="badge text-bg-light border text-muted">
                                {{ $category->expenses_count }} expenses
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

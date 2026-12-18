@props([
    'icon' => 'bi-inbox',
    'title' => 'Nothing here yet',
    'message' => 'Get started by adding your first item.',
    'actionUrl' => null,
    'actionLabel' => 'Create New',
])

<div class="text-center py-5 px-3">
    <div class="display-5 text-muted mb-3">
        <i class="bi {{ $icon }}"></i>
    </div>
    <h5 class="fw-semibold">{{ $title }}</h5>
    <p class="text-muted mb-3 mx-auto" style="max-width: 420px;">{{ $message }}</p>
    @if ($actionUrl)
        <a href="{{ $actionUrl }}" class="btn btn-primary">
            <i class="bi bi-plus-lg me-1"></i>{{ $actionLabel }}
        </a>
    @endif
</div>

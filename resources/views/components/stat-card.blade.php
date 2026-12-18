@props([
    'title',
    'value',
    'icon' => 'bi-cash-stack',
    'iconBg' => 'bg-primary-subtle text-primary',
    'subtitle' => null,
    'subtitleClass' => 'text-muted',
])

<div class="card stat-card border-0 shadow-sm h-100">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-start">
            <div>
                <p class="text-muted small text-uppercase fw-semibold mb-1">{{ $title }}</p>
                <h3 class="fw-bold mb-1">{{ $value }}</h3>
                @if ($subtitle)
                    <div class="small {{ $subtitleClass }}">
                        {{ $subtitle }}
                    </div>
                @endif
            </div>
            <div class="rounded-3 p-2 fs-4 {{ $iconBg }}">
                <i class="bi {{ $icon }}"></i>
            </div>
        </div>
    </div>
</div>

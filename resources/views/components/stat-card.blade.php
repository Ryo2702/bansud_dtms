@props(['title', 'value', 'icon', 'color' => 'primary', 'description' => ''])

@php
    $colorClasses = [
        'primary' => 'bg-dtms-primary/10 text-dtms-primary',
        'secondary' => 'bg-dtms-secondary/10 text-dtms-secondary',
        'accent' => 'bg-dtms-accent/15 text-dtms-secondary',
        'success' => 'bg-dtms-success/15 text-dtms-secondary',
        'warning' => 'bg-dtms-warning/15 text-dtms-secondary',
        'error' => 'bg-dtms-error/15 text-dtms-secondary',
        'info' => 'bg-dtms-info/15 text-dtms-secondary',
    ];

    $iconClasses = $colorClasses[$color] ?? $colorClasses['primary'];
@endphp

<div class="card overflow-hidden">
    <div class="p-4 sm:p-5">
        <div class="flex items-start justify-between gap-4">
            <div class="min-w-0">
                <p class="text-sm font-medium text-gray-600">{{ $title }}</p>
                <p class="mt-2 text-2xl font-bold text-gray-900 sm:text-3xl">{{ $value }}</p>
            </div>
            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg {{ $iconClasses }}">
                <i data-lucide="{{ $icon }}" class="h-5 w-5"></i>
            </div>
        </div>
        @if($description)
            <p class="mt-4 text-xs text-gray-500">{{ $description }}</p>
        @endif
    </div>
</div>

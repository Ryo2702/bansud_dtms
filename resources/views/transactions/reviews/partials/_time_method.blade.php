{{-- Time Calculation Method Badge --}}
@php
    $workflow = $transaction->workflow;
    $timeMethod = $workflow?->time_calculation_method ?? 'calendar_days';

    $badgeClass = match($timeMethod) {
        'office_days' => 'bg-blue-100 text-blue-800',
        'calendar_days' => 'bg-gray-100 text-gray-800',
        default => 'bg-gray-100 text-gray-800',
    };

    $badgeText = match($timeMethod) {
        'office_days' => 'Business Days',
        'calendar_days' => 'Calendar Days',
        default => 'Calendar Days',
    };

    $icon = match($timeMethod) {
        'office_days' => 'briefcase',
        'calendar_days' => 'calendar',
        default => 'calendar',
    };
@endphp

<div class="inline-flex items-center gap-1 px-2 py-1 text-xs font-medium rounded {{ $badgeClass }}">
    <i data-lucide="{{ $icon }}" class="w-3 h-3"></i>
    <span>{{ $badgeText }}</span>
</div>

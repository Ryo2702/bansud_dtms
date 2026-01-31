@php
    $urgencyConfig = [
        'highly_urgent' => [
            'bg' => 'bg-red-100',
            'text' => 'text-red-800',
            'icon' => 'alert-triangle',
            'label' => 'Highly Urgent',
            'priority' => 1,
        ],
        'urgent' => [
            'bg' => 'bg-orange-100',
            'text' => 'text-orange-800',
            'icon' => 'alert-circle',
            'label' => 'Urgent',
            'priority' => 2,
        ],
        'normal' => [
            'bg' => 'bg-blue-100',
            'text' => 'text-blue-800',
            'icon' => 'info',
            'label' => 'Normal',
            'priority' => 3,
        ],
    ];
    $urgency = $urgency ?? 'normal';
    $urgencyStyle = $urgencyConfig[$urgency] ?? $urgencyConfig['normal'];
@endphp

<span class="inline-flex items-center px-2 py-1 text-xs font-semibold rounded-full {{ $urgencyStyle['bg'] }} {{ $urgencyStyle['text'] }}"
    data-urgency="{{ $urgencyStyle['label'] }}" data-priority="{{ $urgencyStyle['priority'] }}">
    <i data-lucide="{{ $urgencyStyle['icon'] }}" class="w-3 h-3 mr-1"></i>
    {{ $urgencyStyle['label'] }}
</span>

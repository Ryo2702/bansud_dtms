@props(['classification' => 'simple'])

@php
    $colorMap = [
        'simple' => 'badge-success',
        'complex' => 'badge-warning',
        'highly_technical' => 'badge-error',
    ];

    $labelMap = [
        'simple' => 'Simple',
        'complex' => 'Complex',
        'highly_technical' => 'Highly Technical',
    ];

    $classColor = $colorMap[$classification] ?? 'badge-neutral';
    $label = $labelMap[$classification] ?? ucfirst(str_replace('_', ' ', $classification));
@endphp

<span {{ $attributes->merge(['class' => "badge $classColor"]) }}>
    <i data-lucide="layers" class="w-3 h-3 mr-1"></i>
    {{ $label }}
</span>

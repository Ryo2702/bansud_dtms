@props(['classification' => 'simple'])

@php
    $colorMap = [
        'simple' => 'bg-green-100 text-green-800 border-green-300',
        'complex' => 'bg-yellow-100 text-yellow-800 border-yellow-300',
        'highly_technical' => 'bg-red-100 text-red-800 border-red-300',
    ];

    $labelMap = [
        'simple' => 'Simple',
        'complex' => 'Complex',
        'highly_technical' => 'Highly Technical',
    ];

    $classColor = $colorMap[$classification] ?? 'bg-gray-100 text-gray-800 border-gray-300';
    $label = $labelMap[$classification] ?? ucfirst(str_replace('_', ' ', $classification));
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center px-2 py-1 text-xs font-semibold rounded-full border-2 $classColor"]) }}>
    <i data-lucide="layers" class="w-3 h-3 mr-1"></i>
    {{ $label }}
</span>

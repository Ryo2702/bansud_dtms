@php
    $urgencyLevel = $urgency ?? 'normal';
    $config = match($urgencyLevel) {
        'urgent'       => ['label' => 'Urgent',       'classes' => 'bg-amber-100 text-amber-800 ring-amber-600/20'],
        'highly_urgent'=> ['label' => 'Highly Urgent', 'classes' => 'bg-red-100 text-red-800 ring-red-600/20'],
        default        => ['label' => 'Normal',        'classes' => 'bg-gray-100 text-gray-600 ring-gray-500/10'],
    };
@endphp

<span class="inline-flex items-center rounded-md px-2 py-1 text-xs font-medium ring-1 ring-inset {{ $config['classes'] }}">
    {{ $config['label'] }}
</span>

@php
    $urgencyLevel = $urgency ?? 'normal';
    $config = match($urgencyLevel) {
        'urgent'       => ['label' => 'Urgent',       'classes' => 'badge-warning'],
        'highly_urgent'=> ['label' => 'Highly Urgent', 'classes' => 'badge-error'],
        default        => ['label' => 'Normal',        'classes' => 'badge-neutral'],
    };
@endphp

<span class="badge badge-sm {{ $config['classes'] }}">
    {{ $config['label'] }}
</span>

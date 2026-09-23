@props([
    'title' => null,
    'subtitle' => null,
    'compact' => false,
    'id' => null,
    'style' => null,
])

<div {{ $attributes->merge(['class' => 'card ' . ($compact ? 'mb-4' : 'mb-6')]) }}
     @if($id) id="{{ $id }}" @endif
     @if($style) style="{{ $style }}" @endif>
    <div class="card-body p-4 sm:p-5">
        @if ($title)
            <h3 class="card-title {{ $compact ? 'text-base' : 'text-lg' }} mb-4">{{ $title }}
                @if ($subtitle)
                    <div class="badge badge-secondary badge-outline">
                        {{ $subtitle }}
                    </div>
                @endif
            </h3>
        @endif
        {{ $slot }}
    </div>
</div>

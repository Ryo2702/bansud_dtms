{{-- Processing Time Badge — renders from $review->getProcessingTimeBadgeConfig() (single source of truth) --}}
@php
    $config = $review->getProcessingTimeBadgeConfig();
@endphp
<div class="inline-flex flex-col items-start process-time-countdown"
     data-step-due="{{ $config['dueTime'] ?? '' }}"
     data-step-start="{{ $config['startTime'] ?? '' }}"
     data-processing-minutes="{{ $config['expectedMinutes'] ?? 0 }}">
    <span class="process-time-label inline-flex items-center px-2 py-1 text-xs font-semibold rounded-full {{ $config['bg'] }} {{ $config['text'] }}">
        <i data-lucide="{{ $config['icon'] }}" class="w-3 h-3 mr-1"></i>
        <span class="process-time-status">{{ $config['label'] }}</span>
    </span>
    <span class="process-time-detail text-xs {{ $config['text'] }} mt-1 ml-1">
        {{ $config['detail'] }}
        @if($config['additionalInfo'])
            <span class="font-semibold ml-1">{{ $config['additionalInfo'] }}</span>
        @endif
    </span>
</div>

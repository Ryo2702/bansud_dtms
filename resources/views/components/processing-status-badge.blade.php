{{--
    <x-processing-status-badge :reviewer="$reviewer" />

    Unified badge component — single source of truth for the processing
    status decision tree.  Replaces inline logic that was previously
    duplicated across _processing_time_badge, _processing_status_card,
    _processing_status, and _processing_time_details.
--}}
@props(['reviewer'])

@php
    /** @var \App\DataTransferObjects\ProcessingStatusData $ps */
    $ps = app(\App\Services\ProcessingStatusResolver::class)->resolve($reviewer);
@endphp

<div class="inline-flex flex-col items-start process-time-countdown"
     data-step-due="{{ $ps->dueTime ?? '' }}"
     data-step-start="{{ $ps->startTime ?? '' }}"
     data-processing-minutes="{{ $ps->expectedMinutes }}">
    <span class="process-time-label inline-flex items-center px-2 py-1 text-xs font-semibold rounded-full {{ $ps->bg }} {{ $ps->text }}">
        <i data-lucide="{{ $ps->icon }}" class="w-3 h-3 mr-1"></i>
        <span class="process-time-status">{{ $ps->label }}</span>
    </span>
    <span class="process-time-detail text-xs {{ $ps->text }} mt-1 ml-1">
        {{ $ps->detail }}
        @if($ps->additionalInfo)
            <span class="font-semibold ml-1">{{ $ps->additionalInfo }}</span>
        @endif
    </span>
</div>

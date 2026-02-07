{{-- Processing Time Badge --}}
<div class="space-y-1">
    {{-- Show effective processing time if completed --}}
    @if($review->actual_processing_minutes)
        <div class="flex items-center gap-2">
            <span class="badge {{ $review->getProcessingTimeBadgeClass() }} badge-sm gap-1">
                <i data-lucide="timer" class="w-3 h-3"></i>
                {{ $review->getFormattedProcessingTime() }}
            </span>
            @if($review->total_paused_minutes > 0)
                <span class="badge badge-ghost badge-sm gap-1" title="Paused Time">
                    <i data-lucide="pause" class="w-3 h-3"></i>
                    @php
                        $pausedHours = (int)floor($review->total_paused_minutes / 60);
                        $pausedMinutes = (int)($review->total_paused_minutes % 60);
                    @endphp
                    @if($pausedHours > 0){{ $pausedHours }}h @endif{{ $pausedMinutes }}m
                </span>
            @endif
        </div>
    {{-- Show current processing time if in progress --}}
    @elseif($review->started_processing_at && !$review->is_processing_paused && $review->status === 'pending')
        @php
            $currentMinutes = $review->started_processing_at->diffInMinutes(now());
            $totalMinutes = (int)(($review->accumulated_processing_minutes ?? 0) + $currentMinutes);
            $effectiveMinutes = (int)($totalMinutes - ($review->total_paused_minutes ?? 0));
            $hours = (int)floor($effectiveMinutes / 60);
            $minutes = (int)($effectiveMinutes % 60);
            $expectedMinutes = (int)($review->expected_processing_minutes ?? 30);
            $isOverdue = $effectiveMinutes > $expectedMinutes;
        @endphp
        <div class="flex items-center gap-2">
            <span class="badge {{ $isOverdue ? 'badge-error' : 'badge-info' }} badge-sm gap-1 animate-pulse">
                <i data-lucide="play" class="w-3 h-3"></i>
                @if($hours > 0){{ $hours }}h @endif{{ $minutes }}m
            </span>
            <span class="text-xs text-gray-500">
                / {{ $expectedMinutes }}m
            </span>
        </div>
    {{-- Show accumulated time if paused --}}
    @elseif($review->accumulated_processing_minutes > 0 && $review->is_processing_paused)
        @php
            $hours = (int)floor($review->accumulated_processing_minutes / 60);
            $minutes = (int)($review->accumulated_processing_minutes % 60);
        @endphp
        <div class="flex items-center gap-2">
            <span class="badge badge-warning badge-sm gap-1">
                <i data-lucide="pause-circle" class="w-3 h-3"></i>
                @if($hours > 0){{ $hours }}h @endif{{ $minutes }}m
            </span>
            <span class="text-xs text-gray-500">Paused</span>
        </div>
    {{-- Not started yet --}}
    @else
        <span class="badge badge-ghost badge-sm gap-1">
            <i data-lucide="clock" class="w-3 h-3"></i>
            Not Started
        </span>
    @endif

    {{-- Show indicators --}}
    <div class="flex gap-1">
        @if($review->has_been_returned)
            <span class="badge badge-xs badge-warning gap-1" title="Previously returned">
                <i data-lucide="rotate-ccw" class="w-2 h-2"></i>
                Returned
            </span>
        @endif
        @if($review->original_started_processing_at && $review->started_processing_at &&
            $review->original_started_processing_at->timestamp !== $review->started_processing_at->timestamp)
            <span class="badge badge-xs badge-info gap-1" title="Resumed after pause">
                <i data-lucide="play-circle" class="w-2 h-2"></i>
                Resumed
            </span>
        @endif
    </div>
</div>

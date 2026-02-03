{
@php
    $currentStatus = $review->getCurrentProcessingTimeStatus();
    $currentMinutes = $review->getCurrentProcessingMinutes();

    if ($review->status !== 'pending') {
        // For completed reviews, use the recorded processing time
        $statusClass = $review->getProcessingTimeBadgeClass();
        $statusLabel = $review->getProcessingTimeLabel();
        $timeDisplay = $review->getFormattedProcessingTime();
    } elseif ($review->received_status === 'pending') {
        // Transaction not yet received
        $statusClass = 'badge-ghost';
        $statusLabel = 'Pending Receipt';
        $timeDisplay = null;
    } elseif ($review->received_status === 'not_received') {
        // Transaction marked as not received
        $statusClass = 'badge-ghost';
        $statusLabel = 'Not Received';
        $timeDisplay = null;
    } elseif ($currentStatus && $currentMinutes !== null) {
        // For ongoing reviews, calculate current status
        $statusClass = match($currentStatus) {
            'on_time' => 'badge-success',
            'beyond_processing' => 'badge-warning',
            'overdue' => 'badge-error',
            default => 'badge-ghost'
        };
        $statusLabel = match($currentStatus) {
            'on_time' => 'On Time',
            'beyond_processing' => 'Beyond Processing',
            'overdue' => 'Overdue',
            default => 'Not Started'
        };

        // Format current time
        $hours = floor($currentMinutes / 60);
        $minutes = $currentMinutes % 60;
        $timeDisplay = $hours > 0 ? sprintf('%dh %dm', $hours, $minutes) : sprintf('%dm', $minutes);
    } else {
        // Received but timer not started (shouldn't happen with proper flow)
        $statusClass = 'badge-ghost';
        $statusLabel = 'Not Started';
        $timeDisplay = null;
    }
@endphp

<div class="flex flex-col gap-1">
    <span class="badge {{ $statusClass }} text-xs">
        @if($currentStatus === 'on_time')
            <i data-lucide="check-circle" class="w-3 h-3 mr-1"></i>
        @elseif($currentStatus === 'beyond_processing')
            <i data-lucide="clock" class="w-3 h-3 mr-1"></i>
        @elseif($currentStatus === 'overdue')
            <i data-lucide="alert-circle" class="w-3 h-3 mr-1"></i>
        @elseif($statusLabel === 'Pending Receipt')
            <i data-lucide="inbox" class="w-3 h-3 mr-1"></i>
        @elseif($statusLabel === 'Not Received')
            <i data-lucide="x-circle" class="w-3 h-3 mr-1"></i>
        @endif
        {{ $statusLabel }}
    </span>
    @if($timeDisplay)
        <span class="text-xs text-gray-500">{{ $timeDisplay }}</span>
    @endif
</div>

@php
    use App\Services\GracePeriodService;
    use App\Services\TimeController;

    $isGracePeriodActive = false;
    $remainingMinutes = null;
    $gracePeriodEndsAt = null;
    $autoReceived = $review->auto_received ?? false;

    if ($review->grace_period_ends_at) {
        $isGracePeriodActive = GracePeriodService::isGracePeriodActive($review);
        $remainingMinutes = GracePeriodService::getRemainingGracePeriod($review);
        $gracePeriodEndsAt = is_string($review->grace_period_ends_at)
            ? \Carbon\Carbon::parse($review->grace_period_ends_at)
            : $review->grace_period_ends_at;
    }
@endphp

<div class="text-sm">
    @if ($autoReceived)
        {{-- Already auto-received --}}
        <div class="flex items-center gap-1 text-dtms-primary">
            <i data-lucide="zap" class="w-4 h-4"></i>
            <span class="font-semibold">Auto-Received</span>
        </div>
        <div class="text-xs text-gray-500 mt-0.5">
            {{ $review->auto_received_at?->format('M d, h:i A') }}
        </div>
    @elseif ($review->received_status === 'received')
        {{-- Manually received --}}
        <div class="flex items-center gap-1 text-dtms-success">
            <i data-lucide="check-circle" class="w-4 h-4"></i>
            <span class="font-semibold">Received</span>
        </div>
        <div class="text-xs text-gray-500 mt-0.5">
            {{ $review->received_at?->format('M d, h:i A') }}
        </div>
    @elseif ($isGracePeriodActive && $remainingMinutes !== null)
        {{-- Grace period active with countdown --}}
        <div class="flex items-center gap-1 text-dtms-warning">
            <i data-lucide="timer" class="w-4 h-4"></i>
            <span class="font-semibold">Grace Period</span>
        </div>
        <div class="mt-0.5 font-mono text-xs font-bold text-dtms-warning"
             data-grace-countdown="{{ $gracePeriodEndsAt->timestamp }}"
             data-review-id="{{ $review->id }}">
            <span class="countdown-display">{{ gmdate('H:i:s', (int) floor($remainingMinutes * 60)) }}</span>
        </div>
        <div class="text-xs text-gray-500 mt-0.5">
            Auto-receive at {{ $gracePeriodEndsAt->format('h:i A') }}
        </div>
    @elseif ($review->grace_period_ends_at && !$isGracePeriodActive)
        {{-- Grace period expired but not yet processed --}}
        <div class="flex items-center gap-1 text-dtms-error">
            <i data-lucide="clock-alert" class="w-4 h-4"></i>
            <span class="font-semibold">Expired</span>
        </div>
        <div class="text-xs text-gray-500 mt-0.5">
            Processing...
        </div>
    @else
        {{-- No grace period set --}}
        <div class="text-gray-400">
            <i data-lucide="minus" class="w-4 h-4"></i>
        </div>
    @endif
</div>

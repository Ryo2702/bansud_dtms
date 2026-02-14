{{-- Process Time Badge --}}
@php
    $isReceivedByReviewer = $review->received_status === 'received';
    $isPaused = $review->is_processing_paused ?? false;
    $hasBeenReturned = $review->has_been_returned ?? false;
    
    // Check if paused for non-working day
    $isPausedForNonWorkingDay = false;
    if ($isReceivedByReviewer && !$isPaused) {
        $workflow = $review->transaction->workflow;
        $timeMethod = $workflow ? $workflow->time_calculation_method : 'calendar_days';
        if ($timeMethod === 'office_days' && isNonWorkingDay()) {
            $isPausedForNonWorkingDay = true;
        }
    }

    if (!$isReceivedByReviewer) {
        $statusConfig = [
            'bg' => 'bg-purple-100',
            'text' => 'text-purple-800',
            'icon' => 'inbox',
            'label' => 'Not Received',
            'detail' => 'Awaiting receipt',
            'additionalInfo' => null
        ];
    } elseif ($isPausedForNonWorkingDay) {
        // Show paused for non-working day
        $statusConfig = [
            'bg' => 'bg-orange-100',
            'text' => 'text-orange-800',
            'icon' => 'pause-circle',
            'label' => '⏸️ Paused',
            'detail' => 'Non-Working Day',
            'additionalInfo' => 'Timer stopped'
        ];
    } elseif ($isPaused) {
        // Show paused status (e.g., returned to originator)
        $statusConfig = [
            'bg' => 'bg-yellow-100',
            'text' => 'text-yellow-800',
            'icon' => 'pause-circle',
            'label' => '⏸️ Paused',
            'detail' => 'Waiting for resubmission',
            'additionalInfo' => $hasBeenReturned ? '(Returned)' : null
        ];
    } elseif (!$review->started_processing_at) {
        $statusConfig = [
            'bg' => 'bg-blue-100',
            'text' => 'text-blue-800',
            'icon' => 'package-check',
            'label' => 'Received',
            'detail' => 'Awaiting Review',
            'additionalInfo' => null
        ];
    } elseif ($review->actual_processing_minutes) {
        // Completed review - show final processing time
        $expectedMinutes = $review->expected_processing_minutes ?? 30;
        $isOverdue = $review->actual_processing_minutes > $expectedMinutes;

        $hours = (int) floor($review->actual_processing_minutes / 60);
        $minutes = (int) floor($review->actual_processing_minutes % 60);

        if ($hours > 0) {
            $detail = $hours . 'h ' . $minutes . 'm total';
        } else {
            $detail = $minutes . 'm total';
        }

        $statusConfig = [
            'bg' => $isOverdue ? 'bg-red-100' : 'bg-green-100',
            'text' => $isOverdue ? 'text-red-800' : 'text-green-800',
            'icon' => $isOverdue ? 'alert-triangle' : 'check-circle',
            'label' => $isOverdue ? 'Overdue' : 'On Time',
            'detail' => $detail,
            'additionalInfo' => $hasBeenReturned ? '(Resubmitted)' : null
        ];
    } else {
        // In progress - calculate countdown respecting office_days if applicable
        $now = system_now();
        $stepStartTime = $review->started_processing_at;
        $expectedMinutes = $review->expected_processing_minutes ?? 30;
        
        // Check if workflow uses office_days
        $workflow = $review->transaction->workflow;
        $timeMethod = $workflow ? $workflow->time_calculation_method : 'calendar_days';
        
        if ($timeMethod === 'office_days') {
            // For office_days, use effective processing time
            $processingTimeService = app(\App\Services\ProcessingTimeService::class);
            $effectiveMinutes = $processingTimeService->getEffectiveProcessingMinutes($review) ?? 0;
            $minutesRemaining = $expectedMinutes - $effectiveMinutes;
            $isOverdue = $effectiveMinutes > $expectedMinutes;
        } else {
            // For calendar_days, use simple time calculation
            $stepDueTime = $stepStartTime->copy()->addMinutes($expectedMinutes);
            $minutesRemaining = (int) floor($now->diffInMinutes($stepDueTime, false));
            $isOverdue = $minutesRemaining < 0;
        }

        if ($isOverdue) {
            $overdueMinutes = abs($minutesRemaining);
            $overdueHours = (int) floor($overdueMinutes / 60);
            $overdueMins = (int) floor($overdueMinutes % 60);
            $overdueDays = (int) floor($overdueHours / 24);

            if ($overdueDays > 0) {
                $detail = $overdueDays . 'd ' . ($overdueHours % 24) . 'h overdue';
            } elseif ($overdueHours > 0) {
                $detail = $overdueHours . 'h ' . $overdueMins . 'm overdue';
            } else {
                $detail = $overdueMins . 'm overdue';
            }

            $statusConfig = [
                'bg' => 'bg-red-100',
                'text' => 'text-red-800',
                'icon' => 'alert-triangle',
                'label' => 'Overdue',
                'detail' => $detail,
                'additionalInfo' => $hasBeenReturned ? '(Resubmitted)' : null
            ];
        } else {
            $remainingHours = (int) floor($minutesRemaining / 60);
            $remainingMins = (int) floor($minutesRemaining % 60);
            $remainingDays = (int) floor($remainingHours / 24);

            if ($remainingDays > 0) {
                $detail = $remainingDays . 'd ' . ($remainingHours % 24) . 'h left';
            } elseif ($remainingHours > 0) {
                $detail = $remainingHours . 'h ' . $remainingMins . 'm left';
            } else {
                $detail = $remainingMins . 'm left';
            }

            $statusConfig = [
                'bg' => 'bg-green-100',
                'text' => 'text-green-800',
                'icon' => 'check-circle',
                'label' => 'On Time',
                'detail' => $detail,
                'additionalInfo' => $hasBeenReturned ? '(Resubmitted)' : null
            ];
        }
    }
@endphp
<div class="inline-flex flex-col items-start process-time-countdown"
     data-step-due="{{ isset($stepDueTime) ? $stepDueTime->toIso8601String() : '' }}"
     data-step-start="{{ isset($stepStartTime) ? $stepStartTime->toIso8601String() : '' }}"
     data-processing-minutes="{{ $expectedMinutes ?? 0 }}">
    <span class="process-time-label inline-flex items-center px-2 py-1 text-xs font-semibold rounded-full {{ $statusConfig['bg'] }} {{ $statusConfig['text'] }}">
        <i data-lucide="{{ $statusConfig['icon'] }}" class="w-3 h-3 mr-1"></i>
        <span class="process-time-status">{{ $statusConfig['label'] }}</span>
    </span>
    <span class="process-time-detail text-xs {{ $statusConfig['text'] }} mt-1 ml-1">
        {{ $statusConfig['detail'] }}
        @if($statusConfig['additionalInfo'])
            <span class="font-semibold ml-1">{{ $statusConfig['additionalInfo'] }}</span>
        @endif
    </span>
</div>

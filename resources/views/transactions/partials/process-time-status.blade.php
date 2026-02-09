@php
    $currentReviewer = $transaction->currentReviewer;
@endphp

@if ($transaction->transaction_status === 'completed')
    @php
        $isReceivedByOrigin = $transaction->receiving_status === 'received';
    @endphp
    @if ($isReceivedByOrigin)
        <span class="inline-flex items-center px-2 py-1 text-xs font-semibold rounded-full bg-blue-100 text-blue-800">
            <i data-lucide="check-check" class="w-3 h-3 mr-1"></i>
            Completed
        </span>
    @else
        <div class="inline-flex flex-col items-start">
            <span class="inline-flex items-center px-2 py-1 text-xs font-semibold rounded-full bg-orange-100 text-orange-800">
                <i data-lucide="package" class="w-3 h-3 mr-1"></i>
                Not Received
            </span>
            <span class="text-xs text-orange-700 mt-1 ml-1">
                By origin dept
            </span>
        </div>
    @endif
@elseif ($transaction->transaction_status === 'cancelled')
    <span class="inline-flex items-center px-2 py-1 text-xs font-semibold rounded-full bg-gray-100 text-gray-800">
        <i data-lucide="x-circle" class="w-3 h-3 mr-1"></i>
        Cancelled
    </span>
@elseif ($transaction->transaction_status === 'in_progress')
    @php
        $isReceivedByReviewer = $currentReviewer && $currentReviewer->received_status === 'received';

        if (!$isReceivedByReviewer) {
            $statusConfig = [
                'bg' => 'bg-purple-100',
                'text' => 'text-purple-800',
                'icon' => 'inbox',
                'label' => 'Not Received',
                'detail' => 'By current reviewer'
            ];
        } elseif (!$currentReviewer->started_processing_at) {
            $statusConfig = [
                'bg' => 'bg-blue-100',
                'text' => 'text-blue-800',
                'icon' => 'package-check',
                'label' => 'Received',
                'detail' => 'Awaiting Review'
            ];
        } else {
            // Only calculate processing time if received
            $now = system_now();
            $stepStartTime = $currentReviewer->started_processing_at;
            $expectedProcessingMinutes = $currentReviewer->expected_processing_minutes ?? 30;
            $stepDueTime = $stepStartTime->copy()->addMinutes($expectedProcessingMinutes);

            $minutesRemaining = (int) round($now->diffInMinutes($stepDueTime, false));
            $isOverdue = $minutesRemaining < 0;

            if ($isOverdue) {
                $overdueMinutes = abs($minutesRemaining);
                $overdueHours = (int) floor($overdueMinutes / 60);
                $overdueMins = $overdueMinutes % 60;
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
                    'detail' => $detail
                ];
            } else {
                $remainingHours = (int) floor($minutesRemaining / 60);
                $remainingMins = $minutesRemaining % 60;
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
                    'detail' => $detail
                ];
            }
        }
    @endphp
    <div class="inline-flex flex-col items-start process-time-countdown"
         data-step-due="{{ isset($stepDueTime) ? $stepDueTime->toIso8601String() : '' }}"
         data-step-start="{{ isset($stepStartTime) ? $stepStartTime->toIso8601String() : '' }}"
         data-processing-minutes="{{ $expectedProcessingMinutes ?? 0 }}">
        <span class="process-time-label inline-flex items-center px-2 py-1 text-xs font-semibold rounded-full {{ $statusConfig['bg'] }} {{ $statusConfig['text'] }}">
            <i data-lucide="{{ $statusConfig['icon'] }}" class="w-3 h-3 mr-1"></i>
            <span class="process-time-status">{{ $statusConfig['label'] }}</span>
        </span>
        <span class="process-time-detail text-xs {{ $statusConfig['text'] }} mt-1 ml-1">
            {{ $statusConfig['detail'] }}
        </span>
    </div>
@endif

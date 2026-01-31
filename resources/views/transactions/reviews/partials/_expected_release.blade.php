@php
    $expectedRelease = null;
    if ($transaction->workflow && $transaction->created_at) {
        $totalProcessingMinutes = 0;
        $workflowSteps = $transaction->workflow_snapshot['steps'] ?? $transaction->workflow->getWorkflowSteps();

        foreach ($workflowSteps as $step) {
            $processTimeValue = $step['process_time_value'] ?? 0;
            $processTimeUnit = $step['process_time_unit'] ?? 'days';

            switch ($processTimeUnit) {
                case 'minutes':
                    $totalProcessingMinutes += $processTimeValue;
                    break;
                case 'hours':
                    $totalProcessingMinutes += $processTimeValue * 60;
                    break;
                case 'days':
                    $totalProcessingMinutes += $processTimeValue * 1440;
                    break;
                case 'weeks':
                    $totalProcessingMinutes += $processTimeValue * 10080;
                    break;
            }
        }

        $expectedRelease = $transaction->created_at->copy()->addMinutes($totalProcessingMinutes);
    }
@endphp

@if ($expectedRelease)
    <div class="text-sm">
        <i data-lucide="calendar-check" class="w-3 h-3 inline mr-1 text-blue-400"></i>
        {{ $expectedRelease->format('M d, Y') }}
    </div>
    <div class="text-xs text-gray-500">{{ $expectedRelease->format('h:i A') }}</div>
@else
    <span class="text-gray-400">N/A</span>
@endif

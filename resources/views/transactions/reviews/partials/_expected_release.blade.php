@php
    $expectedRelease = null;
    if ($transaction->workflow && $transaction->created_at) {
        $totalProcessingMinutes = 0;
        $workflowSteps = $transaction->workflowSteps;

        foreach ($workflowSteps as $step) {
            $totalProcessingMinutes += $step['expected_processing_minutes'] ?? 0;
        }

        $expectedRelease = $transaction->created_at->copy()->addMinutes($totalProcessingMinutes);
    }
@endphp

@if ($expectedRelease)
    <div class="text-sm">
        <i data-lucide="calendar-check" class="mr-1 inline h-3 w-3 text-dtms-primary"></i>
        {{ $expectedRelease->format('M d, Y') }}
    </div>
    <div class="text-xs text-gray-500">{{ $expectedRelease->format('h:i A') }}</div>
@else
    <span class="text-gray-400">N/A</span>
@endif

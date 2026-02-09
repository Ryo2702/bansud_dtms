@if ($transaction->current_workflow_step !== null)
    @php
        $workflowSteps = $transaction->workflow_snapshot['steps'] ?? $transaction->workflow->getWorkflowSteps();
        $totalSteps = count($workflowSteps);
    @endphp
    <div class="text-sm">
        <span class="font-medium">{{ $transaction->current_workflow_step }}</span> / {{ $totalSteps }}
    </div>
    <div class="w-full bg-gray-200 rounded-full h-2 mt-1">
        <div class="bg-blue-600 h-2 rounded-full"
            style="width: {{ round(($transaction->current_workflow_step / $totalSteps) * 100, 2) }}%">
        </div>
    </div>
@else
    <span class="text-sm text-gray-500">N/A</span>
@endif

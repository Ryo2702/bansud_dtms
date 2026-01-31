@if ($transaction->current_workflow_step !== null)
    @php
        $currentStepIndex = $transaction->current_workflow_step - 1;
        $workflowSteps = $transaction->workflow_snapshot['steps'] ?? $transaction->workflow->getWorkflowSteps();
        $currentStepData = $workflowSteps[$currentStepIndex] ?? null;
        $currentStepDept = $currentStepData['department_name'] ?? 'Unknown';
    @endphp
    <div class="text-sm font-medium">Step {{ $transaction->current_workflow_step }}</div>
    <div class="text-xs text-gray-500">{{ $currentStepDept }}</div>
@else
    <span class="text-gray-400">-</span>
@endif

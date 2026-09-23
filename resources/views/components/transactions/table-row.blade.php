@props(['transaction', 'tab', 'classificationLabels', 'timeCalculationLabels'])

@php
    $workflowSteps = $transaction->workflow_snapshot['steps'] ?? $transaction->workflow->getWorkflowSteps();
    $totalSteps = count($workflowSteps);

    $displayStep = $transaction->current_workflow_step;
    if (str_starts_with($transaction->current_state, 'returned_to_')) {
        $lastRejectedReviewer = $transaction->reviewers()
            ->where('status', 'returned')
            ->latest('reviewed_at')
            ->first();

        if ($lastRejectedReviewer && $lastRejectedReviewer->department_id) {
            foreach ($workflowSteps as $stepIndex => $step) {
                if ($step['department_id'] == $lastRejectedReviewer->department_id) {
                    $displayStep = $stepIndex + 1;
                    break;
                }
            }
        }
    }
@endphp

<tr class="border-b hover:bg-gray-50 transition-colors">
    {{-- TS# --}}
    <td class="px-4 py-3">
        <a href="{{ route('transactions.show', $transaction) }}" class="font-mono text-sm text-dtms-primary hover:underline">
            {{ $transaction->workflow_id }}
        </a>
        @if (str_starts_with($transaction->current_state, 'returned_to_'))
            <div class="mt-1">
                <span class="badge badge-error badge-sm">
                    <i data-lucide="alert-circle" class="w-3 h-3 mr-1"></i>
                    Action Required
                </span>
            </div>
        @endif
    </td>

    {{-- Document Tracking Number --}}
    <td class="px-4 py-3">
        <a href="{{ route('transactions.show', $transaction) }}" class="font-mono text-sm text-dtms-primary hover:underline">
            {{ $transaction->transaction_code }}
        </a>
    </td>

    {{-- Transaction Type --}}
    <td class="px-4 py-3">
        <div class="font-medium text-sm">
            {{ $transaction->workflow->transaction_name ?? ($transaction->transactionType->name ?? 'N/A') }}
        </div>
    </td>

    {{-- Classification --}}
    <td class="px-4 py-3">
        @if($transaction->workflow && $transaction->workflow->classification)
            @php
                $classification = $transaction->workflow->classification;
                $classColor = match($classification) {
                    'simple' => 'badge-success',
                    'complex' => 'badge-warning',
                    'highly_technical' => 'badge-error',
                    default => 'badge-neutral',
                };
            @endphp
            <span class="badge {{ $classColor }}">
                <i data-lucide="layers" class="w-3 h-3 mr-1"></i>
                {{ $classificationLabels[$classification] ?? ucfirst($classification) }}
            </span>
        @else
            <span class="text-sm text-gray-400">-</span>
        @endif
    </td>

    {{-- Requested By --}}
    <td class="px-4 py-3">
        @include('transactions.reviews.partials._requested_by', ['transaction' => $transaction])
    </td>
    {{-- Status --}}
    <td class="px-4 py-3">
        @php
            $statusConfig = [
                'in_progress' => ['class' => 'badge-primary', 'label' => 'In Progress'],
                'completed' => ['class' => 'badge-success', 'label' => 'Completed'],
                'cancelled' => ['class' => 'badge-neutral', 'label' => 'Cancelled'],
            ];

            $status = $transaction->transaction_status;
            if (str_starts_with($transaction->current_state, 'returned_to_')) {
                $config = ['class' => 'badge-error', 'label' => 'Returned'];
            } else {
                $config = $statusConfig[$status] ?? ['class' => 'badge-neutral', 'label' => ucfirst($status)];
            }
        @endphp
        <span class="badge {{ $config['class'] }}" data-status="{{ $config['label'] }}">
            {{ $config['label'] }}
        </span>
    </td>

    {{-- Current Step --}}
    <td class="px-4 py-3">
        @if ($transaction->current_workflow_step !== null && $transaction->department)
            <div class="text-sm font-medium">{{ $transaction->department->name }}</div>
            @if ($transaction->currentReviewer)
                <div class="text-xs text-gray-500">{{ $transaction->currentReviewer->name }}</div>
            @endif
        @else
            <span class="text-sm text-gray-500">-</span>
        @endif
    </td>

    {{-- Urgency --}}
    <td class="px-4 py-3">
        <x-status-badge :status="$transaction->level_of_urgency ?? 'normal'" :labels="[
            'normal' => 'Normal',
            'urgent' => 'Urgent',
            'highly_urgent' => 'Highly Urgent',
        ]" :variants="[
            'normal' => 'badge-ghost',
            'urgent' => 'badge-warning',
            'highly_urgent' => 'badge-error',
        ]" />
    </td>

    {{-- Created --}}
    <td class="px-4 py-3" data-created_at="{{ $transaction->created_at->toIso8601String() }}">
        <div class="text-sm">{{ $transaction->created_at->format('M d, Y') }}</div>
        <div class="text-xs text-gray-500">{{ $transaction->created_at->format('h:i A') }}</div>
    </td>

    {{-- Process Time Status --}}
    <td class="px-4 py-3">
        @include('transactions.partials.process-time-status', ['transaction' => $transaction])
    </td>

    {{-- Actions --}}
    <td class="px-4 py-3">
        @include('transactions.partials.row-actions', ['transaction' => $transaction, 'tab' => $tab])
    </td>
</tr>

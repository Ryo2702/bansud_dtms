@props(['transaction', 'tab', 'classificationLabels', 'timeCalculationLabels'])

@php
    $workflowSteps = $transaction->workflow_snapshot['steps'] ?? $transaction->workflow->getWorkflowSteps();
    $totalSteps = count($workflowSteps);

    $displayStep = $transaction->current_workflow_step;
    if (str_starts_with($transaction->current_state, 'returned_to_')) {
        $lastRejectedReviewer = $transaction->reviewers()
            ->where('status', 're_submit')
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
        <a href="{{ route('transactions.show', $transaction) }}" class="font-mono text-sm text-blue-600 hover:underline">
            {{ $transaction->workflow_id }}
        </a>
        @if (str_starts_with($transaction->current_state, 'returned_to_'))
            <div class="mt-1">
                <span class="inline-flex items-center px-2 py-1 text-xs font-semibold text-red-800 bg-red-100 rounded-full">
                    <i data-lucide="alert-circle" class="w-3 h-3 mr-1"></i>
                    Action Required
                </span>
            </div>
        @endif
    </td>

    {{-- Document Tracking Number --}}
    <td class="px-4 py-3">
        <a href="{{ route('transactions.show', $transaction) }}" class="font-mono text-sm text-blue-600 hover:underline">
            {{ $transaction->transaction_code }}
        </a>
    </td>

    {{-- Transaction Type --}}
    <td class="px-4 py-3">
        <div class="font-medium text-sm">
            {{ $transaction->workflow->transaction_name ?? ($transaction->transactionType->name ?? 'N/A') }}
        </div>
        @if($transaction->workflow && $transaction->workflow->allow_step_skipping)
            <div class="mt-1">
                <span class="inline-flex items-center px-2 py-0.5 text-xs font-semibold rounded-full bg-orange-100 text-orange-800">
                    <i data-lucide="skip-forward" class="w-3 h-3 mr-1"></i>
                    Step Skip
                </span>
            </div>
        @endif
    </td>

    {{-- Classification --}}
    <td class="px-4 py-3">
        @if($transaction->workflow && $transaction->workflow->classification)
            @php
                $classification = $transaction->workflow->classification;
                $classColor = match($classification) {
                    'simple' => 'bg-green-100 text-green-800',
                    'complex' => 'bg-yellow-100 text-yellow-800',
                    'highly_technical' => 'bg-red-100 text-red-800',
                    default => 'bg-gray-100 text-gray-800',
                };
            @endphp
            <span class="inline-flex items-center px-2 py-1 text-xs font-semibold rounded-full {{ $classColor }}">
                <i data-lucide="layers" class="w-3 h-3 mr-1"></i>
                {{ $classificationLabels[$classification] ?? ucfirst($classification) }}
            </span>
        @else
            <span class="text-sm text-gray-400">-</span>
        @endif
    </td>

    {{-- Time Calculation Method --}}
    <td class="px-4 py-3">
        @if($transaction->workflow && $transaction->workflow->time_calculation_method)
            @php
                $timeMethod = $transaction->workflow->time_calculation_method;
                $timeColor = match($timeMethod) {
                    'office_days' => 'bg-blue-100 text-blue-800',
                    'calendar_days' => 'bg-purple-100 text-purple-800',
                    'working_hours' => 'bg-indigo-100 text-indigo-800',
                    default => 'bg-gray-100 text-gray-800',
                };
                $timeIcon = match($timeMethod) {
                    'office_days' => 'briefcase',
                    'calendar_days' => 'calendar',
                    'working_hours' => 'clock',
                    default => 'clock',
                };
            @endphp
            <span class="inline-flex items-center px-2 py-1 text-xs font-semibold rounded-full {{ $timeColor }}">
                <i data-lucide="{{ $timeIcon }}" class="w-3 h-3 mr-1"></i>
                {{ $timeCalculationLabels[$timeMethod] ?? ucwords(str_replace('_', ' ', $timeMethod)) }}
            </span>
        @else
            <span class="text-sm text-gray-400">-</span>
        @endif
    </td>

    {{-- Requested By --}}
    <td class="px-4 py-3">
        @if ($transaction->requested_by_staff_id && $transaction->requestedByStaff)
            <div class="font-medium text-sm">{{ $transaction->requestedByStaff->full_name }}</div>
            <div class="text-xs text-gray-500">{{ $transaction->requestedByStaff->position ?? 'Staff' }}</div>
        @elseif ($transaction->requester)
            <div class="font-medium text-sm">{{ $transaction->requester->name }}</div>
            <div class="text-xs text-gray-500">{{ $transaction->requester->email }}</div>
        @else
            <div class="font-medium text-sm">{{ $transaction->creator->name ?? 'N/A' }}</div>
            <div class="text-xs text-gray-500">{{ $transaction->creator->email ?? '' }}</div>
        @endif
    </td>

    {{-- Workflow --}}
    <td class="px-4 py-3">
        @if ($transaction->current_workflow_step !== null)
            <div class="text-sm">
                <span class="font-medium">{{ $displayStep }}</span> / {{ $totalSteps }}
                @if (str_starts_with($transaction->current_state, 'returned_to_'))
                    <div class="text-xs text-red-600 mt-1">
                        <i data-lucide="corner-down-left" class="w-3 h-3 inline"></i>
                        Awaiting resubmission
                    </div>
                @endif
            </div>
            <div class="w-full bg-gray-200 rounded-full h-2 mt-1">
                <div class="bg-blue-600 h-2 rounded-full" style="width: {{ round(($displayStep / $totalSteps) * 100, 2) }}%"></div>
            </div>
        @else
            <span class="text-sm text-gray-500">N/A</span>
        @endif
    </td>

    {{-- Status --}}
    <td class="px-4 py-3">
        @php
            $statusConfig = [
                'in_progress' => ['bg' => 'bg-blue-100', 'text' => 'text-blue-800', 'label' => 'In Progress'],
                'completed' => ['bg' => 'bg-green-100', 'text' => 'text-green-800', 'label' => 'Completed'],
                'cancelled' => ['bg' => 'bg-gray-100', 'text' => 'text-gray-800', 'label' => 'Cancelled'],
            ];

            $status = $transaction->transaction_status;
            if (str_starts_with($transaction->current_state, 'returned_to_')) {
                $config = ['bg' => 'bg-red-100', 'text' => 'text-red-800', 'label' => 'Returned'];
            } else {
                $config = $statusConfig[$status] ?? ['bg' => 'bg-gray-100', 'text' => 'text-gray-800', 'label' => ucfirst($status)];
            }
        @endphp
        <span class="inline-flex items-center px-2 py-1 text-xs font-semibold rounded-full {{ $config['bg'] }} {{ $config['text'] }}" data-status="{{ $config['label'] }}">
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
        @php
            $urgencyConfig = [
                'highly_urgent' => ['bg' => 'bg-red-100', 'text' => 'text-red-800', 'icon' => 'alert-triangle', 'label' => 'Highly Urgent'],
                'urgent' => ['bg' => 'bg-orange-100', 'text' => 'text-orange-800', 'icon' => 'alert-circle', 'label' => 'Urgent'],
                'normal' => ['bg' => 'bg-blue-100', 'text' => 'text-blue-800', 'icon' => 'info', 'label' => 'Normal'],
            ];
            $urgency = $transaction->level_of_urgency ?? 'normal';
            $urgencyStyle = $urgencyConfig[$urgency] ?? $urgencyConfig['normal'];
        @endphp
        <span class="inline-flex items-center px-2 py-1 text-xs font-semibold rounded-full {{ $urgencyStyle['bg'] }} {{ $urgencyStyle['text'] }}" data-urgency="{{ $urgencyStyle['label'] }}">
            <i data-lucide="{{ $urgencyStyle['icon'] }}" class="w-3 h-3 mr-1"></i>
            {{ $urgencyStyle['label'] }}
        </span>
    </td>

    {{-- Created --}}
    <td class="px-4 py-3" data-created_at="{{ $transaction->created_at->toIso8601String() }}">
        <div class="text-sm">{{ $transaction->created_at->format('M d, Y') }}</div>
        <div class="text-xs text-gray-500">{{ $transaction->created_at->format('h:i A') }}</div>
    </td>

    {{-- Due Date --}}
    <td class="px-4 py-3" data-due_date="{{ $transaction->due_date ? $transaction->due_date->toIso8601String() : '' }}">
        @if ($transaction->due_date)
            <div class="text-sm">{{ $transaction->due_date->format('M d, Y') }}</div>
            <div class="text-xs text-gray-500">{{ $transaction->due_date->format('h:i A') }}</div>
        @else
            <span class="text-sm text-gray-500">-</span>
        @endif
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

<tr class="hover:bg-gray-50 {{ $review->isOverdue() ? 'bg-red-50' : '' }}">
    <td class="px-4 py-3">
        <span class="text-sm text-gray-600">#{{ $review->id }}</span>
    </td>
    <td class="px-4 py-3">
        <span class="font-mono font-semibold text-gray-700">{{ $review->transaction->workflow_id ?? 'N/A' }}</span>
    </td>
    <td class="px-4 py-3">
        <a href="{{ route('transactions.show', $review->transaction) }}"
            class="font-mono font-bold text-primary hover:underline">
            {{ $review->transaction->transaction_code }}
        </a>
        @if ($review->status === 're_submit')
            <span class="inline-flex items-center px-2 py-0.5 text-xs font-semibold text-orange-800 bg-orange-100 rounded ml-1">
                <i data-lucide="arrow-left-circle" class="w-3 h-3 mr-1"></i>
                Returned - Awaiting Resubmission
            </span>
        @elseif ($review->revision_number > 1 || $review->iteration_number > 1)
            @php $resubNo = max($review->revision_number, $review->iteration_number); @endphp
            <span class="inline-flex items-center px-2 py-0.5 text-xs font-semibold text-cyan-800 bg-cyan-100 rounded ml-1">
                <i data-lucide="refresh-cw" class="w-3 h-3 mr-1"></i>
                Resubmission #{{ $resubNo }}
            </span>
        @endif
    </td>
    <td class="px-4 py-3">
        <div class="font-medium">
            {{ $review->transaction->workflow->transaction_name ?? ($review->transaction->transactionType->name ?? 'N/A') }}
        </div>
    </td>
    <td class="px-4 py-3">
        @include('transactions.reviews.partials._requested_by', ['transaction' => $review->transaction])
    </td>
    <td class="px-4 py-3">
        @include('transactions.reviews.partials._origin_department', ['review' => $review])
    </td>
    <td class="px-4 py-3">
        @if(isset($tab) && $tab === 'returned')
            @php
                // Show the REVIEWER'S OWN step (where they returned FROM),
                // not the transaction's current step (where it was returned TO).
                $wfSteps = $review->transaction->workflow_snapshot['steps']
                    ?? $review->transaction->workflow->getWorkflowSteps();
                $reviewerDeptId = $review->department_id;
                $reviewerStepNum = null;
                foreach ($wfSteps as $idx => $step) {
                    if ($step['department_id'] == $reviewerDeptId) {
                        $reviewerStepNum = $idx + 1;
                        break;
                    }
                }
                $returnType = $review->return_type ?? '';
                $isReturnToOrigin = in_array($returnType, ['return_to_originator', 'return_to_origin']);
                $currentStepNum   = $review->transaction->current_workflow_step ?? 1;
                $returnedToStep   = $wfSteps[$currentStepNum - 1] ?? null;
                $returnedToDept   = $returnedToStep['department_name'] ?? null;
            @endphp
            <div class="text-sm font-medium">Step {{ $reviewerStepNum ?? '?' }}</div>
            <div class="text-xs text-gray-500">{{ $review->department->name ?? 'Unknown' }}</div>
            @if($isReturnToOrigin)
                <div class="text-xs text-orange-500 mt-0.5 flex items-center gap-1">
                    <i data-lucide="corner-down-left" class="w-3 h-3"></i>
                    Returned to Origin
                </div>
            @elseif($returnedToDept && ($returnedToStep['department_id'] ?? null) != $reviewerDeptId)
                <div class="text-xs text-purple-500 mt-0.5 flex items-center gap-1">
                    <i data-lucide="arrow-left-circle" class="w-3 h-3"></i>
                    Returned to: Step {{ $currentStepNum }} ({{ $returnedToDept }})
                </div>
            @endif
        @else
            @include('transactions.reviews.partials._current_step', ['transaction' => $review->transaction])
        @endif
    </td>
    <td class="px-4 py-3">
        @include('transactions.reviews.partials._urgency_badge', ['urgency' => $review->transaction->level_of_urgency])
    </td>
    <td class="px-4 py-3">
        @include('transactions.reviews.partials._date_filed', ['date' => $review->transaction->created_at])
    </td>
    <td class="px-4 py-3">
        @include('transactions.reviews.partials._processing_time_badge', ['review' => $review])
    </td>
    <td class="px-4 py-3">
        @include('transactions.reviews.partials._grace_period', ['review' => $review])
    </td>
    <td class="px-4 py-3">
        @include('transactions.reviews.partials._receiving_status', ['review' => $review])
    </td>
    <td class="px-4 py-3">
        @include('transactions.reviews.partials._review_status', ['review' => $review])
    </td>
    <td class="px-4 py-3">
        @include('transactions.reviews.partials._actions', ['review' => $review])
    </td>
</tr>

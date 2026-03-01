{{-- Document Tracking Partial (Consolidated) --}}
@php
    // Support both $reviewer->transaction and direct $transaction
    if (!isset($transaction) && isset($reviewer)) {
        $transaction = $reviewer->transaction;
    }

    // Prepare all steps including origin department
    $allSteps = [];

    // Step 1: Origin Department (Always first)
    $originDept = $transaction->originDepartment;
    
    // Find the latest returned reviewer (the one that did the returning)
    // Status 'returned' is used by the new ReturnTransactionAction; 're_submit' is the legacy status
    $latestReturnedReviewer = $transaction->reviewers()
        ->whereIn('status', ['returned', 're_submit'])
        ->latest('reviewed_at')
        ->first();
    
    // Find the pending return target reviewer (the one that received the return)
    $returnTargetReviewer = null;
    if ($latestReturnedReviewer) {
        $returnTargetReviewer = $transaction->reviewers()
            ->where('status', 'pending')
            ->where('revision_number', '>', 1) // New revision from return
            ->latest('created_at')
            ->first();
    }
    
    // Determine origin status: current if it's the return target, completed otherwise
    $originStatus = 'completed';
    if ($transaction->isReturnedState() && $returnTargetReviewer && $returnTargetReviewer->department_id === $originDept->id) {
        $originStatus = 'current';
    }
    
    // Get origin receiver info: the first reviewer record for the origin department
    $originReceiverRecord = $transaction->reviewers()
        ->where('department_id', $originDept->id)
        ->whereNotNull('received_by')
        ->oldest('received_at')
        ->with(['receivedBy', 'receivedByStaff'])
        ->first();

    $allSteps[] = [
        'department_name' => $originDept->name ?? 'Unknown',
        'department_id' => $originDept->id ?? null,
        'status' => $originStatus,
        'expected_processing_time' => 0,
        'started_at' => $transaction->created_at,
        'completed_at' => ($originStatus === 'in_progress') ? null : ($transaction->submitted_at ?? $transaction->created_at),
        'is_origin' => true,
        'received_by_name' => $originReceiverRecord?->receivedByStaff?->full_name
            ?? $originReceiverRecord?->receivedBy?->name
            ?? null,
        'received_by_type' => $originReceiverRecord?->receivedByStaff
            ? 'staff'
            : ($originReceiverRecord?->receivedBy ? 'user' : null),
        'received_at' => $originReceiverRecord?->received_at,
    ];

    // Add workflow steps (starting from step 2)
    $workflowSteps = $transaction->workflowSteps;
    if (count($workflowSteps) > 0) {
        foreach ($workflowSteps as $stepIndex => $step) {
            // Determine the status for this step
            $stepStatus = 'pending'; // default
            $completedReviewer = null;
            $returnedReviewer = null;
            
            if (isset($step['department_id'])) {
                // Check if this step has been completed (approved)
                $completedReviewer = $transaction->reviewers()
                    ->where('department_id', $step['department_id'])
                    ->where('status', 'approved')
                    ->latest('reviewed_at')
                    ->first();
                
                // Check if this step has returned the document
                // Status 'returned' is used by the new ReturnTransactionAction; 're_submit' is the legacy status
                $returnedReviewer = $transaction->reviewers()
                    ->where('department_id', $step['department_id'])
                    ->whereIn('status', ['returned', 're_submit'])
                    ->latest('reviewed_at')
                    ->first();
                
                if ($returnedReviewer && $latestReturnedReviewer && $returnedReviewer->id === $latestReturnedReviewer->id) {
                    // This step DID the returning — but check if it was later re-approved after resubmission
                    if ($completedReviewer && $completedReviewer->reviewed_at && $returnedReviewer->reviewed_at
                        && $completedReviewer->reviewed_at->gt($returnedReviewer->reviewed_at)) {
                        // A newer approval exists after the return — show as completed
                        $stepStatus = 'completed';
                        $step['started_at'] = $completedReviewer->received_at ?? $completedReviewer->created_at;
                        $step['completed_at'] = $completedReviewer->reviewed_at;
                        $step['expected_processing_time'] = $completedReviewer->expected_processing_minutes ?? 0;
                    } else {
                        $stepStatus = 'returned';
                        // Use the returned reviewer's own received_at for started_at (not the completed reviewer)
                        $step['started_at'] = $returnedReviewer->received_at ?? $returnedReviewer->created_at ?? null;
                        $step['completed_at'] = $returnedReviewer->reviewed_at;
                        $step['expected_processing_time'] = $returnedReviewer->expected_processing_minutes ?? ($completedReviewer->expected_processing_minutes ?? 0);
                    }
                } elseif ($returnTargetReviewer && isset($step['department_id']) && $step['department_id'] === $returnTargetReviewer->department_id) {
                    // This is the step that is receiving the return (return target)
                    // But check if it was already re-approved after the return
                    if ($completedReviewer && $completedReviewer->reviewed_at && $returnTargetReviewer->created_at
                        && $completedReviewer->reviewed_at->gt($returnTargetReviewer->created_at)) {
                        $stepStatus = 'completed';
                        $step['started_at'] = $completedReviewer->received_at ?? $completedReviewer->created_at;
                        $step['completed_at'] = $completedReviewer->reviewed_at;
                        $step['expected_processing_time'] = $completedReviewer->expected_processing_minutes ?? 0;
                    } else {
                        $stepStatus = 'current';
                        $step['started_at'] = $returnTargetReviewer->received_at ?? $returnTargetReviewer->created_at;
                        $step['expected_processing_time'] = $returnTargetReviewer->expected_processing_minutes ?? 0;
                    }
                } elseif ($completedReviewer) {
                    $stepStatus = 'completed';
                    // Add timing information from the reviewer record
                    $step['started_at'] = $completedReviewer->received_at ?? $completedReviewer->created_at;
                    $step['completed_at'] = $completedReviewer->reviewed_at;
                    $step['expected_processing_time'] = $completedReviewer->expected_processing_minutes ?? 0;
                } elseif (!$transaction->isReturnedState() && $transaction->current_workflow_step > 0) {
                    // Check if this is the current step being reviewed (only if not in returned state)
                    $currentStepIndex = $transaction->current_workflow_step - 1;
                    if ($stepIndex === $currentStepIndex) {
                        $stepStatus = 'current';
                        // Get the current reviewer for timing info
                        $currentReviewer = $transaction->reviewers()
                            ->where('department_id', $step['department_id'])
                            ->where('status', 'pending')
                            ->first();
                        if ($currentReviewer) {
                            $step['started_at'] = $currentReviewer->received_at ?? $currentReviewer->created_at;
                            $step['expected_processing_time'] = $currentReviewer->expected_processing_minutes ?? 0;
                        }
                    }
                }
            }
            
            // Get receiver info for this workflow step
            $stepReceiverRecord = isset($step['department_id'])
                ? $transaction->reviewers()
                    ->where('department_id', $step['department_id'])
                    ->whereNotNull('received_by')
                    ->oldest('received_at')
                    ->with(['receivedBy', 'receivedByStaff'])
                    ->first()
                : null;

            $allSteps[] = array_merge($step, [
                'is_origin' => false,
                'status' => $stepStatus,
                'received_by_name' => $stepReceiverRecord?->receivedByStaff?->full_name
                    ?? $stepReceiverRecord?->receivedBy?->name
                    ?? null,
                'received_by_type' => $stepReceiverRecord?->receivedByStaff
                    ? 'staff'
                    : ($stepReceiverRecord?->receivedBy ? 'user' : null),
                'received_at' => $stepReceiverRecord?->received_at,
            ]);
        }
    }
    // If transaction is cancelled, mark any 'current' step as 'cancelled'
    if ($transaction->transaction_status === 'cancelled') {
        foreach ($allSteps as &$step) {
            if ($step['status'] === 'current') {
                $step['status'] = 'cancelled';
            }
        }
        unset($step);
    }@endphp

@if (count($allSteps) > 0)
    {{-- Show cancellation alert if transaction is cancelled --}}
    @if ($transaction->transaction_status === 'cancelled')
        @php
            $cancellationLog = \App\Models\TransactionLog::where('transaction_id', $transaction->id)
                ->where('action', 'cancel')
                ->with('actionBy')
                ->latest('created_at')
                ->first();
        @endphp

        @if ($cancellationLog)
            <div class="mb-6 p-4 bg-gray-50 border-l-4 border-gray-500 rounded-lg shadow-sm">
                <div class="flex items-start gap-3">
                    <i data-lucide="x-circle" class="w-6 h-6 text-gray-600 flex-shrink-0 mt-0.5"></i>
                    <div class="flex-1">
                        <h4 class="font-semibold text-gray-800 mb-2 flex items-center gap-2">
                            <span>Transaction Cancelled</span>
                            <span class="inline-flex items-center px-2 py-1 text-xs font-semibold text-gray-800 bg-gray-200 rounded-full">
                                Inactive
                            </span>
                        </h4>
                        @if ($cancellationLog->remarks)
                            <div class="bg-white p-3 rounded border border-gray-300 text-gray-900 text-sm mb-2">
                                <strong class="text-gray-700">Reason:</strong> {{ $cancellationLog->remarks }}
                            </div>
                        @endif
                        <div class="text-xs text-gray-600">
                            <strong>Cancelled by:</strong> {{ $cancellationLog->actionBy->name ?? 'Unknown' }}
                            ({{ $cancellationLog->actionBy->department->name ?? 'Unknown Department' }})
                            @if ($cancellationLog->created_at)
                                • {{ $cancellationLog->created_at->format('M d, Y h:i A') }}
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        @endif
    @endif

    {{-- Show rejection alert if transaction is returned --}}
    @if ($transaction->isReturnedState())
        @php
            $lastRejectedReviewer = $transaction
                ->reviewers()
                ->whereIn('status', ['returned', 're_submit'])
                ->latest('reviewed_at')
                ->with(['reviewer', 'department'])
                ->first();
        @endphp

        @if ($lastRejectedReviewer)
            <div class="mb-6 p-4 bg-red-50 border-l-4 border-red-500 rounded-lg shadow-sm">
                <div class="flex items-start gap-3">
                    <i data-lucide="alert-circle" class="w-6 h-6 text-red-600 flex-shrink-0 mt-0.5"></i>
                    <div class="flex-1">
                        @php
                            $rejectionStepNumber = 1; // Default to origin
                            foreach ($allSteps as $stepIdx => $s) {
                                if (isset($s['department_id']) && $s['department_id'] == $lastRejectedReviewer->department_id) {
                                    $rejectionStepNumber = $stepIdx + 1;
                                    break;
                                }
                            }
                        @endphp
                        <h4 class="font-semibold text-red-800 mb-2">
                            Returned from: {{ $lastRejectedReviewer->department->name ?? 'Unknown Department' }}
                            <span class="text-sm font-normal">(Step {{ $rejectionStepNumber }})</span>
                        </h4>
                        @if ($lastRejectedReviewer->rejection_reason)
                            <div class="bg-white p-3 rounded border border-red-200 text-gray-900 text-sm mb-2">
                                <strong class="text-red-700">Reason:</strong> {{ $lastRejectedReviewer->rejection_reason }}
                            </div>
                        @endif
                        <div class="text-xs text-red-700">
                            <strong>Returned by:</strong> {{ $lastRejectedReviewer->reviewer->name ?? 'Unknown' }}
                            @if ($lastRejectedReviewer->reviewed_at)
                                • {{ $lastRejectedReviewer->reviewed_at->format('M d, Y h:i A') }}
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        @endif
    @endif

    <div class="overflow-x-auto w-full py-6">
        <div class="flex flex-row items-center gap-0 min-w-max lg:min-w-0">
        @foreach ($allSteps as $index => $step)
            @include('transactions.reviews.partials._step_item', [
                'step' => $step,
                'index' => $index,
                'totalSteps' => count($allSteps),
                'allSteps' => $allSteps,
                'transaction' => $transaction,
                'reviewer' => $reviewer ?? null
            ])
        @endforeach
        </div>

        {{-- Received By row aligned under each step --}}
        <div class="flex flex-row items-start gap-0 min-w-max lg:min-w-0 mt-2">
            @foreach ($allSteps as $index => $step)
                @php $isLastStep = $index === count($allSteps) - 1; @endphp
                <div class="flex items-center {{ !$isLastStep ? 'flex-1' : '' }}">
                    <div class="flex flex-col items-center min-w-[180px]">
                        @if (!empty($step['received_by_name']))
                            <div class="text-center px-2">
                                <div class="text-xs text-gray-400 font-medium mb-0.5 flex items-center justify-center gap-1">
                                    <i data-lucide="inbox" class="w-3 h-3"></i>
                                    Received by
                                </div>
                                <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold
                                    {{ ($step['received_by_type'] ?? '') === 'staff' ? 'bg-purple-100 text-purple-800' : 'bg-blue-100 text-blue-800' }}">
                                    <i data-lucide="{{ ($step['received_by_type'] ?? '') === 'staff' ? 'users' : 'user' }}" class="w-3 h-3"></i>
                                    {{ $step['received_by_name'] }}
                                </div>
                                @if (!empty($step['received_at']))
                                    <div class="text-xs text-gray-400 mt-0.5">
                                        {{ \Carbon\Carbon::parse($step['received_at'])->format('M d, Y h:i A') }}
                                    </div>
                                @endif
                            </div>
                        @else
                            <div class="text-center px-2">
                                <div class="text-xs text-gray-300 italic">—</div>
                            </div>
                        @endif
                    </div>
                    @if (!$isLastStep)
                        <div class="flex flex-1 items-center justify-center px-3">
                            <div class="flex-1"></div>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    </div>

    
@else
    <p class="text-gray-500 text-center py-8">No workflow steps available.</p>
@endif

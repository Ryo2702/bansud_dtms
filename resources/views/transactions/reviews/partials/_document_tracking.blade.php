{{-- Document Tracking Partial --}}
@php
    // Prepare all steps including origin department
    $allSteps = [];

    // Step 1: Origin Department (Always first)
    $originDept = $reviewer->transaction->originDepartment;
    $allSteps[] = [
        'department_name' => $originDept->name ?? 'Unknown',
        'department_id' => $originDept->id ?? null,
        'status' => 'completed', // Origin is always completed
        'expected_processing_time' => 0,
        'started_at' => $reviewer->transaction->created_at,
        'completed_at' => $reviewer->transaction->submitted_at ?? $reviewer->transaction->created_at,
        'is_origin' => true,
    ];

    // Add workflow steps (starting from step 2)
    if (isset($workflowProgress['steps']) && count($workflowProgress['steps']) > 0) {
        foreach ($workflowProgress['steps'] as $step) {
            $allSteps[] = array_merge($step, ['is_origin' => false]);
        }
    }
@endphp

@if (count($allSteps) > 0)
    {{-- Show cancellation alert if transaction is cancelled --}}
    @if ($reviewer->transaction->transaction_status === 'cancelled')
        @php
            $cancellationLog = \App\Models\TransactionLog::where('transaction_id', $reviewer->transaction->id)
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
    @if ($reviewer->transaction->isReturnedState())
        @php
            $lastRejectedReviewer = $reviewer->transaction
                ->reviewers()
                ->where('status', 're_submit')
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
                            <strong>Rejected by:</strong> {{ $lastRejectedReviewer->reviewer->name ?? 'Unknown' }}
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
                'reviewer' => $reviewer
            ])
        @endforeach
        </div>
    </div>
@else
    <p class="text-gray-500 text-center py-8">No workflow steps available.</p>
@endif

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
                        <h4 class="font-semibold text-red-800 mb-2">
                            Transaction Returned for Resubmission
                        </h4>
                        @if ($lastRejectedReviewer->rejection_reason)
                            <p class="text-sm text-red-700 mb-2"><strong>Reason:</strong>
                                {{ $lastRejectedReviewer->rejection_reason }}</p>
                        @endif
                        <div class="text-xs text-red-700">
                            <strong>Returned by:</strong> {{ $lastRejectedReviewer->reviewer->name ?? 'N/A' }}
                            ({{ $lastRejectedReviewer->department->name ?? 'N/A' }})
                            on
                            {{ $lastRejectedReviewer->reviewed_at ? $lastRejectedReviewer->reviewed_at->format('M d, Y h:i A') : 'N/A' }}
                        </div>
                    </div>
                </div>
            </div>
        @endif
    @endif

    <div class="flex flex-col lg:flex-row items-start lg:items-center gap-4 lg:gap-0 w-full overflow-x-auto py-6">
        @foreach ($allSteps as $index => $step)
            @include('transactions.reviews.partials._step_item', [
                'step' => $step,
                'index' => $index,
                'totalSteps' => count($allSteps),
                'reviewer' => $reviewer
            ])
        @endforeach
    </div>
@else
    <p class="text-gray-500 text-center py-8">No workflow steps available.</p>
@endif

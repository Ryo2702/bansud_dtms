{{-- Review Information Partial --}}
<div class="grid grid-cols-1 md:grid-cols-2 gap-4">
    {{-- Primary Information --}}
    <div>
        <dt class="text-sm text-gray-500">TS# (Workflow ID)</dt>
        <dd class="font-mono font-bold text-primary text-lg">
            {{ $review->transaction->workflow_id ?? 'N/A' }}
        </dd>
    </div>
    <div>
        <dt class="text-sm text-gray-500">Transaction Type</dt>
        <dd class="font-semibold text-lg text-blue-600">
            {{ $review->transaction->workflow->transaction_name ?? ($review->transaction->transactionType->name ?? 'N/A') }}
        </dd>
    </div>
    <div class="md:col-span-2">
        <dt class="text-sm text-gray-500">Requested By</dt>
        <dd>
            @include('transactions.reviews.partials._requested_by', ['transaction' => $review->transaction])
        </dd>
    </div>

    {{-- Divider --}}
    <div class="md:col-span-2 border-t border-gray-200 my-2"></div>

    {{-- Additional Details --}}
    <div>
        <dt class="text-sm text-gray-500">Document Tracking Number</dt>
        <dd>
            <a href="{{ route('transactions.show', $review->transaction) }}" class="font-mono font-bold text-primary hover:underline">
                {{ $review->transaction->transaction_code }}
            </a>
        </dd>
    </div>
    <div>
        <dt class="text-sm text-gray-500">Origin Department</dt>
        <dd>
            <span class="badge badge-outline">
                <i data-lucide="building-2" class="w-3 h-3 mr-1"></i>
                {{ $review->transaction->originDepartment->name ?? 'N/A' }}
            </span>
        </dd>
    </div>
    <div>
        <dt class="text-sm text-gray-500">Review Status</dt>
        <dd>
            <x-status-badge :status="$review->status" :labels="['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected']" :variants="['pending' => 'badge-warning', 'approved' => 'badge-success', 'rejected' => 'badge-error']" />
            @if ($review->isOverdue())
                <span class="badge badge-error ml-1">Beyond Time Processing</span>
            @endif
        </dd>
    </div>
    <div>
        <dt class="text-sm text-gray-500">Reviewer Department</dt>
        <dd class="font-medium">{{ $review->department->name ?? 'N/A' }}</dd>
    </div>
    <div>
        <dt class="text-sm text-gray-500">Due Date</dt>
        <dd class="{{ $review->isOverdue() ? 'text-error font-bold' : '' }}">
            @if ($review->due_date)
                <i data-lucide="calendar" class="w-4 h-4 inline mr-1"></i>
                {{ $review->due_date->format('M d, Y h:i A') }}
                @if ($review->isOverdue())
                    <span class="text-sm ml-2">({{ $review->due_date->diffForHumans() }})</span>
                @endif
            @else
                <span class="text-gray-400">No deadline set</span>
            @endif
        </dd>
    </div>

    {{-- Receiving Status --}}
    @include('transactions.reviews.partials._receiving_status', ['reviewer' => $review])

    {{-- Time Remaining (Only if received) --}}
    @if ($review->received_status === 'received' && $review->due_date && !$review->reviewed_at)
        @include('transactions.reviews.partials._countdown_timer', ['reviewer' => $review])
    @endif

    <div>
        <dt class="text-sm text-gray-500">Date Filed</dt>
        <dd class="font-medium">
            <i data-lucide="file-text" class="w-4 h-4 inline mr-1 text-gray-400"></i>
            {{ $review->transaction->created_at->format('M d, Y h:i A') }}
        </dd>
    </div>
    <div>
        <dt class="text-sm text-gray-500">Expected Release Date</dt>
        <dd class="font-medium">
            @php
                $expectedRelease = null;
                if ($review->transaction->workflow && $review->transaction->created_at) {
                    $totalProcessingMinutes = 0;
                    $workflowSteps = $review->transaction->workflow_snapshot['steps'] ?? $review->transaction->workflow->getWorkflowSteps();
                    foreach ($workflowSteps as $step) {
                        $totalProcessingMinutes += $step['expected_processing_minutes'] ?? 0;
                    }
                    $expectedRelease = $review->transaction->created_at->copy()->addMinutes($totalProcessingMinutes);
                }
            @endphp
            @if ($expectedRelease)
                <i data-lucide="calendar-check" class="w-4 h-4 inline mr-1 text-blue-400"></i>
                {{ $expectedRelease->format('M d, Y h:i A') }}
                <span class="text-xs text-gray-500">({{ $expectedRelease->diffForHumans() }})</span>
            @else
                <span class="text-gray-400">N/A</span>
            @endif
        </dd>
    </div>
    <div>
        <dt class="text-sm text-gray-500">Revision Cycle</dt>
        <dd class="font-medium">
            @php $resubNo = max($review->revision_number, $review->iteration_number, 1); @endphp
            @if($resubNo > 1)
                Resubmission #{{ $resubNo }}
            @else
                First Submission
            @endif
        </dd>
    </div>
    @if ($review->reviewed_at)
        <div>
            <dt class="text-sm text-gray-500">Reviewed At</dt>
            <dd class="font-medium">{{ $review->reviewed_at->format('M d, Y h:i A') }}</dd>
        </div>
    @endif

    {{-- Processing Time Information --}}
    @include('transactions.reviews.partials._processing_time_badge', ['review' => $review])

    <div>
        <dt class="text-sm text-gray-500">Created At</dt>
        <dd class="text-sm">{{ $review->created_at->format('M d, Y h:i A') }}</dd>
    </div>
</div>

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
        <dd class="font-medium text-lg">
            @if ($review->transaction->requested_by_staff_id && $review->transaction->requestedByStaff)
                {{ $review->transaction->requestedByStaff->full_name }}
                <span class="text-sm text-gray-500">({{ $review->transaction->requestedByStaff->position ?? $review->transaction->requestedByStaff->role }})</span>
            @elseif ($review->transaction->requester)
                {{ $review->transaction->requester->name }}
                @if ($review->transaction->requester->email)
                    <span class="text-sm text-gray-500">({{ $review->transaction->requester->email }})</span>
                @endif
            @else
                {{ $review->transaction->creator->full_name ?? 'N/A' }}
            @endif
            @if ($review->transaction->creator && (($review->transaction->requested_by_staff_id && $review->transaction->creator->id != $review->transaction->requestedByStaff?->user_id) || ($review->transaction->requested_by && $review->transaction->creator->id != $review->transaction->requested_by)))
                <div class="text-xs text-blue-600 mt-1">
                    <i data-lucide="user-plus" class="w-3 h-3 inline"></i>
                    Created by: {{ $review->transaction->creator->name }}
                </div>
            @endif
        </dd>
    </div>

    {{-- Divider --}}
    <div class="md:col-span-2 border-t border-gray-200 my-2"></div>

    {{-- Additional Details --}}
    <div>
        <dt class="text-sm text-gray-500">Transaction Code</dt>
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
                        $processTimeValue = $step['process_time_value'] ?? 0;
                        $processTimeUnit = $step['process_time_unit'] ?? 'days';
                        switch ($processTimeUnit) {
                            case 'minutes': $totalProcessingMinutes += $processTimeValue; break;
                            case 'hours': $totalProcessingMinutes += $processTimeValue * 60; break;
                            case 'days': $totalProcessingMinutes += $processTimeValue * 1440; break;
                            case 'weeks': $totalProcessingMinutes += $processTimeValue * 10080; break;
                        }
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
        <dt class="text-sm text-gray-500">Iteration</dt>
        <dd class="font-medium">{{ $review->iteration_number ?? 1 }}</dd>
    </div>
    @if ($review->reviewed_at)
        <div>
            <dt class="text-sm text-gray-500">Reviewed At</dt>
            <dd class="font-medium">{{ $review->reviewed_at->format('M d, Y h:i A') }}</dd>
        </div>
    @endif

    {{-- Processing Time Information --}}
    @include('transactions.reviews.partials._processing_time', ['reviewer' => $review])

    <div>
        <dt class="text-sm text-gray-500">Created At</dt>
        <dd class="text-sm">{{ $review->created_at->format('M d, Y h:i A') }}</dd>
    </div>
</div>

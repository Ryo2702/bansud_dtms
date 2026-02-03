<div class="flex gap-1">
    @if ($review->status === 'pending' && $review->received_status === 'pending')
        @if (auth()->user()->isHead() || auth()->user()->type === 'Staff')
            @if ($review->isResubmissionFromRejection())
                {{-- Resubmit button ONLY for direct resubmissions from rejections --}}
                @php
                    $receiverName = $review->received_by_name ?? auth()->user()->name;
                    $receiverEmail = $review->received_by_email ?? auth()->user()->email;
                    $receiverType = $review->received_by_type ?? (auth()->user()->isHead() ? 'Head' : 'Staff');
                    $receivedBy = $review->received_by; // 'head' or 'staff'
                @endphp
                <button type="button"
                    onclick="showResubmitModal('{{ encodeId($review->id) }}', '{{ $review->transaction->transaction_code }}', {{ $review->iteration_number }}, '{{ addslashes($receiverName) }}', '{{ addslashes($receiverEmail) }}', '{{ $receiverType }}', '{{ $receivedBy }}')"
                    class="inline-flex items-center px-2 py-1 bg-cyan-600 hover:bg-cyan-700 text-white text-xs font-medium rounded"
                    title="Mark as Resubmitted">
                    <i data-lucide="refresh-cw" class="w-4 h-4 mr-1"></i>
                    Resubmit
                </button>
            @else
                {{-- Regular Receive/Not Received for first submissions AND subsequent steps in resubmission workflow --}}
                <button type="button"
                    onclick="showReceiveModal('{{ encodeId($review->id) }}', '{{ $review->transaction->transaction_code }}')"
                    class="inline-flex items-center px-2 py-1 bg-green-600 hover:bg-green-700 text-white text-xs font-medium rounded"
                    title="Mark as Received">
                    <i data-lucide="package-check" class="w-4 h-4 mr-1"></i>
                    Receive
                </button>
                <button type="button"
                    onclick="showNotReceivedModal('{{ encodeId($review->id) }}', '{{ $review->transaction->transaction_code }}')"
                    class="inline-flex items-center px-2 py-1 bg-red-600 hover:bg-red-700 text-white text-xs font-medium rounded"
                    title="Mark as Not Received">
                    <i data-lucide="package-x" class="w-4 h-4 mr-1"></i>
                    Not Received
                </button>
            @endif
        @else
            <span class="inline-flex items-center px-2 py-1 text-xs font-semibold text-yellow-800 bg-yellow-100 rounded-full">
                <i data-lucide="lock" class="w-3 h-3 mr-1"></i>
                Awaiting Receipt by Head/Staff
            </span>
        @endif
    @elseif($review->status === 'pending' && $review->received_status === 'not_received')
        @if (auth()->user()->isHead() || auth()->user()->type === 'Staff')
            <button type="button"
                onclick="showReceiveModal('{{ encodeId($review->id) }}', '{{ $review->transaction->transaction_code }}')"
                class="btn btn-sm btn-success" title="Mark as Received (Arrived Late)">
                <i data-lucide="package-check" class="w-4 h-4 mr-1"></i>
                Mark Received
            </button>
        @endif
    @elseif($review->status === 'pending' && $review->received_status === 'received')
        <a href="{{ route('transactions.reviews.review', $review) }}"
            class="btn btn-sm btn-primary" title="Review">
            <i data-lucide="clipboard-check" class="w-4 h-4 mr-1"></i>
            Review
        </a>
        
        {{-- Skip button (only for heads/admins if workflow allows) --}}
        @if((auth()->user()->isHead() || auth()->user()->isAdmin()) && 
            $review->transaction->workflow->allowsSkipping() && 
            $review->transaction->workflow->canSkipStep($review->transaction->current_workflow_step))
            <button type="button"
                onclick="document.getElementById('skipModal{{ $review->id }}').showModal()"
                class="btn btn-sm btn-warning" 
                title="Skip this step">
                <i data-lucide="fast-forward" class="w-4 h-4 mr-1"></i>
                Skip
            </button>
        @endif
    @endif
    <a href="{{ route('transactions.reviews.show', $review) }}"
        class="btn btn-sm btn-ghost" title="View Review Details">
        <i data-lucide="eye" class="w-4 h-4"></i>
    </a>
</div>

{{-- Include skip modal if applicable --}}
@if($review->status === 'pending' && 
    (auth()->user()->isHead() || auth()->user()->isAdmin()) && 
    $review->transaction->workflow->allowsSkipping() && 
    $review->transaction->workflow->canSkipStep($review->transaction->current_workflow_step))
    @include('transactions.reviews.partials._skip_modal', ['review' => $review])
@endif

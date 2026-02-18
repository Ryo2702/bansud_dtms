<div class="flex gap-1">
    @php
        $workflow = $review->transaction->workflow ?? null;
        $usesOfficeDays = $workflow && $workflow->time_calculation_method === 'office_days';
    @endphp

    @if ($review->status === 'pending' && $review->received_status === 'pending' && $review->iteration_number > 1)
        {{-- Transaction returned (to previous step or origin) and resubmitted, awaiting confirmation --}}
         @if (auth()->user()->isHead() || auth()->user()->type === 'Staff')
            {{-- Show Confirm Received/Not Received buttons for all workflows including office_days --}}
            <button type="button"
                onclick="showReceiveModal('{{ encodeId($review->id) }}', '{{ $review->transaction->transaction_code }}')"
                class="inline-flex items-center px-2 py-1 bg-green-600 hover:bg-green-700 text-white text-xs font-medium rounded"
                title="Confirm Receipt">
                <i data-lucide="package-check" class="w-4 h-4 mr-1"></i>
                Confirm Received
            </button>
            <button type="button"
                onclick="showNotReceivedModal('{{ encodeId($review->id) }}', '{{ $review->transaction->transaction_code }}')"
                class="inline-flex items-center px-2 py-1 bg-red-600 hover:bg-red-700 text-white text-xs font-medium rounded"
                title="Mark as Not Received">
                <i data-lucide="package-x" class="w-4 h-4 mr-1"></i>
                Not Received
            </button>
        @else
            <span class="inline-flex items-center px-2 py-1 text-xs font-semibold text-orange-800 bg-orange-100 rounded">
                <i data-lucide="clock" class="w-3 h-3 mr-1"></i>
                Awaiting Confirmation
            </span>
        @endif
    @elseif ($review->status === 'pending' && $review->received_status === 'pending')
        @if (auth()->user()->isHead() || auth()->user()->type === 'Staff')
            {{-- Show Confirm Received/Not Received buttons for all workflows including office_days --}}
            <button type="button"
                onclick="showReceiveModal('{{ encodeId($review->id) }}', '{{ $review->transaction->transaction_code }}')"
                class="inline-flex items-center px-2 py-1 bg-green-600 hover:bg-green-700 text-white text-xs font-medium rounded"
                title="Confirm Receipt">
                <i data-lucide="package-check" class="w-4 h-4 mr-1"></i>
                Confirm Received
            </button>
            <button type="button"
                onclick="showNotReceivedModal('{{ encodeId($review->id) }}', '{{ $review->transaction->transaction_code }}')"
                class="inline-flex items-center px-2 py-1 bg-red-600 hover:bg-red-700 text-white text-xs font-medium rounded"
                title="Mark as Not Received">
                <i data-lucide="package-x" class="w-4 h-4 mr-1"></i>
                Not Received
            </button>
        @else
            <span class="inline-flex items-center px-2 py-1 text-xs font-semibold text-yellow-800 bg-yellow-100 rounded-full">
                <i data-lucide="lock" class="w-3 h-3 mr-1"></i>
                Awaiting Receive by Head/Staff
            </span>
        @endif
    @elseif($review->status === 'pending' && $review->received_status === 'not_received')
        @if (auth()->user()->isHead() || auth()->user()->type === 'Staff')
            {{-- Show Confirm Received/Not Received buttons for all workflows including office_days --}}
            <button type="button"
                onclick="showReceiveModal('{{ encodeId($review->id) }}', '{{ $review->transaction->transaction_code }}')"
                class="inline-flex items-center px-2 py-1 bg-green-600 hover:bg-green-700 text-white text-xs font-medium rounded"
                title="Confirm Receipt">
                <i data-lucide="package-check" class="w-4 h-4 mr-1"></i>
                Confirm Received
            </button>
            <button type="button"
                onclick="showNotReceivedModal('{{ encodeId($review->id) }}', '{{ $review->transaction->transaction_code }}')"
                class="inline-flex items-center px-2 py-1 bg-red-600 hover:bg-red-700 text-white text-xs font-medium rounded"
                title="Mark as Not Received">
                <i data-lucide="package-x" class="w-4 h-4 mr-1"></i>
                Not Received
            </button>
        @endif
    @elseif($review->status === 'pending' && $review->received_status === 'received')
        {{-- Show review button for received transactions (hidden for admin) --}}
        @if(!auth()->user()->isAdmin())
            <a href="{{ route('transactions.reviews.review', $review) }}"
                class="inline-flex items-center px-2 py-1 bg-blue-600 hover:bg-blue-700 text-white text-xs font-medium rounded"
                title="Review Transaction">
                <i data-lucide="clipboard-check" class="w-4 h-4 mr-1"></i>
                Review
            </a>
        @else
            <span class="inline-flex items-center px-2 py-1 text-xs font-semibold text-gray-500 bg-gray-100 rounded">
                <i data-lucide="eye-off" class="w-3 h-3 mr-1"></i>
                Admin View Only
            </span>
        @endif
    @elseif(in_array($review->status, ['re_submit', 'returned']) && $review->received_status === 'pending')
        {{-- Transaction returned, awaiting resubmission --}}
        @if (auth()->user()->isHead() || auth()->user()->type === 'Staff')
            <button type="button"
                onclick="showResubmitModal('{{ encodeId($review->id) }}', '{{ $review->transaction->transaction_code }}', '{{ $review->revision_number }}')"
                class="inline-flex items-center px-2 py-1 bg-blue-600 hover:bg-blue-700 text-white text-xs font-medium rounded"
                title="Confirm Resubmission">
                <i data-lucide="rotate-ccw" class="w-4 h-4 mr-1"></i>
                Resubmit
            </button>
        @else
            <span class="inline-flex items-center px-2 py-1 text-xs font-semibold text-orange-800 bg-orange-100 rounded">
                <i data-lucide="clock" class="w-3 h-3 mr-1"></i>
                @if($review->status === 're_submit')
                    Awaiting Creator
                @else
                    Returned - Awaiting Resubmission
                @endif
            </span>
        @endif
    @elseif(in_array($review->status, ['re_submit', 'returned']) && $review->received_status === 'received')
        {{-- This reviewer already received AND returned the transaction.
             They are the RETURNER, not the recipient. Show their return status only — no action button. --}}
        @php
            $isReturnToOrigin = in_array($review->return_type ?? '', ['return_to_originator', 'return_to_origin']);
        @endphp
        <span class="inline-flex items-center px-2 py-1 text-xs font-semibold rounded
            {{ $isReturnToOrigin ? 'text-orange-800 bg-orange-100' : 'text-purple-800 bg-purple-100' }}">
            <i data-lucide="{{ $isReturnToOrigin ? 'corner-down-left' : 'arrow-left-circle' }}" class="w-3 h-3 mr-1"></i>
            {{ $isReturnToOrigin ? 'Returned to Origin' : 'Returned to Previous' }}
        </span>
    @elseif(in_array($review->status, ['re_submit', 'returned']) && $review->received_status === 'not_received')
        {{-- Transaction returned but marked as not received --}}
        @if (auth()->user()->isHead() || auth()->user()->type === 'Staff')
            <button type="button"
                onclick="showResubmitModal('{{ encodeId($review->id) }}', '{{ $review->transaction->transaction_code }}', '{{ $review->revision_number }}')"
                class="inline-flex items-center px-2 py-1 bg-blue-600 hover:bg-blue-700 text-white text-xs font-medium rounded"
                title="Confirm Resubmission">
                <i data-lucide="rotate-ccw" class="w-4 h-4 mr-1"></i>
                Resubmit
            </button>
        @endif
    @elseif(in_array($review->status, ['approved', 'completed']))
        {{-- Review already processed - show view transaction button --}}
        <span class="inline-flex items-center px-2 py-1 text-xs font-semibold text-green-800 bg-green-100 rounded">
            <i data-lucide="check-circle" class="w-3 h-3 mr-1"></i>
            Processed
        </span>
        <a href="{{ route('transactions.show', $review->transaction) }}"
            class="btn btn-sm btn-ghost" title="View Transaction">
            <i data-lucide="eye" class="w-4 h-4"></i>
        </a>
    @endif
    @if(!in_array($review->status, ['approved', 'completed']))
        <a href="{{ route('transactions.reviews.review', $review) }}"
            class="btn btn-sm btn-ghost" title="View Review Details">
            <i data-lucide="eye" class="w-4 h-4"></i>
        </a>
    @endif
</div>

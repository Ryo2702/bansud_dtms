<div class="flex gap-1">
    @php
        $workflow = $review->transaction->workflow ?? null;
        $usesOfficeDays = $workflow && $workflow->time_calculation_method === 'office_days';
    @endphp

    @if ($review->status === 'pending' && $review->received_status === 'pending' && $review->iteration_number > 1)
        {{-- Transaction returned (to previous step or origin) and resubmitted, awaiting confirmation --}}
         @if (auth()->user()->isHead() || auth()->user()->type === 'Staff')
            {{-- Show Confirm Received/Not Received buttons for all workflows including office_days --}}
            <x-receive-action-buttons :reviewerId="encodeId($review->id)" :transactionCode="$review->transaction->transaction_code" />
        @else
            <span class="badge badge-warning badge-sm">
                <i data-lucide="clock" class="w-3 h-3 mr-1"></i>
                Awaiting Confirmation
            </span>
        @endif
    @elseif ($review->status === 'pending' && $review->received_status === 'pending')
        @if (auth()->user()->isHead() || auth()->user()->type === 'Staff')
            {{-- Show Confirm Received/Not Received buttons for all workflows including office_days --}}
            <x-receive-action-buttons :reviewerId="encodeId($review->id)" :transactionCode="$review->transaction->transaction_code" />
        @else
            <span class="badge badge-warning badge-sm">
                <i data-lucide="lock" class="w-3 h-3 mr-1"></i>
                Awaiting Receive by Head/Staff
            </span>
        @endif
    @elseif($review->status === 'pending' && $review->received_status === 'not_received')
        @if (auth()->user()->isHead() || auth()->user()->type === 'Staff')
            {{-- Show Confirm Received/Not Received buttons for all workflows including office_days --}}
            <x-receive-action-buttons :reviewerId="encodeId($review->id)" :transactionCode="$review->transaction->transaction_code" />
        @endif
    @elseif($review->status === 'pending' && $review->received_status === 'received')
        {{-- Show review button for received transactions (hidden for admin) --}}
        @if(!auth()->user()->isAdmin())
            @php
                $isResubmission = in_array($review->return_source ?? '', ['from_later_step', 'from_next_step']);
            @endphp
            <a href="{{ route('transactions.reviews.review', $review) }}"
                class="btn btn-primary btn-xs"
                title="{{ $isResubmission ? 'Resubmit Transaction' : 'Review Transaction' }}">
                <i data-lucide="{{ $isResubmission ? 'rotate-ccw' : 'clipboard-check' }}" class="w-4 h-4 mr-1"></i>
                {{ $isResubmission ? 'Resubmit' : 'Review' }}
            </a>
        @else
            <span class="badge badge-neutral badge-sm">
                <i data-lucide="eye-off" class="w-3 h-3 mr-1"></i>
                Admin View Only
            </span>
        @endif
    @elseif(in_array($review->status, ['re_submit', 'returned']) && $review->received_status === 'pending')
        {{-- Transaction returned, awaiting resubmission --}}
        @if (auth()->user()->isHead() || auth()->user()->type === 'Staff')
            <button type="button"
                onclick="showResubmitModal('{{ encodeId($review->id) }}', '{{ $review->transaction->transaction_code }}', '{{ $review->revision_number }}')"
                class="btn btn-primary btn-xs"
                title="Confirm Resubmission">
                <i data-lucide="rotate-ccw" class="w-4 h-4 mr-1"></i>
                Resubmit
            </button>
        @else
            <span class="badge badge-warning badge-sm">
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
        <span class="badge badge-sm {{ $review->isReturnToOrigin() ? 'badge-warning' : 'badge-secondary' }}">
            <i data-lucide="{{ $review->isReturnToOrigin() ? 'corner-down-left' : 'arrow-left-circle' }}" class="w-3 h-3 mr-1"></i>
            {{ $review->isReturnToOrigin() ? 'Returned to Origin' : 'Returned to Previous' }}
        </span>
    @elseif(in_array($review->status, ['re_submit', 'returned']) && $review->received_status === 'not_received')
        {{-- Transaction returned but marked as not received --}}
        @if (auth()->user()->isHead() || auth()->user()->type === 'Staff')
            <button type="button"
                onclick="showResubmitModal('{{ encodeId($review->id) }}', '{{ $review->transaction->transaction_code }}', '{{ $review->revision_number }}')"
                class="btn btn-primary btn-xs"
                title="Confirm Resubmission">
                <i data-lucide="rotate-ccw" class="w-4 h-4 mr-1"></i>
                Resubmit
            </button>
        @endif
    @elseif(in_array($review->status, ['approved', 'completed']))
        {{-- Review already processed - show view transaction button --}}
        <span class="badge badge-success badge-sm">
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

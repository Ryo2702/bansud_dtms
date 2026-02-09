<div class="flex gap-1">
    @php
        $workflow = $review->transaction->workflow ?? null;
        $usesOfficeDays = $workflow && $workflow->time_calculation_method === 'office_days';
    @endphp

    @if ($review->status === 'pending' && $review->received_status === 'pending')
        @if (auth()->user()->isHead() || auth()->user()->type === 'Staff')
            {{-- Show Receive/Not Received buttons for all workflows including office_days --}}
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
        @else
            <span class="inline-flex items-center px-2 py-1 text-xs font-semibold text-yellow-800 bg-yellow-100 rounded-full">
                <i data-lucide="lock" class="w-3 h-3 mr-1"></i>
                Awaiting Receive by Head/Staff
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

        {{-- Return to Previous Step button (only for heads/admins and if not the first step) --}}
        @if((auth()->user()->isHead() || auth()->user()->isAdmin()) &&
            $review->transaction->current_workflow_step > 1)
            <button type="button"
                onclick="showReturnModal('{{ encodeId($review->id) }}', '{{ $review->transaction->transaction_code }}', {{ $review->transaction->current_workflow_step }})"
                class="inline-flex items-center px-2 py-1 bg-orange-600 hover:bg-orange-700 text-white text-xs font-medium rounded"
                title="Return to Previous Step">
                <i data-lucide="corner-up-left" class="w-4 h-4 mr-1"></i>
                Return
            </button>
        @endif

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
    <a href="{{ route('transactions.reviews.review', $review) }}"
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

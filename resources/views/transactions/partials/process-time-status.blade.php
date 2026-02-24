{{-- Processing Time Status — delegates to <x-processing-status-badge> (single source of truth) --}}
@php
    $currentReviewer = $transaction->currentReviewer;

    // For returned/paused transactions there is no 'pending' reviewer, so
    // fall back to the most-recently-paused reviewer to show its paused state.
    if (!$currentReviewer && $transaction->transaction_status === 'in_progress') {
        $currentReviewer = $transaction->reviewers()
            ->where('is_processing_paused', true)
            ->latest('created_at')
            ->first();
    }

    // Scenario: ReturnTransactionAction creates a new pending reviewer (return_source set,
    // received_status still 'pending', is_processing_paused = false). The actual pause lives
    // on the reviewer who performed the return. Swap to that reviewer so the badge shows
    // "Paused" instead of "Not Received".
    if ($currentReviewer
        && !$currentReviewer->is_processing_paused
        && $currentReviewer->return_source
        && $currentReviewer->received_status === 'pending'
    ) {
        $pausedReviewer = $transaction->reviewers()
            ->where('is_processing_paused', true)
            ->latest('created_at')
            ->first();
        if ($pausedReviewer) {
            $currentReviewer = $pausedReviewer;
        }
    }
@endphp

@if ($transaction->transaction_status === 'completed')
    @php
        $isReceivedByOrigin = $transaction->receiving_status === 'received';
    @endphp
    @if ($isReceivedByOrigin)
        <span class="inline-flex items-center px-2 py-1 text-xs font-semibold rounded-full bg-blue-100 text-blue-800">
            <i data-lucide="check-check" class="w-3 h-3 mr-1"></i>
            Completed
        </span>
    @else
        <div class="inline-flex flex-col items-start">
            <span class="inline-flex items-center px-2 py-1 text-xs font-semibold rounded-full bg-orange-100 text-orange-800">
                <i data-lucide="package" class="w-3 h-3 mr-1"></i>
                Not Received
            </span>
            <span class="text-xs text-orange-700 mt-1 ml-1">
                By origin dept
            </span>
        </div>
    @endif
@elseif ($transaction->transaction_status === 'cancelled')
    <span class="inline-flex items-center px-2 py-1 text-xs font-semibold rounded-full bg-gray-100 text-gray-800">
        <i data-lucide="x-circle" class="w-3 h-3 mr-1"></i>
        Cancelled
    </span>
@elseif ($transaction->transaction_status === 'in_progress' && $currentReviewer)
    <x-processing-status-badge :reviewer="$currentReviewer" />
@elseif ($transaction->transaction_status === 'in_progress')
    {{-- In progress but no reviewer record found (edge case) --}}
    <span class="inline-flex items-center px-2 py-1 text-xs font-semibold rounded-full bg-blue-100 text-blue-800">
        <i data-lucide="clock" class="w-3 h-3 mr-1"></i>
        In Progress
    </span>
@endif

@php
    // Calculate if truly overdue based on time calculation method
    $isBeyondProcessing = false;
    if ($transaction->due_date && $transaction->transaction_status === 'in_progress') {
        $now = system_now();
        $dueDate = $transaction->due_date;
        $timeMethod = $transaction->workflow ? $transaction->workflow->time_calculation_method : 'calendar_days';

        if ($timeMethod === 'office_days') {
            $effectiveDueDate = $dueDate->copy();
            if ($effectiveDueDate->isWeekend()) {
                $effectiveDueDate = $effectiveDueDate->nextWeekday();
            }
            $isBeyondProcessing = $now->greaterThan($effectiveDueDate);
        } elseif ($timeMethod === 'working_hours') {
            $isBeyondProcessing = $now->greaterThan($dueDate);
        } else {
            $isBeyondProcessing = $dueDate->isPast();
        }
    }

    $currentReviewer = $transaction->currentReviewer;
@endphp

<div class="flex flex-wrap items-center gap-2">
    <a href="{{ route('transactions.show', $transaction) }}"
       class="btn btn-ghost btn-sm"
       title="View Details">
        <i data-lucide="eye" class="w-4 h-4 mr-1"></i>
        View
    </a>

    @if ($transaction->transaction_status !== 'cancelled' && !Auth::user()->isAdmin())
        {{-- Creator: Confirm Received / Not Received when returned to origin --}}
        @if (
            str_starts_with($transaction->current_state, 'returned_to_') &&
            Auth::id() === $transaction->created_by &&
            $currentReviewer &&
            $currentReviewer->reviewer_id === Auth::id() &&
            in_array($currentReviewer->received_status, ['pending', 'not_received'])
        )
            <x-receive-action-buttons
                :reviewerId="encodeId($currentReviewer->id)"
                :transactionCode="$transaction->transaction_code"
            />
        @endif

        {{-- Creator: Resubmit when returned and already received --}}
        @if (
            str_starts_with($transaction->current_state, 'returned_to_') &&
            Auth::id() === $transaction->created_by &&
            $currentReviewer &&
            $currentReviewer->reviewer_id === Auth::id() &&
            $currentReviewer->received_status === 'received'
        )
            <button type="button"
               onclick="openCreatorResubmitModal('{{ $transaction->hashId }}', '{{ $transaction->transaction_code }}')"
               class="btn btn-secondary btn-sm"
               title="Resubmit Returned Transaction">
                <i data-lucide="refresh-cw" class="w-4 h-4 mr-1"></i>
                Resubmit
            </button>
        @endif

        {{-- Resubmitted: Confirm Received (pending/not_received) — uses correct review receive endpoint --}}
        @if (
            $currentReviewer &&
            in_array($currentReviewer->received_status, ['pending', 'not_received']) &&
            $transaction->transaction_status === 'in_progress' &&
            str_contains($transaction->current_state, 'resubmitted') &&
            (auth()->user()->isHead() || auth()->user()->type === 'Staff') &&
            auth()->user()->department_id === $currentReviewer->department_id
        )
            <button type="button"
                    onclick="showReceiveModal('{{ encodeId($currentReviewer->id) }}', '{{ $transaction->transaction_code }}')"
                    class="btn btn-secondary btn-sm"
                    title="Confirm Received Resubmission">
                <i data-lucide="package-check" class="w-4 h-4 mr-1"></i>
                Confirm Received
            </button>
        @endif

        {{-- Resubmitted: Review (already received) — links directly to review page --}}
        @if (
            $currentReviewer &&
            $currentReviewer->received_status === 'received' &&
            $transaction->transaction_status === 'in_progress' &&
            str_contains($transaction->current_state, 'resubmitted') &&
            (auth()->user()->isHead()) &&
            auth()->user()->department_id === $currentReviewer->department_id
        )
            <a href="{{ route('transactions.reviews.review', $currentReviewer) }}"
               class="btn btn-primary btn-sm"
               title="Review Resubmission">
                <i data-lucide="clipboard-check" class="w-4 h-4 mr-1"></i>
                Review
            </a>
        @endif

        {{-- General: Reviewer Confirm Received / Not Received (all non-resubmitted in-progress workflows) --}}
        @if (
            (auth()->user()->isHead() || auth()->user()->type === 'Staff') &&
            $currentReviewer &&
            in_array($currentReviewer->received_status, ['pending', 'not_received']) &&
            $transaction->transaction_status === 'in_progress' &&
            auth()->user()->department_id === $currentReviewer->department_id &&
            !str_contains($transaction->current_state, 'resubmitted') &&
            $currentReviewer->reviewer_id !== $transaction->created_by
        )
            <x-receive-action-buttons :reviewerId="encodeId($currentReviewer->id)" :transactionCode="$transaction->transaction_code" />
        @endif

        @php
            $canConfirmReceipt = $transaction->transaction_status === 'completed' &&
                                 $transaction->receiving_status === 'pending' &&
                                 ($transaction->origin_department_id === Auth::user()->department_id ||
                                  ((Auth::user()->isHead() || Auth::user()->type === 'Staff') && isset($tab) && $tab === 'pending_receipt'));
        @endphp

        @if ($canConfirmReceipt)
            <button type="button"
                    onclick="openConfirmReceiveModal('{{ $transaction->hashId }}', '{{ $transaction->transaction_code }}')"
                    class="btn btn-success btn-sm"
                    title="Confirm Received">
                <i data-lucide="package-check" class="w-4 h-4 mr-1"></i>
                Confirm Received
            </button>
        @endif
    @endif

    {{-- Reminder button - only shown when transaction is overdue --}}
    @if ($transaction->transaction_status !== 'cancelled' && $isBeyondProcessing)
        @if (Auth::user()->isAdmin())
            <button type="button"
                    onclick="openReminderModal('{{ $transaction->hashId }}', '{{ $transaction->transaction_code }}')"
                    class="btn btn-error btn-sm"
                    title="Send Reminder">
                <i data-lucide="bell" class="w-4 h-4 mr-1"></i>
                Reminder
            </button>
        @elseif (Auth::user()->isHead())
            <button type="button"
                    onclick="openReminderModal('{{ $transaction->hashId }}', '{{ $transaction->transaction_code }}')"
                    class="btn btn-error btn-sm"
                    title="Send Follow-up">
                <i data-lucide="bell" class="w-4 h-4 mr-1"></i>
                Follow-up
            </button>
        @endif
    @endif
</div>

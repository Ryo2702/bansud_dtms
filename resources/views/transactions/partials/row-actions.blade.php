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

    $isNotReceivedByOrigin = $transaction->receiving_status === 'pending' && $transaction->transaction_status === 'completed';

    $currentReviewer = $transaction->currentReviewer;
    $isNotReceivedByReviewer = $currentReviewer &&
                               $currentReviewer->received_status === 'pending' &&
                               $transaction->transaction_status === 'in_progress';

    $isOverdueAndReceived = $isBeyondProcessing && (!$currentReviewer || $currentReviewer->received_status === 'received');

    $showReminder = $isNotReceivedByOrigin || $isNotReceivedByReviewer || $isBeyondProcessing;

    $reminderType = false;
    $showOverdue = false;
    if ($isNotReceivedByOrigin) {
        $reminderType = 'origin';
    } elseif ($isNotReceivedByReviewer) {
        $reminderType = 'reviewer';
    } elseif ($isOverdueAndReceived) {
        $reminderType = false;
        $showOverdue = true;
    }
@endphp

<div class="flex items-center gap-2">
    <a href="{{ route('transactions.show', $transaction) }}"
       class="inline-flex items-center px-3 py-1 text-xs font-medium text-blue-700 bg-blue-100 rounded-lg hover:bg-blue-200 transition-colors"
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
               class="inline-flex items-center px-3 py-1 text-xs font-medium text-white bg-indigo-600 rounded-lg hover:bg-indigo-700 transition-colors"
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
                    class="inline-flex items-center px-3 py-1 text-xs font-medium text-white bg-purple-600 rounded-lg hover:bg-purple-700 transition-colors"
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
               class="inline-flex items-center px-3 py-1 text-xs font-medium text-white bg-indigo-600 rounded-lg hover:bg-indigo-700 transition-colors"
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
                    class="inline-flex items-center px-3 py-1 text-xs font-medium text-white bg-green-600 rounded-lg hover:bg-green-700 transition-colors"
                    title="Confirm Received">
                <i data-lucide="package-check" class="w-4 h-4 mr-1"></i>
                Confirm Received
            </button>
        @endif
    @endif

    {{-- Reminder button - Available for both admins and users --}}
    @if ($transaction->transaction_status !== 'cancelled' && $showReminder)
        <button type="button"
                onclick="openReminderModal('{{ $transaction->hashId }}', '{{ $transaction->transaction_code }}', {{ $showOverdue ? 'true' : 'false' }}, {{ $reminderType ? "'" . $reminderType . "'" : 'false' }})"
                class="inline-flex items-center px-3 py-1 text-xs font-medium text-white {{ $showOverdue ? 'bg-red-600 hover:bg-red-700' : 'bg-yellow-600 hover:bg-yellow-700' }} rounded-lg transition-colors"
                title="Send Reminder">
            <i data-lucide="bell" class="w-4 h-4 mr-1"></i>
            Reminder
        </button>
    @endif
</div>

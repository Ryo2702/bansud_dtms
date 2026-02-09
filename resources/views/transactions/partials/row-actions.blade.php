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

    $reminderType = 'false';
    $showOverdue = 'false';
    if ($isNotReceivedByOrigin) {
        $reminderType = "'origin'";
    } elseif ($isNotReceivedByReviewer) {
        $reminderType = "'reviewer'";
    } elseif ($isOverdueAndReceived) {
        $reminderType = 'false';
        $showOverdue = 'true';
    }
@endphp

<div class="flex items-center gap-2">
    <a href="{{ route('transactions.show', $transaction) }}"
       class="inline-flex items-center px-3 py-1 text-xs font-medium text-blue-700 bg-blue-100 rounded-lg hover:bg-blue-200 transition-colors"
       title="View Details">
        <i data-lucide="eye" class="w-4 h-4 mr-1"></i>
        View
    </a>

    @if ($transaction->transaction_status !== 'cancelled')
        @if (str_starts_with($transaction->current_state, 'returned_to_'))
            <form action="{{ route('transactions.creator-resubmit', $transaction) }}" method="POST" class="inline">
                @csrf
                <button type="submit"
                        class="inline-flex items-center px-3 py-1 text-xs font-medium text-white bg-green-600 rounded-lg hover:bg-green-700 transition-colors"
                        title="Resubmit Transaction">
                    <i data-lucide="send" class="w-4 h-4 mr-1"></i>
                    Resubmit
                </button>
            </form>
        @endif

        @if ($tab === 'pending_receipt' && $transaction->transaction_status === 'completed' && $transaction->receiving_status === 'pending')
            <button type="button"
                    onclick="openConfirmReceiveModal('{{ $transaction->hashId }}', '{{ $transaction->transaction_code }}')"
                    class="inline-flex items-center px-3 py-1 text-xs font-medium text-white bg-green-600 rounded-lg hover:bg-green-700 transition-colors"
                    title="Confirm Received">
                <i data-lucide="package-check" class="w-4 h-4 mr-1"></i>
                Confirm Received
            </button>
        @endif

        @if ($showReminder)
            <button type="button"
                    onclick="openReminderModal('{{ $transaction->hashId }}', '{{ $transaction->transaction_code }}', {{ $showOverdue }}, {{ $reminderType }})"
                    class="inline-flex items-center px-3 py-1 text-xs font-medium text-white {{ $showOverdue === 'true' ? 'bg-red-600 hover:bg-red-700' : 'bg-yellow-600 hover:bg-yellow-700' }} rounded-lg transition-colors"
                    title="Send Reminder">
                <i data-lucide="bell" class="w-4 h-4 mr-1"></i>
                Reminder
            </button>
        @endif
    @endif
</div>

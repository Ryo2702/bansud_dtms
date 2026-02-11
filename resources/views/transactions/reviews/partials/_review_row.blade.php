<tr class="hover:bg-gray-50 {{ $review->isOverdue() ? 'bg-red-50' : '' }}">
    <td class="px-4 py-3">
        <span class="text-sm text-gray-600">#{{ $review->id }}</span>
    </td>
    <td class="px-4 py-3">
        <span class="font-mono font-semibold text-gray-700">{{ $review->transaction->workflow_id ?? 'N/A' }}</span>
    </td>
    <td class="px-4 py-3">
        <a href="{{ route('transactions.show', $review->transaction) }}"
            class="font-mono font-bold text-primary hover:underline">
            {{ $review->transaction->transaction_code }}
        </a>
        @if ($review->status === 're_submit')
            <span class="inline-flex items-center px-2 py-0.5 text-xs font-semibold text-orange-800 bg-orange-100 rounded ml-1">
                <i data-lucide="arrow-left-circle" class="w-3 h-3 mr-1"></i>
                Returned - Awaiting Resubmission
            </span>
        @elseif ($review->iteration_number > 1)
            <span class="inline-flex items-center px-2 py-0.5 text-xs font-semibold text-cyan-800 bg-cyan-100 rounded ml-1">
                <i data-lucide="refresh-cw" class="w-3 h-3 mr-1"></i>
                Resubmission #{{ $review->iteration_number }}
            </span>
        @endif
    </td>
    <td class="px-4 py-3">
        <div class="font-medium">
            {{ $review->transaction->workflow->transaction_name ?? ($review->transaction->transactionType->name ?? 'N/A') }}
        </div>
    </td>
    <td class="px-4 py-3">
        @include('transactions.reviews.partials._requested_by', ['transaction' => $review->transaction])
    </td>
    <td class="px-4 py-3">
        @include('transactions.reviews.partials._origin_department', ['review' => $review])
    </td>
    <td class="px-4 py-3">
        @include('transactions.reviews.partials._workflow_progress', ['transaction' => $review->transaction])
    </td>
    <td class="px-4 py-3">
        @include('transactions.reviews.partials._current_step', ['transaction' => $review->transaction])
    </td>
    <td class="px-4 py-3">
        @include('transactions.reviews.partials._urgency_badge', ['urgency' => $review->transaction->level_of_urgency])
    </td>
    <td class="px-4 py-3">
        @include('transactions.reviews.partials._date_filed', ['date' => $review->transaction->created_at])
    </td>
    <td class="px-4 py-3">
        @include('transactions.reviews.partials._expected_release', ['transaction' => $review->transaction])
    </td>
    <td class="px-4 py-3">
        @include('transactions.reviews.partials._processing_time_badge', ['review' => $review])
    </td>
    <td class="px-4 py-3">
        @include('transactions.reviews.partials._grace_period', ['review' => $review])
    </td>
    <td class="px-4 py-3">
        @include('transactions.reviews.partials._receiving_status', ['review' => $review])
    </td>
    <td class="px-4 py-3">
        @include('transactions.reviews.partials._review_status', ['review' => $review])
    </td>
    <td class="px-4 py-3">
        @include('transactions.reviews.partials._actions', ['review' => $review])
    </td>
</tr>

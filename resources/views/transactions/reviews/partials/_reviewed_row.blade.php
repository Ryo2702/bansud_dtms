<tr class="hover:bg-gray-50">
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
        @include('transactions.reviews.partials._current_step', ['transaction' => $review->transaction])
    </td>
    <td class="px-4 py-3">
        @include('transactions.reviews.partials._urgency_badge', ['urgency' => $review->transaction->level_of_urgency])
    </td>
    <td class="px-4 py-3">
        @if ($review->reviewed_at)
            <div class="text-sm">
                {{ $review->reviewed_at->format('M d, Y') }}
            </div>
            <div class="text-xs text-gray-500">
                {{ $review->reviewed_at->format('h:i A') }}
            </div>
        @else
            <span class="text-gray-400">-</span>
        @endif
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
        @if($review->approve_type === 'resubmit')
            <span class="inline-flex items-center px-2 py-1 text-xs font-semibold text-blue-800 bg-blue-100 rounded-full">
                <i data-lucide="rotate-ccw" class="w-3 h-3 mr-1"></i>
                Resubmitted
            </span>
        @else
            <span class="inline-flex items-center px-2 py-1 text-xs font-semibold text-green-800 bg-green-100 rounded-full">
                <i data-lucide="check" class="w-3 h-3 mr-1"></i>
                Approved
            </span>
        @endif
    </td>
    <td class="px-4 py-3">
        <a href="{{ route('transactions.reviews.review', $review) }}"
            class="px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-100 rounded-lg transition-colors"
            title="View Review Details">
            <i data-lucide="eye" class="w-4 h-4 mr-1"></i>
            View
        </a>
    </td>
</tr>

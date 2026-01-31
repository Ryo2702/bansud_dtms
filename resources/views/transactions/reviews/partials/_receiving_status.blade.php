@if ($review->received_status === 'received')
    <span class="inline-flex items-center px-2 py-1 text-xs font-semibold text-green-800 bg-green-100 rounded-full">
        <i data-lucide="package-check" class="w-3 h-3 mr-1"></i>
        Received
    </span>
    @if ($review->receivedByStaff)
        <div class="text-xs text-gray-500 mt-1">
            by {{ $review->receivedByStaff->full_name }}
        </div>
    @elseif ($review->receivedBy)
        <div class="text-xs text-gray-500 mt-1">
            by {{ $review->receivedBy->name }}
        </div>
    @endif
@elseif($review->received_status === 'not_received')
    <span class="inline-flex items-center px-2 py-1 text-xs font-semibold text-red-800 bg-red-100 rounded-full">
        <i data-lucide="package-x" class="w-3 h-3 mr-1"></i>
        Not Received
    </span>
    @if ($review->receivedByStaff)
        <div class="text-xs text-gray-500 mt-1">
            by {{ $review->receivedByStaff->full_name }}
        </div>
    @elseif ($review->receivedBy)
        <div class="text-xs text-gray-500 mt-1">
            by {{ $review->receivedBy->name }}
        </div>
    @endif
@else
    <span class="inline-flex items-center px-2 py-1 text-xs font-semibold text-yellow-800 bg-yellow-100 rounded-full">
        <i data-lucide="package" class="w-3 h-3 mr-1"></i>
        Pending
    </span>
@endif

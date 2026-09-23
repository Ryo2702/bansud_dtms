@if ($review->received_status === 'received')
    <span class="badge badge-success badge-sm">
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
    <span class="badge badge-error badge-sm">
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
    <span class="badge badge-warning badge-sm">
        <i data-lucide="package" class="w-3 h-3 mr-1"></i>
        Pending
    </span>
@endif

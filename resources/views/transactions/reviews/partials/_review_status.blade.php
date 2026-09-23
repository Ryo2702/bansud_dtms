@if ($review->status === 'pending')
    <span class="badge badge-warning badge-sm">
        Pending Review
    </span>
@elseif($review->status === 'approved')
    @if($review->approve_type === 'resubmit')
        <span class="badge badge-primary badge-sm">
            <i data-lucide="rotate-ccw" class="w-3 h-3 mr-1"></i>
            Resubmitted
        </span>
    @else
        <span class="badge badge-success badge-sm">
            <i data-lucide="check" class="w-3 h-3 mr-1"></i>
            Approved
        </span>
    @endif
@elseif($review->status === 'rejected')
    <span class="badge badge-error badge-sm">
        <i data-lucide="x" class="w-3 h-3 mr-1"></i>
        Rejected
    </span>
@elseif($review->status === 'returned')
    @php
        $returnedToDept = null;
        if (!$review->isReturnToOrigin() && $review->returnedToReviewer && $review->returnedToReviewer->department) {
            $returnedToDept = $review->returnedToReviewer->department->name;
        }
    @endphp
    @if($review->isReturnToOrigin())
        <span class="badge badge-warning badge-sm"
            title="Returned to Origin Department">
            <i data-lucide="corner-down-left" class="w-3 h-3 mr-1"></i>
            Returned to Origin
        </span>
    @else
        <span class="badge badge-secondary badge-sm"
            @if($returnedToDept) title="Returned to {{ $returnedToDept }}" @endif>
            <i data-lucide="arrow-left-circle" class="w-3 h-3 mr-1"></i>
            Returned to Previous
        </span>
    @endif
@elseif(in_array($review->status, ['re_submit', 'return_to_orginating']))
    <span class="badge badge-warning badge-sm">
        <i data-lucide="corner-down-left" class="w-3 h-3 mr-1"></i>
        @if($review->status === 're_submit')
            Returned to Creator
        @else
            Returned
        @endif
    </span>
@else
    <span class="badge badge-neutral badge-sm">
        {{ ucfirst($review->status) }}
    </span>
@endif

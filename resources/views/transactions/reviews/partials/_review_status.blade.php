@if ($review->status === 'pending')
    <span class="inline-flex items-center px-2 py-1 text-xs font-semibold text-yellow-800 bg-yellow-100 rounded-full">
        Pending Review
    </span>
@elseif($review->status === 'approved')
    <span class="inline-flex items-center px-2 py-1 text-xs font-semibold text-green-800 bg-green-100 rounded-full">
        <i data-lucide="check" class="w-3 h-3 mr-1"></i>
        Approved
    </span>
@elseif($review->status === 'rejected')
    <span class="inline-flex items-center px-2 py-1 text-xs font-semibold text-red-800 bg-red-100 rounded-full">
        <i data-lucide="x" class="w-3 h-3 mr-1"></i>
        Rejected
    </span>
@elseif($review->status === 'returned')
    @php
        $returnType = $review->return_type ?? '';
        $isReturnToOrigin = in_array($returnType, ['return_to_originator', 'return_to_origin']);
        $returnedToDept = null;
        if (!$isReturnToOrigin && $review->returnedToReviewer && $review->returnedToReviewer->department) {
            $returnedToDept = $review->returnedToReviewer->department->name;
        }
    @endphp
    @if($isReturnToOrigin)
        <span class="inline-flex items-center px-2 py-1 text-xs font-semibold text-orange-800 bg-orange-100 rounded-full"
            title="Returned to Origin Department">
            <i data-lucide="corner-down-left" class="w-3 h-3 mr-1"></i>
            Returned to Origin
        </span>
    @else
        <span class="inline-flex items-center px-2 py-1 text-xs font-semibold text-purple-800 bg-purple-100 rounded-full"
            @if($returnedToDept) title="Returned to {{ $returnedToDept }}" @endif>
            <i data-lucide="arrow-left-circle" class="w-3 h-3 mr-1"></i>
            Returned to Previous
        </span>
    @endif
@elseif(in_array($review->status, ['re_submit', 'return_to_orginating']))
    <span class="inline-flex items-center px-2 py-1 text-xs font-semibold text-orange-800 bg-orange-100 rounded-full">
        <i data-lucide="corner-down-left" class="w-3 h-3 mr-1"></i>
        @if($review->status === 're_submit')
            Returned to Creator
        @else
            Returned
        @endif
    </span>
@else
    <span class="inline-flex items-center px-2 py-1 text-xs font-semibold text-gray-800 bg-gray-100 rounded-full">
        {{ ucfirst($review->status) }}
    </span>
@endif

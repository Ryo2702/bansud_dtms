{{-- Skip Status Badge --}}
@if($review->isSkipped())
    <div class="flex flex-col gap-1">
        <span class="badge {{ $review->getSkipCategoryBadgeClass() }} text-xs">
            <i data-lucide="fast-forward" class="w-3 h-3 mr-1"></i>
            Skipped
        </span>
        <span class="text-xs text-gray-500">{{ $review->getSkipCategoryLabel() }}</span>
        @if($review->wasReturnedAfterSkip())
            <span class="badge badge-info text-xs mt-1">
                <i data-lucide="corner-down-left" class="w-3 h-3 mr-1"></i>
                Returned
            </span>
        @endif
    </div>
@else
    @include('transactions.reviews.partials._review_status', ['review' => $review])
@endif

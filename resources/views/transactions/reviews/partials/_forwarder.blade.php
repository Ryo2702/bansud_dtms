@php
    // Determine who forwarded this transaction
    $forwarder = null;
    $forwarderDepartment = null;

    if ($review->previousReviewer) {
        $forwarder = $review->previousReviewer;
        $forwarderDepartment = $review->previousReviewer->department;
    } else {
        // Find the last approved reviewer before this one
        $lastApprovedReviewer = $review->transaction
            ->reviewers()
            ->where('status', 'approved')
            ->where('created_at', '<', $review->created_at)
            ->latest('reviewed_at')
            ->first();

        if ($lastApprovedReviewer) {
            $forwarder = $lastApprovedReviewer->reviewer;
            $forwarderDepartment = $lastApprovedReviewer->department;
        } else {
            // First step - from creator
            $forwarder = $review->transaction->creator;
            $forwarderDepartment = $review->transaction->originDepartment;
        }
    }

    $forwarderName = $forwarder->name ?? 'Unknown';
    $forwarderDeptName = $forwarderDepartment->name ?? 'N/A';
@endphp

<div class="flex items-center gap-2">
    <div class="avatar">
        <div class="w-8 rounded-full">
            @if($forwarderDepartment && $forwarderDepartment->logo)
                <img src="{{ asset('storage/' . $forwarderDepartment->logo) }}" alt="{{ $forwarderDeptName }}" class="object-cover" />
            @else
                <div class="w-8 h-8 bg-gray-200 rounded-full flex items-center justify-center">
                    <i data-lucide="building-2" class="w-4 h-4 text-gray-500"></i>
                </div>
            @endif
        </div>
    </div>
    <div>
        <div class="text-sm font-medium">{{ $forwarderName }}</div>
        <div class="text-xs text-gray-500">
            <span class="badge badge-outline badge-xs">
                <i data-lucide="building-2" class="w-3 h-3 mr-1"></i>
                {{ $forwarderDeptName }}
            </span>
        </div>
    </div>
</div>

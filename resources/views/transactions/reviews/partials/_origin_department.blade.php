@php
    // Always show the origin department (where transaction was created)
    $originDepartment = $review->transaction->originDepartment;
    $originDeptName = $originDepartment->name ?? 'N/A';
@endphp

<div class="flex items-center gap-2">
    @if($originDepartment && $originDepartment->logo)
        <div class="w-8 h-8 rounded-full ring-2 ring-gray-300 ring-offset-1 flex-shrink-0">
            <img src="{{ asset('storage/' . $originDepartment->logo) }}"
                alt="{{ $originDeptName }}"
                class="rounded-full object-cover w-full h-full" />
        </div>
    @else
        <div class="w-8 h-8 bg-gray-200 rounded-full flex items-center justify-center ring-2 ring-gray-300 ring-offset-1">
            <i data-lucide="building-2" class="w-4 h-4 text-gray-500"></i>
        </div>
    @endif
    <span class="font-medium text-sm">{{ $originDeptName }}</span>
</div>

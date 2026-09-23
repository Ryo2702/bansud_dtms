{{-- Consolidated Requested By display with full fallback chain --}}
@if ($transaction->requested_by_staff_id && $transaction->requestedByStaff)
    {{-- Priority 1: Show staff member who requested --}}
    <div class="font-medium text-lg">
        {{ $transaction->requestedByStaff->full_name }}
        <span class="text-sm text-gray-500">({{ $transaction->requestedByStaff->position ?? $transaction->requestedByStaff->role }})</span>
    </div>
@elseif ($transaction->requester)
    {{-- Priority 2: Show user who requested --}}
    <div class="font-medium text-lg">
        {{ $transaction->requester->name }}
        @if ($transaction->requester->email)
            <span class="text-sm text-gray-500">({{ $transaction->requester->email }})</span>
        @endif
    </div>
@else
    {{-- Priority 3: Fall back to creator --}}
    <div class="font-medium text-lg">
        {{ $transaction->creator->full_name ?? 'N/A' }}
    </div>
@endif

{{-- Show creator attribution if different from requester --}}
@if ($transaction->creator && (($transaction->requested_by_staff_id && $transaction->creator->id != $transaction->requestedByStaff?->user_id) || ($transaction->requested_by && $transaction->creator->id != $transaction->requested_by)))
    <div class="mt-1 text-xs text-dtms-primary">
        <i data-lucide="user-plus" class="w-3 h-3 inline"></i>
        Created by: {{ $transaction->creator->name }}
    </div>
@endif

@if ($transaction->requested_by_staff_id && $transaction->requestedByStaff)
    {{-- Show staff member who requested --}}
    <div class="font-medium">{{ $transaction->requestedByStaff->full_name }}</div>
    <div class="text-xs text-gray-500">
        {{ $transaction->requestedByStaff->position ?? $transaction->requestedByStaff->role }}
    </div>
@elseif ($transaction->requester)
    {{-- Show user who requested --}}
    <div class="font-medium">{{ $transaction->requester->name }}</div>
@endif

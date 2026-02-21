{{-- Processing Time Status — delegates to <x-processing-status-badge> (single source of truth) --}}
@php
    $currentReviewer = $transaction->currentReviewer;
@endphp

@if ($transaction->transaction_status === 'completed')
    @php
        $isReceivedByOrigin = $transaction->receiving_status === 'received';
    @endphp
    @if ($isReceivedByOrigin)
        <span class="inline-flex items-center px-2 py-1 text-xs font-semibold rounded-full bg-blue-100 text-blue-800">
            <i data-lucide="check-check" class="w-3 h-3 mr-1"></i>
            Completed
        </span>
    @else
        <div class="inline-flex flex-col items-start">
            <span class="inline-flex items-center px-2 py-1 text-xs font-semibold rounded-full bg-orange-100 text-orange-800">
                <i data-lucide="package" class="w-3 h-3 mr-1"></i>
                Not Received
            </span>
            <span class="text-xs text-orange-700 mt-1 ml-1">
                By origin dept
            </span>
        </div>
    @endif
@elseif ($transaction->transaction_status === 'cancelled')
    <span class="inline-flex items-center px-2 py-1 text-xs font-semibold rounded-full bg-gray-100 text-gray-800">
        <i data-lucide="x-circle" class="w-3 h-3 mr-1"></i>
        Cancelled
    </span>
@elseif ($transaction->transaction_status === 'in_progress' && $currentReviewer)
    <x-processing-status-badge :reviewer="$currentReviewer" />
@endif

{{-- Receive Action Buttons Component
    Display "Confirm Received" (green) and "Not Received" (red) button pair
    
    @props
    - reviewerId: Encoded reviewer ID (use encodeId($reviewer->id))
    - transactionCode: Transaction code for modals
    - showLabel: Optional label text (default: none)
--}}
@props(['reviewerId', 'transactionCode', 'showLabel' => false])

<button type="button"
    onclick="showReceiveModal('{{ $reviewerId }}', '{{ $transactionCode }}')"
    class="btn btn-success btn-sm"
    title="Confirm Receipt">
    <i data-lucide="package-check" class="w-4 h-4 mr-1"></i>
    Confirm Received
</button>
<button type="button"
    onclick="showNotReceivedModal('{{ $reviewerId }}', '{{ $transactionCode }}')"
    class="btn btn-error btn-sm"
    title="Mark as Not Received">
    <i data-lucide="package-x" class="w-4 h-4 mr-1"></i>
    Not Received
</button>

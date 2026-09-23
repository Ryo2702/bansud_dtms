{{-- Receive / Resubmit Modals — only rendered when the reviewer is still pending and has NOT received the transaction yet --}}
@if(!isset($reviewer) || ($reviewer->status === 'pending' && $reviewer->received_status !== 'received'))

{{-- Receive Confirmation Modal --}}
<x-receive-modal
    id="receiveModal"
    title="Confirm Receipt of Transaction"
    type="received"
    icon="package-check"
    iconColor="green"
    hasReceiverSelection="true"
>
    <x-slot:warning>
        <ul class="list-disc list-inside space-y-1">
            <li>The review timer will start immediately after receiving</li>
            <li>You must complete the review before the deadline</li>
            <li>This action cannot be undone</li>
        </ul>
    </x-slot:warning>
    By clicking "Confirm Receipt", you acknowledge that you have received this transaction and the review
    timer will begin.
</x-receive-modal>

{{-- Not Received Modal --}}
<x-receive-modal
    id="notReceivedModal"
    title="Mark as Not Received"
    type="not_received"
    icon="package-x"
    iconColor="red"
>
    This transaction will be marked as not received. The review timer will <strong>not start</strong>
    until the transaction is marked as received.<br><br>
    Are you sure you want to mark this transaction as not received?
</x-receive-modal>

{{-- Resubmit Modal --}}
<x-receive-modal
    id="resubmitModal"
    title="Confirm Resubmission Receipt"
    type="resubmit"
    icon="refresh-cw"
    iconColor="cyan"
>
    <x-slot:warning>
        <ul class="list-disc list-inside space-y-1">
            <li>This transaction has been corrected and is ready for re-review</li>
            <li>The review timer will start immediately after resubmission</li>
            <li>You must complete the review before the deadline</li>
            <li>This action cannot be undone</li>
        </ul>
    </x-slot:warning>
    By clicking "Confirm Resubmission", you acknowledge that the corrections have been made and the transaction is ready for the next review cycle.
</x-receive-modal>


@endif

@php
    $isResubmission = isset($reviewer) && in_array($reviewer->return_source ?? '', ['from_later_step', 'from_next_step']);
@endphp
{{-- Approve Confirmation Modal — always rendered so the review actions JS can find it --}}
<x-modal id="approveConfirmModal" title="{{ $isResubmission ? 'Confirm Resubmission' : 'Confirm Approval' }}" size="md">
    <div class="space-y-4">
        <div class="flex items-center gap-3 rounded-lg border border-dtms-success/30 bg-dtms-success/10 p-4">
            <i data-lucide="{{ $isResubmission ? 'rotate-ccw' : 'check-circle' }}" class="h-8 w-8 text-dtms-success"></i>
            <div class="flex-1">
                <p class="font-semibold text-dtms-secondary">Confirm Your Decision</p>
                <p class="text-sm text-dtms-secondary">Action: <span id="approveConfirmActionType" class="font-bold"></span></p>
            </div>
        </div>

        <div class="rounded-lg border border-dtms-warning/30 bg-dtms-warning/10 p-4">
            <div class="flex gap-2">
                <i data-lucide="alert-triangle" class="mt-0.5 h-5 w-5 shrink-0 text-dtms-warning"></i>
                <div class="text-sm text-dtms-secondary">
                    <p class="font-semibold mb-1">Important:</p>
                    <ul class="list-disc list-inside space-y-1">
                        <li>This action cannot be undone</li>
                        <li>The transaction will move forward in the workflow</li>
                    </ul>
                </div>
            </div>
        </div>

        <p class="text-sm text-gray-600">
            Are you sure you want to proceed with this action?
        </p>
    </div>

    <x-slot name="actions">
        <button type="button"
            class="btn btn-ghost"
            onclick="window['approveConfirmModal'].close()">
            Cancel
        </button>
        <button type="button" id="approveConfirmBtn"
            class="btn btn-success">
            <i data-lucide="check" class="w-4 h-4"></i>
            Confirm
        </button>
    </x-slot>
</x-modal>

{{-- Return Confirmation Modal — always rendered so the review actions JS can find it --}}
<x-modal id="returnConfirmModal" title="Confirm Return" size="md">
    <div class="space-y-4">
        <div class="flex items-center gap-3 rounded-lg border border-dtms-warning/30 bg-dtms-warning/10 p-4">
            <i data-lucide="corner-up-left" class="h-8 w-8 text-dtms-warning"></i>
            <div class="flex-1">
                <p class="font-semibold text-dtms-secondary">Return Transaction</p>
                <p class="text-sm text-dtms-secondary">To: <span id="returnConfirmTarget" class="font-bold"></span></p>
            </div>
        </div>

        <div class="rounded-lg border border-dtms-warning/30 bg-dtms-warning/10 p-4">
            <div class="flex gap-2">
                <i data-lucide="alert-triangle" class="mt-0.5 h-5 w-5 shrink-0 text-dtms-warning"></i>
                <div class="text-sm text-dtms-secondary">
                    <p class="font-semibold mb-1">Important:</p>
                    <ul class="list-disc list-inside space-y-1">
                        <li>The selected reviewer will be notified</li>
                        <li>They must receive and process this transaction again</li>
                        <li>This action cannot be undone</li>
                    </ul>
                </div>
            </div>
        </div>

        <p class="text-sm text-gray-600">
            Are you sure you want to return this transaction?
        </p>
    </div>

    <x-slot name="actions">
        <button type="button"
            class="btn btn-ghost"
            onclick="window['returnConfirmModal'].close()">
            Cancel
        </button>
        <button type="button" id="returnConfirmBtn"
            class="btn btn-warning">
            <i data-lucide="corner-up-left" class="w-4 h-4"></i>
            Confirm Return
        </button>
    </x-slot>
</x-modal>

{{-- Reminder Modal for sending reminders --}}
<x-transactions.reminder-modal />

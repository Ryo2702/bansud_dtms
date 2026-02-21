<x-receive-modal
    id="confirmReceiveModal"
    title="Confirm Transaction Receipt"
    type="received"
    icon="package-check"
    iconColor="green"
>
    <x-slot:warning>
        Once confirmed, this transaction will be marked as received and completed. This action cannot be undone.
    </x-slot:warning>
    Are you sure you want to confirm that you have received this transaction?
</x-receive-modal>

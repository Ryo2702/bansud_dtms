{{-- Next Reviewer Receive Modal --}}
<x-receive-modal
    id="nextReviewerReceiveModal"
    title="Mark as Received (Next Reviewer)"
    type="received"
    icon="package-check"
    iconColor="green"
    hasNextReviewerInfo="true"
    :warning="null"
>
    By clicking "Confirm Receipt", you acknowledge that the next reviewer is ready to receive this transaction.
</x-receive-modal>

{{-- Next Reviewer Not Received Modal --}}
<x-receive-modal
    id="nextReviewerNotReceivedModal"
    title="Mark as Not Received (Next Reviewer)"
    type="not_received"
    icon="package-x"
    iconColor="red"
    hasNextReviewerInfo="true"
    :warning="null"
>
    Are you sure you want to mark this as not received for the next reviewer?
</x-receive-modal>

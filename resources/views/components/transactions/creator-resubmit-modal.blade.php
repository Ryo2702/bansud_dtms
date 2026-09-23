<x-modal id="creatorResubmitModal" title="Resubmit Transaction" size="md">
    <form id="creatorResubmitForm" method="POST" action="">
        @csrf
        <div class="space-y-4">
            <div class="flex items-center gap-3 rounded-lg border border-dtms-secondary/20 bg-dtms-secondary/10 p-4">
                <div class="flex-shrink-0">
                    <i data-lucide="refresh-cw" class="h-10 w-10 text-dtms-secondary"></i>
                </div>
                <div>
                    <h4 class="text-sm font-semibold text-dtms-secondary">Resubmit Transaction</h4>
                    <p class="mt-1 text-sm text-dtms-secondary">Provide details for returning this transaction to the review process.</p>
                </div>
            </div>

            <div class="p-4 bg-gray-50 rounded-lg">
                <div class="text-sm">
                    <span class="font-medium text-gray-700">Document Tracking Number:</span>
                    <span class="ml-2 font-mono text-gray-900" id="creatorResubmitModalTransactionCode">-</span>
                </div>
            </div>

            <div class="space-y-3">
                <div>
                    <label for="resubmission_category" class="mb-1 block text-sm font-medium text-gray-700">Resubmission Category <span class="text-dtms-error">*</span></label>
                    <select id="resubmission_category" name="resubmission_category" required
                            class="select">
                        <option value="">Select Category</option>
                        <option value="documents_completed">Documents Completed</option>
                        <option value="information_corrected">Information Corrected</option>
                        <option value="signatures_completed">Signatures Completed</option>
                        <option value="compliance_resolved">Compliance Resolved</option>
                        <option value="budget_addressed">Budget Addressed</option>
                        <option value="policy_adhered">Policy Adhered</option>
                        <option value="technical_fixed">Technical Fixed</option>
                        <option value="other">Other</option>
                    </select>
                </div>

                <div>
                    <label for="remarks" class="block text-sm font-medium text-gray-700 mb-1">Remarks / Reason (Optional)</label>
                    <textarea id="remarks" name="remarks" rows="3"
                              class="textarea"
                              placeholder="Provide any additional details..."></textarea>
                </div>
            </div>
        </div>

        <x-slot name="actions">
            <button type="button"
                    onclick="window['creatorResubmitModal'].close()"
                    class="btn btn-ghost btn-sm">
                Cancel
            </button>
            <button type="submit" form="creatorResubmitForm"
                    class="btn btn-primary">
                <i data-lucide="refresh-cw" class="w-4 h-4"></i>
                Submit
            </button>
        </x-slot>
    </form>
</x-modal>

<script>
    function openCreatorResubmitModal(transactionId, transactionCode) {
        document.getElementById('creatorResubmitModalTransactionCode').textContent = transactionCode;
        
        let form = document.getElementById('creatorResubmitForm');
        form.action = `/transactions/${transactionId}/creator-resubmit`;
        
        // Reset fields
        document.getElementById('resubmission_category').value = '';
        document.getElementById('remarks').value = '';
        
        // Use standard modal open if using standard <dialog> or custom logic
        const modal = document.getElementById('creatorResubmitModal');
        if (typeof modal.showModal === 'function') {
            modal.showModal();
        } else if (window['creatorResubmitModal'] && window['creatorResubmitModal'].showModal) {
            window['creatorResubmitModal'].showModal();
        }
    }
</script>

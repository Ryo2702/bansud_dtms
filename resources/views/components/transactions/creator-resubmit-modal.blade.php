<x-modal id="creatorResubmitModal" title="Resubmit Transaction" size="md">
    <form id="creatorResubmitForm" method="POST" action="">
        @csrf
        <div class="space-y-4">
            <div class="flex items-center gap-3 p-4 bg-indigo-50 rounded-lg">
                <div class="flex-shrink-0">
                    <i data-lucide="refresh-cw" class="w-10 h-10 text-indigo-600"></i>
                </div>
                <div>
                    <h4 class="text-sm font-semibold text-indigo-900">Resubmit Transaction</h4>
                    <p class="text-sm text-indigo-700 mt-1">Provide details for returning this transaction to the review process.</p>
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
                    <label for="resubmission_category" class="block text-sm font-medium text-gray-700 mb-1">Resubmission Category <span class="text-red-500">*</span></label>
                    <select id="resubmission_category" name="resubmission_category" required
                            class="w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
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
                              class="w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                              placeholder="Provide any additional details..."></textarea>
                </div>
            </div>
        </div>

        <x-slot name="actions">
            <button type="button"
                    onclick="window['creatorResubmitModal'].close()"
                    class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors">
                Cancel
            </button>
            <button type="submit" form="creatorResubmitForm"
                    class="px-4 py-2 text-sm font-medium text-white bg-indigo-600 rounded-lg hover:bg-indigo-700 transition-colors inline-flex items-center gap-2">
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

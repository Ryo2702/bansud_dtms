<x-modal id="previousResubmitModal" title="Resubmit to Previous Step" size="md">
    <form id="previousResubmitForm" method="POST" action="">
        @csrf
        <div class="space-y-4">
            <div class="flex items-center gap-3 p-4 bg-purple-50 rounded-lg">
                <div class="flex-shrink-0">
                    <i data-lucide="arrow-left-circle" class="w-10 h-10 text-purple-600"></i>
                </div>
                <div>
                    <h4 class="text-sm font-semibold text-purple-900">Resubmit to Previous Step</h4>
                    <p class="text-sm text-purple-700 mt-1">Provide details for returning this transaction to the next review step after your corrections.</p>
                </div>
            </div>

            <div class="p-4 bg-gray-50 rounded-lg">
                <div class="text-sm">
                    <span class="font-medium text-gray-700">Document Tracking Number:</span>
                    <span class="ml-2 font-mono text-gray-900" id="previousResubmitModalTransactionCode">-</span>
                </div>
            </div>

            <div class="space-y-3">
                <div>
                    <label for="previous_resubmission_category" class="block text-sm font-medium text-gray-700 mb-1">Resubmission Category <span class="text-red-500">*</span></label>
                    <select id="previous_resubmission_category" name="resubmission_category" required
                            class="w-full rounded-lg border-gray-300 shadow-sm focus:border-purple-500 focus:ring-purple-500">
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
                    <label for="previous_remarks" class="block text-sm font-medium text-gray-700 mb-1">Remarks / Reason (Optional)</label>
                    <textarea id="previous_remarks" name="remarks" rows="3"
                              class="w-full rounded-lg border-gray-300 shadow-sm focus:border-purple-500 focus:ring-purple-500"
                              placeholder="Provide any additional details about the corrections made..."></textarea>
                </div>
            </div>
        </div>

        <x-slot name="actions">
            <button type="button"
                    onclick="window['previousResubmitModal'].close()"
                    class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors">
                Cancel
            </button>
            <button type="submit" form="previousResubmitForm"
                    class="px-4 py-2 text-sm font-medium text-white bg-purple-600 rounded-lg hover:bg-purple-700 transition-colors inline-flex items-center gap-2">
                <i data-lucide="arrow-left-circle" class="w-4 h-4"></i>
                Submit Resubmission
            </button>
        </x-slot>
    </form>
</x-modal>

<script>
    function openPreviousResubmitModal(reviewerId, transactionCode) {
        document.getElementById('previousResubmitModalTransactionCode').textContent = transactionCode;
        
        let form = document.getElementById('previousResubmitForm');
        form.action = `/transactions/reviews/${reviewerId}/resubmit`;
        
        // Reset fields
        document.getElementById('previous_resubmission_category').value = '';
        document.getElementById('previous_remarks').value = '';
        
        // Use standard modal open
        const modal = document.getElementById('previousResubmitModal');
        if (typeof modal.showModal === 'function') {
            modal.showModal();
        } else if (window['previousResubmitModal'] && window['previousResubmitModal'].showModal) {
            window['previousResubmitModal'].showModal();
        }
    }
</script>

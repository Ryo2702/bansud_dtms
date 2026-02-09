<x-modal id="confirmReceiveModal" title="Confirm Transaction Receipt" size="md">
    <div class="space-y-4">
        <div class="flex items-center gap-3 p-4 bg-green-50 rounded-lg">
            <div class="flex-shrink-0">
                <i data-lucide="package-check" class="w-10 h-10 text-green-600"></i>
            </div>
            <div>
                <h4 class="text-sm font-semibold text-green-900">Confirm Recieved</h4>
                <p class="text-sm text-green-700 mt-1">Are you sure you want to confirm that you have received this transaction?</p>
            </div>
        </div>

        <div class="p-4 bg-gray-50 rounded-lg">
            <div class="text-sm">
                <span class="font-medium text-gray-700">Document Tracking Number:</span>
                <span class="ml-2 font-mono text-gray-900" id="modalTransactionCode">-</span>
            </div>
        </div>

        <div class="bg-blue-50 border-l-4 border-blue-500 p-4 rounded">
            <div class="flex items-start">
                <i data-lucide="info" class="w-5 h-5 text-blue-600 mt-0.5 mr-3 flex-shrink-0"></i>
                <p class="text-sm text-blue-700">
                    Once confirmed, this transaction will be marked as received and completed. This action cannot be undone.
                </p>
            </div>
        </div>
    </div>

    <x-slot name="actions">
        <button type="button"
                onclick="window['confirmReceiveModal'].close()"
                class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors">
            Cancel
        </button>
        <form id="confirmReceiveForm" method="POST" class="inline">
            @csrf
            <button type="submit"
                    class="px-4 py-2 text-sm font-medium text-white bg-green-600 rounded-lg hover:bg-green-700 transition-colors inline-flex items-center gap-2">
                <i data-lucide="check" class="w-4 h-4"></i>
                Confirm Received
            </button>
        </form>
    </x-slot>
</x-modal>

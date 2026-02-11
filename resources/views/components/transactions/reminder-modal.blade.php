<x-modal id="reminderModal" title="Send Reminder" size="md">
    <div class="space-y-4">
        <div class="flex items-center gap-3 p-4 bg-yellow-50 rounded-lg">
            <div class="flex-shrink-0">
                <i data-lucide="bell" class="w-10 h-10 text-yellow-600"></i>
            </div>
            <div>
                <h4 class="text-sm font-semibold text-yellow-900">Send Overdue Reminder</h4>
                <p class="text-sm text-yellow-700 mt-1">Send a reminder to the current reviewer about this overdue transaction.</p>
            </div>
        </div>

        <div class="p-4 bg-gray-50 rounded-lg">
            <div class="text-sm">
                <span class="font-medium text-gray-700">Document Tracking Number:</span>
                <span class="ml-2 font-mono text-gray-900" id="reminderModalTransactionCode">-</span>
            </div>
        </div>

        <div class="bg-red-50 border-l-4 border-red-500 p-4 rounded">
            <div class="flex items-start">
                <i data-lucide="alert-circle" class="w-5 h-5 text-red-600 mt-0.5 mr-3 flex-shrink-0"></i>
                <div class="text-sm text-red-700">
                    <p class="font-medium mb-1">Transaction is Overdue</p>
                    <p>This transaction has exceeded its processing time. A reminder notification will be sent to the current reviewer to expedite processing.</p>
                </div>
            </div>
        </div>
    </div>

    <x-slot name="actions">
        <button type="button"
                onclick="window['reminderModal'].close()"
                class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors">
            Cancel
        </button>
        <form id="reminderForm" method="POST" class="inline">
            @csrf
            <button type="submit"
                    class="px-4 py-2 text-sm font-medium text-white bg-yellow-600 rounded-lg hover:bg-yellow-700 transition-colors inline-flex items-center gap-2">
                <i data-lucide="send" class="w-4 h-4"></i>
                Send Reminder
            </button>
        </form>
    </x-slot>
</x-modal>

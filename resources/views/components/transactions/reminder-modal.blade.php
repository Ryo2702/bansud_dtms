<x-modal id="reminderModal" title="Send Reminder" size="md">
    <div class="space-y-4">
        <div class="flex items-center gap-3 rounded-lg border border-dtms-warning/30 bg-dtms-warning/15 p-4">
            <div class="flex-shrink-0">
                <i data-lucide="bell" class="h-10 w-10 text-dtms-warning"></i>
            </div>
            <div>
                <h4 class="text-sm font-semibold text-dtms-secondary">Send Reminder</h4>
                <p class="mt-1 text-sm text-dtms-secondary">Send a reminder notification about this transaction.</p>
            </div>
        </div>

        <div class="p-4 bg-gray-50 rounded-lg">
            <div class="text-sm">
                <span class="font-medium text-gray-700">Document Tracking Number:</span>
                <span class="ml-2 font-mono text-gray-900" id="reminderModalTransactionCode">-</span>
            </div>
        </div>

        {{-- Dynamic reminder reasons will be inserted here by JavaScript --}}
        <div id="reminderReasons"></div>
    </div>

    <x-slot name="actions">
        <button type="button"
                onclick="window['reminderModal'].close()"
                class="btn btn-ghost btn-sm">
            Cancel
        </button>
        <form id="reminderForm" method="POST" class="inline">
            @csrf
            <button type="submit"
                    class="btn btn-warning">
                <i data-lucide="send" class="w-4 h-4"></i>
                Send Reminder
            </button>
        </form>
    </x-slot>
</x-modal>

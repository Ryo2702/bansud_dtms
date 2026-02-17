<!-- Custom Non-Working Day Modal -->
<x-modal id="customDayModal" title="Mark as Non-Working Day" size="md">
    <form id="customDayForm">
        <div class="space-y-4">
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-2">
                    <i data-lucide="calendar" class="w-4 h-4 inline"></i>
                    Date
                </label>
                <input type="text" id="modalDateDisplay" readonly
                    class="w-full px-4 py-2 border border-gray-300 rounded-lg bg-gray-50 text-gray-700 font-medium">
                <input type="hidden" id="modalDateValue">
            </div>
            
            <div>
                <label for="modalDescription" class="block text-sm font-semibold text-gray-700 mb-2">
                    <i data-lucide="file-text" class="w-4 h-4 inline"></i>
                    Reason <span class="text-gray-500 font-normal">(optional)</span>
                </label>
                <textarea id="modalDescription" rows="3"
                    placeholder="e.g., National Holiday, Company Event, etc."
                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-dtms-primary focus:border-transparent resize-none"></textarea>
                <p class="text-xs text-gray-500 mt-1">Provide a reason for this non-working day</p>
            </div>
        </div>
    </form>

    <x-slot name="actions">
        <button type="button" onclick="window.customDayModal.close()"
            class="px-4 py-2 bg-gray-200 hover:bg-gray-300 text-gray-800 font-semibold rounded-lg transition-colors duration-200">
            Cancel
        </button>
        <button type="button" onclick="submitCustomDay()"
            class="px-4 py-2 bg-green-500 hover:bg-green-600 text-white font-semibold rounded-lg transition-colors duration-200 flex items-center gap-2">
            <i data-lucide="check" class="w-4 h-4"></i>
            Mark as Non-Working Day
        </button>
    </x-slot>
</x-modal>

<!-- Remove Custom Non-Working Day Modal -->
<x-modal id="removeCustomDayModal" title="Remove Non-Working Day" size="md">
    <div class="space-y-4">
        <div class="bg-yellow-50 border-l-4 border-yellow-400 p-4 rounded">
            <div class="flex items-start gap-3">
                <i data-lucide="alert-triangle" class="w-5 h-5 text-yellow-600 flex-shrink-0 mt-0.5"></i>
                <div>
                    <p class="text-sm text-yellow-800 font-semibold">Are you sure?</p>
                    <p class="text-sm text-yellow-700 mt-1">This date will be restored as a regular working/non-working day based on office day settings.</p>
                </div>
            </div>
        </div>

        <div>
            <label class="block text-sm font-semibold text-gray-700 mb-2">
                <i data-lucide="calendar" class="w-4 h-4 inline"></i>
                Date
            </label>
            <input type="text" id="removeModalDateDisplay" readonly
                class="w-full px-4 py-2 border border-gray-300 rounded-lg bg-gray-50 text-gray-700 font-medium">
        </div>
    </div>

    <x-slot name="actions">
        <button type="button" onclick="window.removeCustomDayModal.close()"
            class="px-4 py-2 bg-gray-200 hover:bg-gray-300 text-gray-800 font-semibold rounded-lg transition-colors duration-200">
            Cancel
        </button>
        <button type="button" onclick="confirmRemoveCustomDay()"
            class="px-4 py-2 bg-red-500 hover:bg-red-600 text-white font-semibold rounded-lg transition-colors duration-200 flex items-center gap-2">
            <i data-lucide="trash-2" class="w-4 h-4"></i>
            Remove from Non-Working Days
        </button>
    </x-slot>
</x-modal>

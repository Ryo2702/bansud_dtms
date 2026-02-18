<div id="urgentQueueModal" class="fixed inset-0 z-[10000] hidden" role="alertdialog" aria-modal="true" aria-labelledby="urgentQueueTitle" data-session-id="{{ session()->getId() }}">
    <div class="absolute inset-0 bg-black/40 backdrop-blur-sm"></div>

    <div class="relative z-10 flex min-h-full items-center justify-center p-4">
        <div class="w-full max-w-3xl rounded-xl bg-white shadow-2xl border border-red-200 overflow-hidden">
            <div class="flex items-center justify-between px-6 py-4 border-b border-red-200 bg-red-50">
                <div>
                    <h2 id="urgentQueueTitle" class="text-xl font-bold text-red-800">Reminder: Review Queue</h2>
                    <p class="text-sm text-red-700">Click a transaction to select it, then click REVIEW to proceed.</p>
                </div>
                <div class="flex items-center gap-4">
                    <div class="text-sm font-semibold text-red-800">
                        <span id="urgentQueueCount">0</span> urgent
                    </div>
                    <button id="closeUrgentQueueBtn" type="button" class="text-red-600 hover:text-red-800 transition-colors" aria-label="Close">
                        <i data-lucide="x" class="w-6 h-6"></i>
                    </button>
                </div>
            </div>

            <div class="px-6 py-5">
                <div id="urgentQueueList" class="space-y-3">
                    <div class="text-sm text-gray-500">Loading urgent transactions...</div>
                </div>
            </div>

            <div class="px-6 py-4 border-t border-red-200 bg-red-50 flex justify-end">
                <a id="urgentQueueReviewBtn"
                   href="#"
                   class="inline-flex items-center px-5 py-2.5 rounded-lg bg-red-600 text-white font-semibold hover:bg-red-700 transition-colors">
                    REVIEW
                </a>
            </div>
        </div>
    </div>
</div>

<style>
    body.urgent-queue-active {
        overflow: hidden;
    }

    body.urgent-queue-active nav,
    body.urgent-queue-active main {
        pointer-events: none;
        user-select: none;
    }

    #urgentQueueModal {
        pointer-events: auto;
    }
</style>

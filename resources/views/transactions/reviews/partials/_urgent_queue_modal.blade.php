<div id="urgentQueueModal" class="fixed inset-0 z-[10000] hidden" role="alertdialog" aria-modal="true" aria-labelledby="urgentQueueTitle" data-session-id="{{ session()->getId() }}">
    <div class="absolute inset-0 bg-black/40 backdrop-blur-sm"></div>

    <div class="relative z-10 flex min-h-full items-center justify-center p-4">
        <div class="w-full max-w-3xl overflow-hidden rounded-xl border border-dtms-error/30 bg-white shadow-xl">
            <div class="flex items-center justify-between border-b border-dtms-error/30 bg-dtms-error/10 px-6 py-4">
                <div>
                    <h2 id="urgentQueueTitle" class="text-xl font-bold text-dtms-secondary">Reminder: Review Queue</h2>
                    <p class="text-sm text-dtms-error">Click a transaction to select it, then click REVIEW to proceed.</p>
                </div>
                <div class="flex items-center gap-4">
                    <div class="text-sm font-semibold text-dtms-secondary">
                        <span id="urgentQueueCount">0</span> urgent
                    </div>
                    <button id="closeUrgentQueueBtn" type="button" class="text-dtms-error transition-colors hover:text-dtms-secondary" aria-label="Close">
                        <i data-lucide="x" class="w-6 h-6"></i>
                    </button>
                </div>
            </div>

            <div class="px-6 py-5">
                <div id="urgentQueueList" class="space-y-3">
                    <div class="text-sm text-gray-500">Loading urgent transactions...</div>
                </div>
            </div>

            <div class="flex justify-end border-t border-dtms-error/30 bg-dtms-error/10 px-6 py-4">
                <a id="urgentQueueReviewBtn"
                   href="#"
                   class="btn btn-error">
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

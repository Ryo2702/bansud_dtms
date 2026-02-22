/**
 * Transaction List - Modal and Countdown Management
 */

/**
 * Toggle staff/myself selection inside a receive modal.
 * Called by the receive-modal component's onchange handler.
 */
window.toggleStaffSelection = function(selectElement, modalId) {
    const prefix = modalId ? modalId + '_' : '';
    const myselfInfo = document.getElementById(prefix + 'myself_info');
    const staffSelection = document.getElementById(prefix + 'staff_selection');
    const staffSelect = document.getElementById(prefix + 'staff_id');

    if (!myselfInfo || !staffSelection || !staffSelect) {
        console.warn('[toggleStaffSelection] Elements not found for modalId:', modalId, '— expected IDs:', prefix + 'myself_info', prefix + 'staff_selection', prefix + 'staff_id');
        return;
    }

    if (selectElement.value === 'staff') {
        myselfInfo.classList.add('hidden');
        staffSelection.classList.remove('hidden');
        staffSelect.required = true;
        console.debug('[toggleStaffSelection] Switched to staff mode for modal:', modalId);
    } else {
        myselfInfo.classList.remove('hidden');
        staffSelection.classList.add('hidden');
        staffSelect.required = false;
        staffSelect.value = '';
        console.debug('[toggleStaffSelection] Switched to myself mode for modal:', modalId);
    }
};

/**
 * Open reviewer receive modal (Confirm Received).
 * Sets form action to /transactions/reviews/{reviewerId}/receive
 */
window.showReceiveModal = function(reviewerId, transactionCode) {
    console.log('[showReceiveModal] Opening — reviewer:', reviewerId, '| transaction:', transactionCode);

    const codeElement = document.getElementById('receiveModalTransactionCode');
    const formElement = document.getElementById('receiveModalForm');

    if (!codeElement || !formElement) {
        console.error('[showReceiveModal] Required elements not found. Ensure <x-receive-modal id="receiveModal"> is included in the page.');
        return;
    }

    codeElement.textContent = transactionCode;
    formElement.action = `/transactions/reviews/${reviewerId}/receive`;
    console.debug('[showReceiveModal] Form action set to:', formElement.action);

    // Reset receive-type dropdown to "myself"
    const receiveTypeEl = document.getElementById('receiveModal_receive_type');
    if (receiveTypeEl) {
        receiveTypeEl.value = 'myself';
        toggleStaffSelection(receiveTypeEl, 'receiveModal');
    }

    const modal = window['receiveModal'];
    if (modal && typeof modal.showModal === 'function') {
        modal.showModal();
    } else {
        console.warn('[showReceiveModal] window.receiveModal not found, falling back to getElementById');
        const el = document.getElementById('receiveModal');
        if (el) el.classList.remove('hidden');
    }

    setTimeout(() => {
        if (typeof lucide !== 'undefined') lucide.createIcons();
    }, 100);
};

/**
 * Open reviewer not-received modal.
 * Sets form action to /transactions/reviews/{reviewerId}/receive
 */
window.showNotReceivedModal = function(reviewerId, transactionCode) {
    console.log('[showNotReceivedModal] Opening — reviewer:', reviewerId, '| transaction:', transactionCode);

    const codeElement = document.getElementById('notReceivedModalTransactionCode');
    const formElement = document.getElementById('notReceivedModalForm');

    if (!codeElement || !formElement) {
        console.error('[showNotReceivedModal] Required elements not found. Ensure <x-receive-modal id="notReceivedModal"> is included in the page.');
        return;
    }

    codeElement.textContent = transactionCode;
    formElement.action = `/transactions/reviews/${reviewerId}/receive`;
    console.debug('[showNotReceivedModal] Form action set to:', formElement.action);

    const modal = window['notReceivedModal'];
    if (modal && typeof modal.showModal === 'function') {
        modal.showModal();
    } else {
        console.warn('[showNotReceivedModal] window.notReceivedModal not found, falling back to getElementById');
        const el = document.getElementById('notReceivedModal');
        if (el) el.classList.remove('hidden');
    }

    setTimeout(() => {
        if (typeof lucide !== 'undefined') lucide.createIcons();
    }, 100);
};

/**
 * Open confirm receive modal
 */
window.openConfirmReceiveModal = function(transactionId, transactionCode) {
    document.getElementById('modalTransactionCode').textContent = transactionCode;

    const form = document.getElementById('confirmReceiveForm');
    form.action = `/transactions/${transactionId}/confirm-received`;

    window['confirmReceiveModal'].showModal();

    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }
};

/**
 * Confirm reviewer received resubmission (legacy – kept for backward compatibility).
 * NOTE: The list view now uses showReceiveModal() which calls the correct
 *       /transactions/reviews/{reviewerId}/receive endpoint instead.
 *       This function is no longer called from row-actions.blade.php.
 * @deprecated Use showReceiveModal(reviewerId, transactionCode) instead.
 */
window.confirmReviewerReceived = function(transactionId, transactionCode) {
    console.warn('[confirmReviewerReceived] DEPRECATED — use showReceiveModal() instead. Called with transactionId:', transactionId, '| transactionCode:', transactionCode);
    // Fallback: redirect to transaction detail page so the user can act there
    console.info('[confirmReviewerReceived] Redirecting to transaction detail page as fallback.');
    window.location.href = `/transactions/${transactionId}`;
};

/**
 * Open review modal for resubmission (legacy – kept for backward compatibility).
 * NOTE: The list view now uses a direct anchor link to the review route instead.
 * @deprecated Row actions use <a href="{{ route('transactions.reviews.review', ...) }}"> now.
 */
window.openReviewModal = function(transactionId, transactionCode) {
    console.warn('[openReviewModal] DEPRECATED — list view now uses a direct link. Redirecting to transaction page as fallback. transactionId:', transactionId);
    window.location.href = `/transactions/${transactionId}`;
};

/**
 * Open reminder modal
 */
window.openReminderModal = function(transactionId, transactionCode, isOverdueAndReceived, isNotReceived) {
    // Check if modal elements exist
    const modalCodeElement = document.getElementById('reminderModalTransactionCode');
    const reasonsElement = document.getElementById('reminderReasons');
    const reminderModal = window['reminderModal'];

    if (!modalCodeElement || !reasonsElement || !reminderModal) {
        console.error('Reminder modal elements not found. Make sure <x-transactions.reminder-modal /> is included in the page.');
        alert('Error: Reminder modal is not properly loaded. Please refresh the page and try again.');
        return;
    }

    modalCodeElement.textContent = transactionCode;

    let reasonsHtml = '<div class="space-y-2">';

    if (isNotReceived === 'reviewer') {
        reasonsHtml += `
            <div class="flex items-start gap-2 p-3 bg-orange-50 border border-orange-200 rounded-lg">
                <i data-lucide="inbox" class="w-5 h-5 text-orange-600 mt-0.5 flex-shrink-0"></i>
                <div>
                    <p class="text-sm font-semibold text-orange-900">Not Received by Reviewer</p>
                    <p class="text-xs text-orange-700 mt-1">Reminder will be sent to the current reviewer to check and confirm if they have received this transaction.</p>
                </div>
            </div>
        `;
    }

    if (isNotReceived === 'origin') {
        reasonsHtml += `
            <div class="flex items-start gap-2 p-3 bg-yellow-50 border border-yellow-200 rounded-lg">
                <i data-lucide="package-x" class="w-5 h-5 text-yellow-600 mt-0.5 flex-shrink-0"></i>
                <div>
                    <p class="text-sm font-semibold text-yellow-900">Not Yet Received by Origin</p>
                    <p class="text-xs text-yellow-700 mt-1">The transaction has been completed but not yet confirmed as received by the origin department.</p>
                </div>
            </div>
        `;
    }

    if (isOverdueAndReceived) {
        reasonsHtml += `
            <div class="flex items-start gap-2 p-3 bg-red-50 border border-red-200 rounded-lg">
                <i data-lucide="alert-triangle" class="w-5 h-5 text-red-600 mt-0.5 flex-shrink-0"></i>
                <div>
                    <p class="text-sm font-semibold text-red-900">Beyond Processing Time</p>
                    <p class="text-xs text-red-700 mt-1">This transaction has exceeded its due date and requires immediate attention.</p>
                </div>
            </div>
        `;
    }

    reasonsHtml += '</div>';
    reasonsElement.innerHTML = reasonsHtml;

    reminderModal.showModal();

    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }

    const form = document.getElementById('reminderForm');
    if (form) {
        form.onsubmit = function(e) {
            e.preventDefault();
            sendReminder(transactionId, transactionCode);
        };
    }
};

/**
 * Send reminder via AJAX
 */
function sendReminder(transactionId, transactionCode) {
    const submitBtn = document.querySelector('#reminderForm button[type="submit"]');
    const originalBtnText = submitBtn.innerHTML;

    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i data-lucide="loader-2" class="w-4 h-4 mr-2 animate-spin"></i>Sending...';

    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }

    console.log('Sending reminder for transaction:', transactionId);

    fetch(`/transactions/${transactionId}/send-reminder`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(response => {
        console.log('Response status:', response.status);
        if (!response.ok) {
            console.error('HTTP error! status:', response.status);
        }
        return response.json();
    })
    .then(data => {
        console.log('Response data:', data);

        submitBtn.disabled = false;
        submitBtn.innerHTML = originalBtnText;

        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }

        window['reminderModal'].close();

        if (data.success) {
            let toastMessage = `Reminder notification has been sent for ${transactionCode}`;
            if (data.recipients && data.recipients.length > 0) {
                const recipientNames = data.recipients.map(r => `${r.name} (${r.department})`).join(', ');
                toastMessage += `\n\nSent to: ${recipientNames}`;
                console.log('Reminder sent to:', data.recipients);
                console.log('Reminder type:', data.reminder_type);
            }

            showReminderToast('Reminder Sent Successfully', toastMessage, 'success');

            if (typeof fetchUnreadCount === 'function') {
                fetchUnreadCount();
                setTimeout(() => fetchUnreadCount(), 2000);
                setTimeout(() => fetchUnreadCount(), 5000);
            }

            // Also trigger message count update for the recipient
            if (typeof window.fetchMessageCount === 'function') {
                setTimeout(() => window.fetchMessageCount(), 1000);
                setTimeout(() => window.fetchMessageCount(), 3000);
            }
        } else {
            showReminderToast('Failed to Send Reminder', data.message || 'An error occurred while sending the reminder', 'error');
        }
    })
    .catch(error => {
        console.error('Error sending reminder:', error);
        console.error('Error details:', error.message, error.stack);

        submitBtn.disabled = false;
        submitBtn.innerHTML = originalBtnText;

        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }

        window['reminderModal'].close();

        showReminderToast('Error', 'An error occurred while sending the reminder. Please check the console for details.', 'error');
    });
}

/**
 * Show toast notification for reminders
 */
function showReminderToast(title, message, type = 'success') {
    const toast = document.createElement('div');
    const bgColor = type === 'success' ? 'bg-green-500' : type === 'error' ? 'bg-red-500' : 'bg-yellow-500';
    const icon = type === 'success' ? 'check-circle' : type === 'error' ? 'x-circle' : 'alert-circle';

    const formattedMessage = message.replace(/\n/g, '<br>');

    toast.className = `fixed bottom-4 right-4 z-50 max-w-md w-full ${bgColor} text-white rounded-lg shadow-xl transform transition-all duration-300 translate-y-full`;

    toast.innerHTML = `
        <div class="p-4">
            <div class="flex items-start gap-3">
                <div class="flex-shrink-0">
                    <i data-lucide="${icon}" class="w-6 h-6"></i>
                </div>
                <div class="flex-1 min-w-0">
                    <h4 class="text-sm font-semibold mb-1">${title}</h4>
                    <p class="text-sm opacity-90" style="white-space: pre-line;">${formattedMessage}</p>
                </div>
                <button class="text-white hover:text-gray-200 close-toast">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>
        </div>
    `;

    document.body.appendChild(toast);

    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }

    setTimeout(() => {
        toast.classList.remove('translate-y-full');
    }, 100);

    const closeBtn = toast.querySelector('.close-toast');
    closeBtn?.addEventListener('click', () => {
        removeReminderToast(toast);
    });

    setTimeout(() => {
        removeReminderToast(toast);
    }, 5000);
}

/**
 * Remove toast notification
 */
function removeReminderToast(toast) {
    toast.classList.add('translate-y-full');
    setTimeout(() => {
        toast.remove();
    }, 300);
}

/**
 * Initialize process time countdowns
 */
function initProcessTimeCountdowns() {
    const countdownElements = document.querySelectorAll('.process-time-countdown');
    if (countdownElements.length === 0) return;

    function updateCountdown(el) {
        const dueTimeStr = el.dataset.stepDue;
        if (!dueTimeStr) return;

        const dueTime = new Date(dueTimeStr);
        const now = new Date();
        const remaining = dueTime - now;

        const labelEl = el.querySelector('.process-time-label');
        const statusEl = el.querySelector('.process-time-status');
        const detailEl = el.querySelector('.process-time-detail');

        if (!labelEl || !statusEl || !detailEl) return;

        const bgClasses = ['bg-green-100', 'bg-yellow-100', 'bg-orange-100', 'bg-red-100', 'bg-purple-100', 'bg-blue-100'];
        const textClasses = ['text-green-800', 'text-yellow-800', 'text-orange-800', 'text-red-800', 'text-purple-800', 'text-blue-800'];
        bgClasses.forEach(c => labelEl.classList.remove(c));
        textClasses.forEach(c => { labelEl.classList.remove(c); detailEl.classList.remove(c); });

        if (remaining <= 0) {
            const overdueMs = Math.abs(remaining);
            const overdueTotalMins = Math.floor(overdueMs / (1000 * 60));
            const overdueDays = Math.floor(overdueTotalMins / (24 * 60));
            const overdueHrs = Math.floor((overdueTotalMins % (24 * 60)) / 60);
            const overdueMins = overdueTotalMins % 60;

            labelEl.classList.add('bg-red-100', 'text-red-800');
            detailEl.classList.add('text-red-800');
            statusEl.textContent = 'Overdue';

            if (overdueDays > 0) {
                detailEl.textContent = overdueDays + 'd ' + overdueHrs + 'h overdue';
            } else if (overdueHrs > 0) {
                detailEl.textContent = overdueHrs + 'h ' + overdueMins + 'm overdue';
            } else {
                detailEl.textContent = overdueMins + 'm overdue';
            }
        } else {
            const totalSecs = Math.floor(remaining / 1000);
            const days = Math.floor(totalSecs / 86400);
            const hrs = Math.floor((totalSecs % 86400) / 3600);
            const mins = Math.floor((totalSecs % 3600) / 60);
            const secs = totalSecs % 60;

            labelEl.classList.add('bg-green-100', 'text-green-800');
            detailEl.classList.add('text-green-800');
            statusEl.textContent = 'On Time';

            if (days > 0) {
                detailEl.textContent = days + 'd ' + hrs + 'h ' + mins + 'm ' + secs + 's left';
            } else if (hrs > 0) {
                detailEl.textContent = hrs + 'h ' + mins + 'm ' + secs + 's left';
            } else if (mins > 0) {
                detailEl.textContent = mins + 'm ' + secs + 's left';
            } else {
                detailEl.textContent = secs + 's left';
            }
        }
    }

    function updateAll() {
        countdownElements.forEach(updateCountdown);
    }

    updateAll();
    setInterval(updateAll, 1000);
}

// Initialize on DOM ready
document.addEventListener('DOMContentLoaded', initProcessTimeCountdowns);

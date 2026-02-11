<script>
    function showReceiveModal(reviewId, transactionCode) {
        const codeElement = document.getElementById('receiveTransactionCode');
        const formElement = document.getElementById('receiveForm');

        if (codeElement && formElement) {
            codeElement.textContent = transactionCode;
            formElement.action = `/transactions/reviews/${reviewId}/receive`;
        }

        document.getElementById('receive_type').value = 'myself';
        toggleStaffSelection(document.getElementById('receive_type'));

        if (typeof receiveModal !== 'undefined' && receiveModal.showModal) {
            receiveModal.showModal();
        } else {
            const modalElement = document.getElementById('receiveModal');
            if (modalElement) {
                modalElement.classList.remove('hidden');
                document.body.style.overflow = 'hidden';
            }
        }

        setTimeout(() => {
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
        }, 100);
    }

    function toggleStaffSelection(selectElement) {
        const myselfInfo = document.getElementById('myself_info');
        const staffSelection = document.getElementById('staff_selection');
        const staffSelect = document.getElementById('staff_id');

        if (selectElement.value === 'staff') {
            myselfInfo.classList.add('hidden');
            staffSelection.classList.remove('hidden');
            staffSelect.required = true;
        } else {
            myselfInfo.classList.remove('hidden');
            staffSelection.classList.add('hidden');
            staffSelect.required = false;
            staffSelect.value = '';
        }
    }

    function showNotReceivedModal(reviewId, transactionCode) {
        const codeElement = document.getElementById('notReceivedTransactionCode');
        const formElement = document.getElementById('notReceivedForm');

        if (codeElement && formElement) {
            codeElement.textContent = transactionCode;
            formElement.action = `/transactions/reviews/${reviewId}/receive`;
        }

        if (typeof notReceivedModal !== 'undefined' && notReceivedModal.showModal) {
            notReceivedModal.showModal();
        } else {
            const modalElement = document.getElementById('notReceivedModal');
            if (modalElement) {
                modalElement.classList.remove('hidden');
                document.body.style.overflow = 'hidden';
            }
        }

        setTimeout(() => {
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
        }, 100);
    }

    function showResubmitModal(reviewId, transactionCode, iterationNumber, receiverName = null, receiverEmail = null, receiverType = null, receivedBy = null) {
        const codeElement = document.getElementById('resubmitTransactionCode');
        const iterationElement = document.getElementById('resubmitIterationNumber');
        const formElement = document.getElementById('resubmitForm');
        const receiverInfoElement = document.getElementById('resubmitReceiverInfo');

        if (codeElement && formElement && iterationElement) {
            codeElement.textContent = transactionCode;
            iterationElement.textContent = iterationNumber;
            formElement.action = `/transactions/reviews/${reviewId}/resubmit`;
        }

        // Populate receiver information
        if (receiverInfoElement) {
            let receiverHTML = '';

            if (receiverName) {
                const initials = receiverName.charAt(0).toUpperCase();
                let badgeText = '';

                if (receivedBy === 'staff') {
                    badgeText = 'Staff';
                } else if (receiverType === 'Head') {
                    badgeText = 'Department Head';
                } else if (receiverType === 'Staff') {
                    badgeText = 'Staff';
                }

                receiverHTML = `
                    <div class="avatar placeholder">
                        <div class="bg-blue-600 text-white rounded-full w-8">
                            <span class="text-xs">${initials}</span>
                        </div>
                    </div>
                    <div>
                        <p class="text-sm font-medium text-blue-900">${receiverName}</p>
                        ${receiverEmail ? `<p class="text-xs text-blue-700">${receiverEmail}</p>` : ''}
                        ${badgeText ? `<span class="badge badge-sm bg-blue-600 text-white border-0 mt-0.5">${badgeText}</span>` : ''}
                    </div>
                `;
            } else {
                // Default to current user
                receiverHTML = `
                    <div class="avatar placeholder">
                        <div class="bg-blue-600 text-white rounded-full w-8">
                            <span class="text-xs">{{ substr(auth()->user()->name ?? 'U', 0, 1) }}</span>
                        </div>
                    </div>
                    <div>
                        <p class="text-sm font-medium text-blue-900">{{ auth()->user()->name }}</p>
                        <p class="text-xs text-blue-700">{{ auth()->user()->email }}</p>
                        @if (auth()->user()->isHead())
                            <span class="badge badge-sm bg-blue-600 text-white border-0 mt-0.5">Department Head</span>
                        @elseif(auth()->user()->type === 'Staff')
                            <span class="badge badge-sm bg-blue-600 text-white border-0 mt-0.5">Staff</span>
                        @endif
                    </div>
                `;
            }

            receiverInfoElement.innerHTML = receiverHTML;
        }

        if (typeof resubmitModal !== 'undefined' && resubmitModal.showModal) {
            resubmitModal.showModal();
        } else {
            const modalElement = document.getElementById('resubmitModal');
            if (modalElement) {
                modalElement.classList.remove('hidden');
                document.body.style.overflow = 'hidden';
            }
        }

        setTimeout(() => {
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
        }, 100);
    }

    function showReturnModal(reviewId, transactionCode, currentStep) {
        const codeElement = document.getElementById('returnTransactionCode');
        const stepElement = document.getElementById('returnCurrentStep');
        const formElement = document.getElementById('returnToPreviousForm');

        if (codeElement && formElement && stepElement) {
            codeElement.textContent = transactionCode;
            stepElement.textContent = currentStep;
            formElement.action = `/transactions/reviews/${reviewId}/return-previous`;
        }

        // Reset form
        document.getElementById('return_reason_category').value = '';
        document.getElementById('return_reason').value = '';

        if (typeof returnToPreviousModal !== 'undefined' && returnToPreviousModal.showModal) {
            returnToPreviousModal.showModal();
        } else {
            const modalElement = document.getElementById('returnToPreviousModal');
            if (modalElement) {
                modalElement.classList.remove('hidden');
                document.body.style.overflow = 'hidden';
            }
        }

        setTimeout(() => {
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
        }, 100);
    }

    document.addEventListener('DOMContentLoaded', function() {
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }

        // Add submit handlers to forms to trigger notification refresh
        const receiveForm = document.getElementById('receiveForm');
        if (receiveForm) {
            receiveForm.addEventListener('submit', function() {
                // Trigger notification refresh after form submission
                setTimeout(() => {
                    if (typeof fetchUnreadCount === 'function') {
                        fetchUnreadCount();
                        // Multiple refreshes to ensure delivery
                        setTimeout(() => fetchUnreadCount(), 2000);
                        setTimeout(() => fetchUnreadCount(), 5000);
                    }
                }, 500);
            });
        }

        const notReceivedForm = document.getElementById('notReceivedForm');
        if (notReceivedForm) {
            notReceivedForm.addEventListener('submit', function() {
                // Trigger notification refresh after form submission
                setTimeout(() => {
                    if (typeof fetchUnreadCount === 'function') {
                        fetchUnreadCount();
                        // Multiple refreshes to ensure delivery
                        setTimeout(() => fetchUnreadCount(), 2000);
                        setTimeout(() => fetchUnreadCount(), 5000);
                    }
                }, 500);
            });
        }

        const resubmitForm = document.getElementById('resubmitForm');
        if (resubmitForm) {
            resubmitForm.addEventListener('submit', function() {
                // Trigger notification refresh after form submission
                setTimeout(() => {
                    if (typeof fetchUnreadCount === 'function') {
                        fetchUnreadCount();
                        // Multiple refreshes to ensure delivery
                        setTimeout(() => fetchUnreadCount(), 2000);
                        setTimeout(() => fetchUnreadCount(), 5000);
                    }
                }, 500);
            });
        }

        const closeReceiveBtn = document.querySelector('.close-receive-modal');
        if (closeReceiveBtn) {
            closeReceiveBtn.addEventListener('click', function() {
                document.getElementById('receiveModal')?.classList.add('hidden');
                document.body.style.overflow = '';
            });
        }

        const closeNotReceivedBtn = document.querySelector('.close-not-received-modal');
        if (closeNotReceivedBtn) {
            closeNotReceivedBtn.addEventListener('click', function() {
                document.getElementById('notReceivedModal')?.classList.add('hidden');
                document.body.style.overflow = '';
            });
        }

        const closeResubmitBtn = document.querySelector('.close-resubmit-modal');
        if (closeResubmitBtn) {
            closeResubmitBtn.addEventListener('click', function() {
                document.getElementById('resubmitModal')?.classList.add('hidden');
                document.body.style.overflow = '';
            });
        }

        const closeReturnBtn = document.querySelector('.close-return-modal');
        if (closeReturnBtn) {
            closeReturnBtn.addEventListener('click', function() {
                document.getElementById('returnToPreviousModal')?.classList.add('hidden');
                document.body.style.overflow = '';
            });
        }

        const returnForm = document.getElementById('returnToPreviousForm');
        if (returnForm) {
            returnForm.addEventListener('submit', function() {
                // Trigger notification refresh after form submission
                setTimeout(() => {
                    if (typeof fetchUnreadCount === 'function') {
                        fetchUnreadCount();
                        // Multiple refreshes to ensure delivery
                        setTimeout(() => fetchUnreadCount(), 2000);
                        setTimeout(() => fetchUnreadCount(), 5000);
                    }
                }, 500);
            });
        }

        document.querySelectorAll('[onclick*="classList.add(\'hidden\')"]').forEach(element => {
            element.addEventListener('click', function() {
                document.body.style.overflow = '';
            });
        });
    });

    // Grace Period Countdown Timer
    function updateGracePeriodCountdowns() {
        const countdownElements = document.querySelectorAll('[data-grace-countdown]');

        // Get default grace period (in minutes) from the page
        const defaultGracePeriod = {{ $defaultGracePeriod ?? 60 }};

        // Calculate thresholds based on grace period
        // Critical: last 10% or 5 minutes, whichever is smaller
        const criticalThreshold = Math.min(defaultGracePeriod * 60 * 0.1, 300);
        // Warning: last 20% or 10 minutes, whichever is smaller
        const warningThreshold = Math.min(defaultGracePeriod * 60 * 0.2, 600);

        countdownElements.forEach(element => {
            const endTimestamp = parseInt(element.getAttribute('data-grace-countdown'));
            const now = Math.floor(Date.now() / 1000);
            const remainingSeconds = endTimestamp - now;

            if (remainingSeconds <= 0) {
                // Grace period expired
                const displayElement = element.querySelector('.countdown-display');
                if (displayElement) {
                    displayElement.textContent = 'Expired';
                    element.classList.add('text-red-600');
                    element.classList.remove('text-orange-700');
                }
                // Reload page after a short delay to show updated status
                setTimeout(() => {
                    location.reload();
                }, 5000);
            } else {
                // Update countdown
                const hours = Math.floor(remainingSeconds / 3600);
                const minutes = Math.floor((remainingSeconds % 3600) / 60);
                const seconds = remainingSeconds % 60;

                const displayElement = element.querySelector('.countdown-display');
                if (displayElement) {
                    const timeString = `${String(hours).padStart(2, '0')}:${String(minutes).padStart(2, '0')}:${String(seconds).padStart(2, '0')}`;
                    displayElement.textContent = timeString;

                    // Change color based on remaining time (using dynamic thresholds)
                    if (remainingSeconds <= criticalThreshold) {
                        element.classList.add('text-red-600');
                        element.classList.remove('text-orange-700', 'text-orange-600');
                    } else if (remainingSeconds <= warningThreshold) {
                        element.classList.add('text-orange-600');
                        element.classList.remove('text-orange-700', 'text-red-600');
                    }
                }
            }
        });
    }

    // Update countdowns every second
    if (document.querySelectorAll('[data-grace-countdown]').length > 0) {
        updateGracePeriodCountdowns();
        setInterval(updateGracePeriodCountdowns, 1000);
    }
</script>

<script>
    function showReceiveModal(reviewId, transactionCode) {
        const codeElement = document.getElementById('receiveModalTransactionCode');
        const formElement = document.getElementById('receiveModalForm');

        if (codeElement && formElement) {
            codeElement.textContent = transactionCode;
            formElement.action = `/transactions/reviews/${reviewId}/receive`;
        }

        const receiveTypeEl = document.getElementById('receiveModal_receive_type');
        if (receiveTypeEl) {
            receiveTypeEl.value = 'myself';
            toggleStaffSelection(receiveTypeEl, 'receiveModal');
        }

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

    function toggleStaffSelection(selectElement, modalId) {
        const prefix = modalId ? modalId + '_' : '';
        const myselfInfo = document.getElementById(prefix + 'myself_info');
        const staffSelection = document.getElementById(prefix + 'staff_selection');
        const staffSelect = document.getElementById(prefix + 'staff_id');

        if (!myselfInfo || !staffSelection || !staffSelect) return;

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
        const codeElement = document.getElementById('notReceivedModalTransactionCode');
        const formElement = document.getElementById('notReceivedModalForm');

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

    function showResubmitModal(reviewId, transactionCode, revisionNumber, receiverName = null, receiverEmail = null, receiverType = null, receivedBy = null) {
        try {
            const codeElement = document.getElementById('resubmitModalTransactionCode');
            const revisionElement = document.getElementById('resubmitModalIterationNumber');
            const formElement = document.getElementById('resubmitModalForm');
            const receiverInfoElement = document.getElementById('resubmitModalReceiverInfo');

            if (codeElement) {
                codeElement.textContent = transactionCode;
            } else {
                console.error('Element with ID "resubmitTransactionCode" not found');
            }
            
            if (revisionElement) {
                revisionElement.textContent = `Revision #${revisionNumber}`;
            } else {
                console.error('Element with ID "resubmitIterationNumber" not found');
            }
            
            if (formElement) {
                formElement.action = `/transactions/reviews/${reviewId}/resubmit`;
            } else {
                console.error('Element with ID "resubmitForm" not found');
            }

        // Populate receiver information
        if (receiverInfoElement) {
            let receiverHTML = '';

            // If no receiver info provided, default to current user
            if (!receiverName) {
                receiverName = '{{ auth()->user()->name }}';
                receiverEmail = '{{ auth()->user()->email }}';
                @if (auth()->user()->isHead())
                    receiverType = 'Head';
                @elseif(auth()->user()->type === 'Staff')
                    receiverType = 'Staff';
                @endif
            }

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

            receiverInfoElement.innerHTML = receiverHTML;
        }

        if (typeof resubmitModal !== 'undefined' && resubmitModal.showModal) {
            resubmitModal.showModal();
        } else {
            const modalElement = document.getElementById('resubmitModal');
            if (modalElement) {
                modalElement.classList.remove('hidden');
                document.body.style.overflow = 'hidden';
            } else {
                console.error('Modal element with ID "resubmitModal" not found');
            }
        }

        setTimeout(() => {
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
        }, 100);
        } catch (error) {
            console.error('Error in showResubmitModal:', error);
            alert('Error opening resubmission modal. Please try again or contact support.');
        }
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
        const receiveForm = document.getElementById('receiveModalForm');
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

        const notReceivedForm = document.getElementById('notReceivedModalForm');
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

        const resubmitForm = document.getElementById('resubmitModalForm');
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

    // Process Time Countdown Timer
    function updateProcessTimeCountdowns() {
        const countdownElements = document.querySelectorAll('.process-time-countdown');

        countdownElements.forEach(element => {
            const stepDueStr = element.getAttribute('data-step-due');
            const stepStartStr = element.getAttribute('data-step-start');
            const processingMinutes = parseInt(element.getAttribute('data-processing-minutes') || '0');

            // Skip if no valid data
            if (!stepStartStr || !processingMinutes) {
                return;
            }

            const stepStart = new Date(stepStartStr);
            const stepDue = stepDueStr ? new Date(stepDueStr) : new Date(stepStart.getTime() + processingMinutes * 60000);
            const now = new Date();

            // Calculate time elapsed and remaining
            const elapsedMs = now - stepStart;
            const remainingMs = stepDue - now;
            
            const statusLabel = element.querySelector('.process-time-status');
            const detailLabel = element.querySelector('.process-time-detail');
            const badgeContainer = element.querySelector('.process-time-label');

            if (!statusLabel || !detailLabel || !badgeContainer) {
                return;
            }

            // Update countdown
            if (remainingMs <= 0) {
                // Overdue
                const overdueMs = Math.abs(remainingMs);
                const overdueDays = Math.floor(overdueMs / (1000 * 60 * 60 * 24));
                const overdueHours = Math.floor((overdueMs % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
                const overdueMinutes = Math.floor((overdueMs % (1000 * 60 * 60)) / (1000 * 60));

                let overdueText = '';
                if (overdueDays > 0) {
                    overdueText = `${overdueDays}d ${overdueHours}h overdue`;
                } else if (overdueHours > 0) {
                    overdueText = `${overdueHours}h ${overdueMinutes}m overdue`;
                } else {
                    overdueText = `${overdueMinutes}m overdue`;
                }

                // Update UI to overdue state
                statusLabel.textContent = 'Overdue';
                detailLabel.textContent = overdueText;
                
                // Update badge styling
                badgeContainer.className = 'process-time-label inline-flex items-center px-2 py-1 text-xs font-semibold rounded-full bg-red-100 text-red-800';
                
                // Update icon
                const icon = badgeContainer.querySelector('i');
                if (icon) {
                    icon.setAttribute('data-lucide', 'alert-triangle');
                }
            } else {
                // Still on time
                const remainingDays = Math.floor(remainingMs / (1000 * 60 * 60 * 24));
                const remainingHours = Math.floor((remainingMs % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
                const remainingMinutes = Math.floor((remainingMs % (1000 * 60 * 60)) / (1000 * 60));

                let remainingText = '';
                if (remainingDays > 0) {
                    remainingText = `${remainingDays}d ${remainingHours}h left`;
                } else if (remainingHours > 0) {
                    remainingText = `${remainingHours}h ${remainingMinutes}m left`;
                } else {
                    remainingText = `${remainingMinutes}m left`;
                }

                // Update UI to on-time state
                statusLabel.textContent = 'On Time';
                detailLabel.textContent = remainingText;
                
                // Update badge styling
                badgeContainer.className = 'process-time-label inline-flex items-center px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800';
                
                // Update icon
                const icon = badgeContainer.querySelector('i');
                if (icon) {
                    icon.setAttribute('data-lucide', 'check-circle');
                }
            }

            // Re-create Lucide icons
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
        });
    }

    // Update process time countdowns every minute
    if (document.querySelectorAll('.process-time-countdown').length > 0) {
        updateProcessTimeCountdowns();
        setInterval(updateProcessTimeCountdowns, 60000); // Update every 60 seconds
    }

    // AJAX Auto-refresh functionality
    let autoRefreshInterval = null;
    let isRefreshing = false;

    function refreshReviewsList() {
        if (isRefreshing) {
            return; // Prevent concurrent refreshes
        }

        isRefreshing = true;
        const currentUrl = window.location.href;
        const tableContainer = document.querySelector('x-data-table, .data-table, table')?.closest('.bg-white, x-card, .card');

        if (!tableContainer) {
            isRefreshing = false;
            return;
        }

        // Show loading indicator
        const loadingIndicator = document.createElement('div');
        loadingIndicator.className = 'absolute inset-0 bg-white bg-opacity-75 flex items-center justify-center z-50';
        loadingIndicator.innerHTML = `
            <div class="flex flex-col items-center gap-2">
                <svg class="animate-spin h-8 w-8 text-blue-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                <span class="text-sm text-gray-600">Updating...</span>
            </div>
        `;
        
        const cardParent = tableContainer.closest('.bg-white, x-card, .card');
        if (cardParent) {
            cardParent.style.position = 'relative';
            cardParent.appendChild(loadingIndicator);
        }

        fetch(currentUrl, {
            method: 'GET',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'text/html',
            },
        })
        .then(response => response.text())
        .then(html => {
            const parser = new DOMParser();
            const doc = parser.parseFromString(html, 'text/html');
            
            // Extract the table content from the response
            const newTableContainer = doc.querySelector('x-data-table, .data-table, table')?.closest('.bg-white, x-card, .card');
            
            if (newTableContainer && tableContainer) {
                // Replace the table content
                tableContainer.innerHTML = newTableContainer.innerHTML;
                
                // Re-initialize Lucide icons
                if (typeof lucide !== 'undefined') {
                    lucide.createIcons();
                }
                
                // Restart countdown timers
                updateProcessTimeCountdowns();
                updateGracePeriodCountdowns();
                
                // Update tab badges
                const newStats = doc.querySelectorAll('.inline-flex.items-center.justify-center.px-2.py-0\\.5');
                const currentStats = document.querySelectorAll('.inline-flex.items-center.justify-center.px-2.py-0\\.5');
                
                newStats.forEach((newStat, index) => {
                    if (currentStats[index]) {
                        currentStats[index].textContent = newStat.textContent;
                        currentStats[index].className = newStat.className;
                    }
                });
            }
            
            // Remove loading indicator
            loadingIndicator.remove();
            isRefreshing = false;
        })
        .catch(error => {
            console.error('Failed to refresh reviews list:', error);
            loadingIndicator.remove();
            isRefreshing = false;
        });
    }

    // Enable auto-refresh every 2 minutes
    function startAutoRefresh() {
        if (autoRefreshInterval) {
            clearInterval(autoRefreshInterval);
        }
        autoRefreshInterval = setInterval(refreshReviewsList, 120000); // Refresh every 2 minutes
    }

    // Start auto-refresh on page load
    startAutoRefresh();

    // Manual refresh button (optional - can be added to the UI)
    window.manualRefresh = function() {
        refreshReviewsList();
    };
</script>

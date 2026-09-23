/**
 * Review Transaction Page JavaScript
 * Handles all interactive functionality for the transaction review page
 */

// Modal Functions for Receive/Not Received Actions
window.showReceiveModalInline = function(reviewId, transactionCode) {
    const modal = document.getElementById('receiveModal');
    if (modal) {
        document.getElementById('receiveTransactionCode').textContent = transactionCode;
        document.getElementById('receiveForm').action = `/transactions/reviews/${reviewId}/receive`;
        modal.showModal();
    }
};

window.showNotReceivedModalInline = function(reviewId, transactionCode) {
    const modal = document.getElementById('notReceivedModal');
    if (modal) {
        document.getElementById('notReceivedTransactionCode').textContent = transactionCode;
        document.getElementById('notReceivedForm').action = `/transactions/reviews/${reviewId}/receive`;
        modal.showModal();
    }
};

window.showResubmitModal = function(reviewId, transactionCode, revisionNumber, receiverName, receiverEmail, receiverType, receivedBy) {
    const modal = document.getElementById('resubmitModal');
    
    if (modal) {
        const codeElement = document.getElementById('resubmitTransactionCode');
        const revisionElement = document.getElementById('resubmitIterationNumber');
        const formElement = document.getElementById('resubmitForm');
        const receiverInfoElement = document.getElementById('resubmitReceiverInfo');

        if (codeElement) {
            codeElement.textContent = transactionCode;
        }
        
        if (revisionElement) {
            revisionElement.textContent = `Revision #${revisionNumber}`;
        }
        
        if (formElement) {
            formElement.action = `/transactions/reviews/${reviewId}/resubmit`;
        }

        // Populate receiver information if element exists
        if (receiverInfoElement) {
             let receiverHTML = '';

            // If no receiver info provided, default to current user (will be populated by blade if not passed)
            // But since this is a JS file, we'll try to use passed values or basic fallback
            // Note: In the blade version we access auth()->user(), here we rely on params or config
            
            if (!receiverName && window.reviewTransactionConfig && window.reviewTransactionConfig.currentUser) {
                // Use current user from config if available
                const user = window.reviewTransactionConfig.currentUser;
                receiverName = user.name;
                receiverEmail = user.email;
                receiverType = user.type; // or derived
            }
            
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
                        <div class="flex h-8 w-8 items-center justify-center rounded-full bg-dtms-primary text-white">
                            <span class="text-xs">${initials}</span>
                        </div>
                    </div>
                    <div>
                        <p class="text-sm font-medium text-dtms-primary">${receiverName}</p>
                        ${receiverEmail ? `<p class="text-xs text-dtms-secondary">${receiverEmail}</p>` : ''}
                        ${badgeText ? `<span class="badge badge-sm badge-primary mt-0.5">${badgeText}</span>` : ''}
                    </div>
                `;
            } else {
                 // Fallback if no user info
                 receiverHTML = `<div class="text-sm text-gray-500">Receiver info unavailable</div>`;
            }
            
            receiverInfoElement.innerHTML = receiverHTML;
        }

        if (modal.showModal) {
            modal.showModal();
        } else {
            modal.classList.remove('hidden');
        }
    } else {
        console.error('Modal element with ID "resubmitModal" not found');
    }
};

// Next Reviewer Modal Functions
window.showNextReviewerReceiveModal = function(reviewId, transactionCode) {
    const codeElement = document.getElementById('nextReviewerReceiveTransactionCode');
    const formElement = document.getElementById('nextReviewerReceiveForm');

    if (codeElement && formElement) {
        codeElement.textContent = transactionCode;
        formElement.action = `/transactions/reviews/${reviewId}/next-reviewer/receive`;
    }

    const modalElement = document.getElementById('nextReviewerReceiveModal');
    if (modalElement) {
        modalElement.classList.remove('hidden');
        document.body.style.overflow = 'hidden';
    }

    setTimeout(() => {
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
    }, 100);
};

window.showNextReviewerNotReceivedModal = function(reviewId, transactionCode) {
    const codeElement = document.getElementById('nextReviewerNotReceivedTransactionCode');
    const formElement = document.getElementById('nextReviewerNotReceivedForm');

    if (codeElement && formElement) {
        codeElement.textContent = transactionCode;
        formElement.action = `/transactions/reviews/${reviewId}/next-reviewer/receive`;
    }

    const modalElement = document.getElementById('nextReviewerNotReceivedModal');
    if (modalElement) {
        modalElement.classList.remove('hidden');
        document.body.style.overflow = 'hidden';
    }

    setTimeout(() => {
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
    }, 100);
};

// Action Type Descriptions
const actionDescriptions = {
    'review': 'Checks correctness without assuming liability',
    'validate': 'Confirms compliance with rules, plans, or law',
    'approve': 'Exercises legal authority. This is a binding signature',
    'certify': 'Attests to a specific fact (funds, delivery, inspection)',
};

// Initialize Decision Type Dropdown Handler
function initializeDecisionDropdown() {
    const decisionDropdown = document.getElementById('decisionType');
    const decisionForms = document.querySelectorAll('.decision-form');

    if (decisionDropdown) {
        decisionDropdown.addEventListener('change', function() {
            // Hide all forms
            decisionForms.forEach(form => {
                form.classList.add('hidden');
            });

            // Show selected form
            const selectedValue = this.value;
            if (selectedValue) {
                const formMap = {
                    'approve': 'approveForm',
                    'skip': 'skipForm',
                    'return': 'returnForm'
                };

                const formId = formMap[selectedValue];
                if (formId) {
                    const selectedForm = document.getElementById(formId);
                    if (selectedForm) {
                        selectedForm.classList.remove('hidden');
                        // Scroll to form
                        selectedForm.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                    } else {
                        console.warn('Form not found:', formId);
                    }
                } else {
                    console.warn('No form mapped for:', selectedValue);
                }
            }

            // Re-initialize lucide icons
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
        });
    }
}

// Initialize Return Form Handler
function initializeReturnForm() {
    const returnForm = document.getElementById('return-form');
    if (!returnForm) return;

    let isConfirmed = false;

    // Handle form submission
    returnForm.addEventListener('submit', function(e) {
        console.log('Return form submitted, isConfirmed:', isConfirmed);

        // Check HTML5 validation first
        if (!returnForm.checkValidity()) {
            // Let browser show validation errors
            return;
        }

        // If already confirmed, allow submission
        if (isConfirmed) {
            console.log('Form confirmed, allowing submission');
            return;
        }

        e.preventDefault();

        const targetReviewerSelect = returnForm.querySelector('select[name="return_target_reviewer_id"]');
        if (!targetReviewerSelect || !targetReviewerSelect.value) {
            alert('Please select a reviewer to return the transaction to.');
            return;
        }

        const selectedOption = targetReviewerSelect.options[targetReviewerSelect.selectedIndex];
        const targetDepartment = selectedOption.dataset.department;
        const targetRevision = selectedOption.dataset.revision;

        // Show modal confirmation
        const modal = document.getElementById('returnConfirmModal');
        const targetEl = document.getElementById('returnConfirmTarget');
        const confirmBtn = document.getElementById('returnConfirmBtn');

        if (modal && targetEl && confirmBtn) {
            targetEl.textContent = `${targetDepartment} (Revision #${targetRevision})`;

            // Remove previous listener by cloning
            const newConfirmBtn = confirmBtn.cloneNode(true);
            confirmBtn.parentNode.replaceChild(newConfirmBtn, confirmBtn);

            newConfirmBtn.addEventListener('click', function() {
                console.log('User confirmed via modal, submitting form...');
                isConfirmed = true;
                window['returnConfirmModal'].close();
                returnForm.submit();
            });

            window['returnConfirmModal'].showModal();

            setTimeout(() => {
                if (typeof lucide !== 'undefined') {
                    lucide.createIcons();
                }
            }, 100);
        }
    });
}

// Initialize Modal Close Handlers
function initializeModalCloseHandlers() {
    const closeNextReviewerReceiveBtn = document.querySelector('.close-next-reviewer-receive-modal');
    if (closeNextReviewerReceiveBtn) {
        closeNextReviewerReceiveBtn.addEventListener('click', function() {
            const modalElement = document.getElementById('nextReviewerReceiveModal');
            if (modalElement) {
                modalElement.classList.add('hidden');
                document.body.style.overflow = '';
            }
        });
    }

    const closeNextReviewerNotReceivedBtn = document.querySelector('.close-next-reviewer-not-received-modal');
    if (closeNextReviewerNotReceivedBtn) {
        closeNextReviewerNotReceivedBtn.addEventListener('click', function() {
            const modalElement = document.getElementById('nextReviewerNotReceivedModal');
            if (modalElement) {
                modalElement.classList.add('hidden');
                document.body.style.overflow = '';
            }
        });
    }
}

// Initialize Action Type Description Update
function initializeActionTypeDescription() {
    const approveTypeSelect = document.getElementById('approve_type');
    if (approveTypeSelect) {
        approveTypeSelect.addEventListener('change', function(e) {
            const description = actionDescriptions[e.target.value] ||
                'Choose the action that best describes your decision';
            const descriptionElement = document.getElementById('action_description');
            if (descriptionElement) {
                descriptionElement.textContent = description;
            }
        });
    }
}

// Initialize Approve Form Confirmation
function initializeApproveFormConfirmation() {
    const approveForm = document.getElementById('approve-form');
    if (!approveForm) return;

    let isConfirmed = false;

    approveForm.addEventListener('submit', function(e) {
        // Check HTML5 validation first
        if (!approveForm.checkValidity()) {
            // Let browser show validation errors
            return;
        }

        // If already confirmed, allow submission
        if (isConfirmed) {
            return;
        }

        e.preventDefault();

        const actionTypeSelect = approveForm.querySelector('select[name="approve_type"]');
        if (actionTypeSelect) {
            const actionType = actionTypeSelect.selectedOptions[0].text;
            const actionLabel = actionType.split(' - ')[0];

            // Show modal confirmation
            const modal = document.getElementById('approveConfirmModal');
            const actionTypeEl = document.getElementById('approveConfirmActionType');
            const confirmBtn = document.getElementById('approveConfirmBtn');

            if (modal && actionTypeEl && confirmBtn) {
                actionTypeEl.textContent = actionLabel;

                // Remove previous listener by cloning
                const newConfirmBtn = confirmBtn.cloneNode(true);
                confirmBtn.parentNode.replaceChild(newConfirmBtn, confirmBtn);

                newConfirmBtn.addEventListener('click', function() {
                    isConfirmed = true;
                    window['approveConfirmModal'].close();
                    approveForm.submit();
                });

                window['approveConfirmModal'].showModal();

                setTimeout(() => {
                    if (typeof lucide !== 'undefined') {
                        lucide.createIcons();
                    }
                }, 100);
            }
        }
    });
}

// Countdown Timer for Reviewer Due Date
function initializeReviewerCountdown(dueDateIso) {
    if (!dueDateIso) return;

    function updateCountdown() {
        const dueDate = new Date(dueDateIso);
        const now = new Date();
        const diff = dueDate - now;

        if (diff <= 0) {
            const countdownEl = document.getElementById('countdown');
            const sidebarCountdownEl = document.getElementById('sidebar-countdown');
            if (countdownEl) countdownEl.textContent = 'Due now';
            if (sidebarCountdownEl) sidebarCountdownEl.textContent = 'Due now';
            return;
        }

        const days = Math.floor(diff / (1000 * 60 * 60 * 24));
        const hours = Math.floor((diff % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
        const minutes = Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60));

        let countdownText = '';
        if (days > 0) countdownText += `${days}d `;
        if (hours > 0) countdownText += `${hours}h `;
        countdownText += `${minutes}m remaining`;

        const countdownEl = document.getElementById('countdown');
        const sidebarCountdownEl = document.getElementById('sidebar-countdown');
        if (countdownEl) countdownEl.textContent = countdownText;
        if (sidebarCountdownEl) sidebarCountdownEl.textContent = countdownText;
    }

    // Update countdown every minute
    updateCountdown();
    setInterval(updateCountdown, 60000);
}

// Countdown Timer for Department Processing Time
function initializeProcessCountdown(deadlineIso, isOverdue = false) {
    if (!deadlineIso) return;

    function updateProcessCountdown() {
        const processDeadline = new Date(deadlineIso);
        const now = new Date();
        const diff = processDeadline - now;
        const processCountdownEl = document.getElementById('process-countdown');

        if (!processCountdownEl) return;

        if (diff <= 0) {
            // Time has passed - show overdue time
            const overdueMs = Math.abs(diff);
            const days = Math.floor(overdueMs / (1000 * 60 * 60 * 24));
            const hours = Math.floor((overdueMs % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
            const minutes = Math.floor((overdueMs % (1000 * 60 * 60)) / (1000 * 60));
            const seconds = Math.floor((overdueMs % (1000 * 60)) / 1000);

            let overdueText = '';
            if (days > 0) overdueText += `${days}d `;
            if (hours > 0 || days > 0) overdueText += `${hours}h `;
            if (minutes > 0 || hours > 0 || days > 0) overdueText += `${minutes}m `;
            if (days === 0 && hours === 0) overdueText += `${seconds}s `;
            overdueText = overdueText.trim();

            processCountdownEl.textContent = overdueText;
            return;
        }

        // Time remaining - show countdown
        const days = Math.floor(diff / (1000 * 60 * 60 * 24));
        const hours = Math.floor((diff % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
        const minutes = Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60));
        const seconds = Math.floor((diff % (1000 * 60)) / 1000);

        let countdownText = '';
        if (days > 0) countdownText += `${days}d `;
        if (hours > 0) countdownText += `${hours}h `;
        if (minutes > 0) countdownText += `${minutes}m `;
        if (days === 0 && hours === 0) countdownText += `${seconds}s `;
        countdownText += 'remaining';

        processCountdownEl.textContent = countdownText;
    }

    // Update process countdown every second for more accuracy
    updateProcessCountdown();
    setInterval(updateProcessCountdown, 1000);
}

// Main Initialization Function
export function initializeReviewTransactionPage(config = {}) {
    document.addEventListener('DOMContentLoaded', function() {
        console.log('Review Transaction Page Config:', config);

        // Initialize all handlers
        initializeDecisionDropdown();
        initializeReturnForm();
        initializeModalCloseHandlers();
        initializeActionTypeDescription();
        initializeApproveFormConfirmation();

        // Initialize countdowns if data is provided
        if (config.reviewerDueDate && !config.isOverdue) {
            initializeReviewerCountdown(config.reviewerDueDate);
        }

        if (config.processDeadline) {
            console.log('Initializing process countdown:', config.processDeadline, 'Is overdue:', config.isProcessOverdue);
            initializeProcessCountdown(config.processDeadline, config.isProcessOverdue);
        } else {
            console.log('No process deadline found in config');
        }
    });
}

// Auto-initialize if config is available in window
if (window.reviewTransactionConfig) {
    initializeReviewTransactionPage(window.reviewTransactionConfig);
}

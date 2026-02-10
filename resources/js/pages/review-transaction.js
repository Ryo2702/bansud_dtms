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

window.showResubmitModal = function(reviewId, transactionCode, iterationNumber, receiverName, receiverEmail, receiverType, receivedBy) {
    const modal = document.getElementById('resubmitModal');
    if (modal) {
        document.getElementById('resubmitTransactionCode').textContent = transactionCode;
        document.getElementById('resubmitIterationNumber').textContent = iterationNumber;
        document.getElementById('resubmitReceiverName').textContent = receiverName;
        document.getElementById('resubmitReceiverEmail').textContent = receiverEmail || 'N/A';
        document.getElementById('resubmitReceiverType').textContent = receiverType;

        const form = document.getElementById('resubmitForm');
        form.action = `/transactions/reviews/${reviewId}/resubmit`;

        const receivedByInput = document.getElementById('resubmitReceivedBy');
        if (receivedByInput) {
            receivedByInput.value = receivedBy || '';
        }

        modal.showModal();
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

    // Toggle action type field based on return type selection
    const returnTypeRadios = document.querySelectorAll('input[name="return_type"]');
    const actionTypeField = document.getElementById('actionTypeField');

    returnTypeRadios.forEach(radio => {
        radio.addEventListener('change', function() {
            if (this.value === 'origin') {
                // Show and require action type field for origin returns
                actionTypeField.style.display = 'block';
                const selectField = actionTypeField.querySelector('select');
                selectField.setAttribute('required', 'required');
                selectField.value = ''; // Reset selection
            } else {
                // Hide and don't require action type for previous step returns
                actionTypeField.style.display = 'none';
                const selectField = actionTypeField.querySelector('select');
                selectField.removeAttribute('required');
                selectField.value = ''; // Clear selection
            }
        });
    });

    // Handle form submission
    returnForm.addEventListener('submit', function(e) {
        e.preventDefault();
        console.log('Return form submitted');

        const returnType = document.querySelector('input[name="return_type"]:checked');
        if (!returnType) {
            alert('Please select where to return the transaction.');
            return;
        }
        console.log('Return type:', returnType.value);

        const formData = new FormData(returnForm);
        const csrfToken = returnForm.querySelector('input[name="_token"]').value;
        let actionUrl = '';
        let confirmMessage = '';

        if (returnType.value === 'previous') {
            // Return to previous step
            actionUrl = returnForm.dataset.returnPreviousUrl;
            confirmMessage = 'Are you sure you want to RETURN this transaction to the previous step? The previous reviewer will need to receive and process it again.';

            console.log('Action URL:', actionUrl);
            console.log('Confirm message:', confirmMessage);

            // Create a new form with the correct field names
            const previousForm = document.createElement('form');
            previousForm.method = 'POST';
            previousForm.action = actionUrl;

            // Add CSRF token
            const csrfInput = document.createElement('input');
            csrfInput.type = 'hidden';
            csrfInput.name = '_token';
            csrfInput.value = csrfToken;
            previousForm.appendChild(csrfInput);

            // Add return_reason_category
            const categoryInput = document.createElement('input');
            categoryInput.type = 'hidden';
            categoryInput.name = 'return_reason_category';
            categoryInput.value = formData.get('return_reason_category');
            previousForm.appendChild(categoryInput);

            // Add return_reason
            const reasonInput = document.createElement('input');
            reasonInput.type = 'hidden';
            reasonInput.name = 'return_reason';
            reasonInput.value = formData.get('return_reason');
            previousForm.appendChild(reasonInput);

            if (confirm(confirmMessage)) {
                console.log('User confirmed, submitting form...');
                document.body.appendChild(previousForm);
                previousForm.submit();
            } else {
                console.log('User cancelled');
            }
        } else {
            // Return to origin
            actionUrl = returnForm.dataset.returnOriginUrl;

            // Validate approve_type is selected
            const approveType = formData.get('approve_type');
            if (!approveType) {
                alert('Please select a return action (Return for Minor Revisions or Return for Complete Resubmission).');
                return;
            }

            confirmMessage = 'Are you sure you want to RETURN this transaction to the original submitter? They will be notified and must resubmit.';

            // Create a new form with the correct field names
            const originForm = document.createElement('form');
            originForm.method = 'POST';
            originForm.action = actionUrl;

            // Add CSRF token
            const csrfInput = document.createElement('input');
            csrfInput.type = 'hidden';
            csrfInput.name = '_token';
            csrfInput.value = csrfToken;
            originForm.appendChild(csrfInput);

            // Add approve_type
            const approveTypeInput = document.createElement('input');
            approveTypeInput.type = 'hidden';
            approveTypeInput.name = 'approve_type';
            approveTypeInput.value = formData.get('approve_type');
            originForm.appendChild(approveTypeInput);

            // Add return_reason_category
            const categoryInput = document.createElement('input');
            categoryInput.type = 'hidden';
            categoryInput.name = 'return_reason_category';
            categoryInput.value = formData.get('return_reason_category');
            originForm.appendChild(categoryInput);

            // Add return_reason
            const reasonInput = document.createElement('input');
            reasonInput.type = 'hidden';
            reasonInput.name = 'return_reason';
            reasonInput.value = formData.get('return_reason');
            originForm.appendChild(reasonInput);

            if (confirm(confirmMessage)) {
                document.body.appendChild(originForm);
                originForm.submit();
            }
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
    if (approveForm) {
        approveForm.addEventListener('submit', function(e) {
            const actionTypeSelect = approveForm.querySelector('select[name="approve_type"]');
            if (actionTypeSelect) {
                const actionType = actionTypeSelect.selectedOptions[0].text;
                if (!confirm(`Are you sure you want to ${actionType.split(' - ')[0]}? This action cannot be undone.`)) {
                    e.preventDefault();
                }
            }
        });
    }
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

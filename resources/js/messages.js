// Message/Chat Notification System - Pop-up Toast Messages

// Initialize message system on DOMContentLoaded
document.addEventListener('DOMContentLoaded', function() {
    initMessages();
});

const messageBell = document.getElementById('message-bell');
const messageBadge = document.getElementById('message-badge');

let messagesData = [];
let lastMessageCount = 0;
let shownMessageIds = new Set(); // Track which messages we've already shown

// Debug flag
const DEBUG_MESSAGES = true;

function debugLog(message, data = null) {
    if (DEBUG_MESSAGES) {
        console.log(`[Messages] ${message}`, data || '');
    }
}

// Function to create and show toast message popup
function showMessageToast(message) {
    // Don't show if we've already shown this message
    if (shownMessageIds.has(message.id)) {
        return;
    }

    shownMessageIds.add(message.id);

    const toast = document.createElement('div');
    toast.className = 'fixed top-20 right-4 z-50 max-w-md w-full bg-white rounded-lg shadow-2xl border-l-4 transform transition-all duration-300 translate-x-full';

    // Set border color based on message type
    const borderColor = message.type === 'comment' ? 'border-dtms-primary' :
                       message.type === 'update' ? 'border-dtms-warning' :
                       message.type === 'success' ? 'border-dtms-success' :
                       message.action_type === 'reminder' ? 'border-dtms-accent' :
                       message.type === 'overdue' ? 'border-dtms-error' :
                       'border-dtms-primary';

    toast.classList.add(borderColor);

    const iconColor = message.type === 'comment' ? 'bg-dtms-primary/10 text-dtms-primary' :
                     message.type === 'update' ? 'bg-dtms-warning/15 text-dtms-secondary' :
                     message.type === 'success' ? 'bg-dtms-success/15 text-dtms-secondary' :
                     message.action_type === 'reminder' ? 'bg-dtms-accent/15 text-dtms-secondary' :
                     message.type === 'overdue' ? 'bg-dtms-error/15 text-dtms-secondary' :
                     'bg-dtms-primary/10 text-dtms-primary';

    const icon = message.type === 'comment' ? 'message-circle' :
                message.type === 'update' ? 'alert-circle' :
                message.type === 'success' ? 'check-circle' :
                message.action_type === 'reminder' ? 'bell' :
                message.type === 'overdue' ? 'alert-triangle' :
                'bell';

    toast.innerHTML = `
        <div class="p-4">
            <div class="flex items-start gap-3">
                <div class="flex-shrink-0">
                    <div class="w-10 h-10 rounded-full ${iconColor} flex items-center justify-center">
                        <i data-lucide="${icon}" class="w-5 h-5"></i>
                    </div>
                </div>
                <div class="flex-1 min-w-0">
                    <div class="flex items-center justify-between mb-1">
                        <h4 class="text-sm font-semibold text-gray-900">${message.title || 'New Transaction Update'}</h4>
                        <button class="text-gray-400 hover:text-gray-600 close-toast ml-2">
                            <i data-lucide="x" class="w-4 h-4"></i>
                        </button>
                    </div>
                    <p class="text-sm text-gray-700 mb-1">${message.content || message.message || 'You have a new transaction update'}</p>
                    ${message.transaction_code ? `<p class="mb-1 text-xs font-medium text-dtms-primary">Transaction: ${message.transaction_code}</p>` : ''}
                    ${message.data?.transaction_code ? `<p class="mb-1 text-xs font-medium text-dtms-primary">Transaction: ${message.data.transaction_code}</p>` : ''}
                    ${message.sender ? `<p class="text-xs text-gray-500">From: ${message.sender}</p>` : ''}
                    ${message.data?.sender_name ? `<p class="text-xs text-gray-500">From: ${message.data.sender_name}</p>` : ''}
                    ${message.actor_name ? `<p class="text-xs text-gray-500">From: ${message.actor_name}</p>` : ''}
                    <p class="text-xs text-gray-400 mt-1">${message.time || formatTime(message.created_at) || 'Just now'}</p>
                </div>
            </div>
        </div>
    `;

    document.body.appendChild(toast);

    // Initialize Lucide icons
    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }

    // Animate in
    setTimeout(() => {
        toast.classList.remove('translate-x-full');
    }, 100);

    // Close button handler
    const closeBtn = toast.querySelector('.close-toast');
    closeBtn?.addEventListener('click', () => {
        removeToast(toast);
    });

    // Click on toast to close
    toast.addEventListener('click', (e) => {
        if (!e.target.closest('.close-toast')) {
            removeToast(toast);
        }
    });

    // Auto remove after 8 seconds
    setTimeout(() => {
        removeToast(toast);
    }, 8000);
}

// Remove toast with animation
function removeToast(toast) {
    toast.classList.add('translate-x-full');
    setTimeout(() => {
        toast.remove();
    }, 300);
}

// Function to fetch and show new messages
function fetchAndShowMessages(autoShow = false) {
    debugLog('Fetching messages...', { autoShow });

    fetch(window.routes.messagesRecent, {
        method: 'GET',
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
        }
    })
    .then(response => response.json())
    .then(data => {
        debugLog('Messages response:', data);

        if (data.success && data.messages && data.messages.length > 0) {
            messagesData = data.messages;

            if (autoShow) {
                // Show messages with a stagger effect
                messagesData.forEach((msg, index) => {
                    setTimeout(() => {
                        showMessageToast(msg);
                    }, index * 600); // Stagger by 600ms
                });
            } else {
                // When manually triggered (bell click), show all
                messagesData.forEach((msg, index) => {
                    setTimeout(() => {
                        showMessageToast(msg);
                    }, index * 400);
                });
            }
        } else if (!autoShow) {
            // Only show "no messages" when manually triggered
            showMessageToast({
                id: 'no-messages-' + Date.now(),
                type: 'info',
                title: 'Messages',
                content: 'No new transaction updates',
                time: 'Just now'
            });
        }
    })
    .catch(error => {
        console.error('Error fetching messages:', error);
        if (!autoShow) {
            showMessageToast({
                id: 'error-' + Date.now(),
                type: 'error',
                title: 'Error',
                content: 'Failed to load messages',
                time: 'Just now'
            });
        }
    });
}

// Helper function to format time
function formatTime(timestamp) {
    if (!timestamp) return 'Just now';

    const date = new Date(timestamp);
    const now = new Date();
    const diff = Math.floor((now - date) / 1000); // difference in seconds

    if (diff < 60) return 'Just now';
    if (diff < 3600) return `${Math.floor(diff / 60)}m ago`;
    if (diff < 86400) return `${Math.floor(diff / 3600)}h ago`;
    if (diff < 604800) return `${Math.floor(diff / 86400)}d ago`;

    return date.toLocaleDateString();
}

// Function to update message badge
function updateMessageBadge(count) {
    if (messageBadge && count > 0) {
        messageBadge.textContent = count > 99 ? '99+' : count;
        messageBadge.classList.remove('hidden');
    } else if (messageBadge) {
        messageBadge.classList.add('hidden');
    }
}

// Function to fetch message count and auto-show new messages
function fetchMessageCount() {
    fetch(window.routes.messagesCount, {
        method: 'GET',
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            const currentCount = data.unread_count || 0;
            updateMessageBadge(currentCount);

            // If count increased, fetch and auto-show new messages
            if (currentCount > lastMessageCount && lastMessageCount >= 0) {
                debugLog('New messages detected! Count:', currentCount);
                fetchAndShowMessages(true); // Auto-show with stagger
            }

            lastMessageCount = currentCount;
        }
    })
    .catch(error => {
        console.error('Error fetching message count:', error);
        updateMessageBadge(0);
    });
}

// Initialize message system
function initMessages() {
    debugLog('Initializing message system...');
    debugLog('Message bell element:', messageBell ? 'Found' : 'NOT FOUND');

    // Click handler for message bell - show all recent messages
    messageBell?.addEventListener('click', function(e) {
        e.stopPropagation();
        debugLog('Message bell clicked - showing messages');
        fetchAndShowMessages(false); // Manual trigger, show immediately
        // Clear the badge after showing
        setTimeout(() => {
            updateMessageBadge(0);
            lastMessageCount = 0;
        }, 1000);
    });

    // Initialize message badge coun0 seconds (faster for reminders)
    setInterval(fetchMessageCount, 10000);

    // Update when page becomes visible
    document.addEventListener('visibilitychange', function() {
        if (!document.hidden) {
            debugLog('Page became visible, checking for messages...');
            fetchMessageCount();
        }
    });

    debugLog('Message system initialized successfully');
}

// Make fetch functions available globally so they can be called after sending reminders
window.fetchMessageCount = fetchMessageCount;
window.fetchAndShowMessages = fetchAndShowMessages;

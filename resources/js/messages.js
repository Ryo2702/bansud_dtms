// Message/Chat Toast Notification System

// Initialize message system on DOMContentLoaded
document.addEventListener('DOMContentLoaded', function() {
    initMessages();
});

const messageBell = document.getElementById('message-bell');
const messageBadge = document.getElementById('message-badge');

let messagesData = [];
let currentMessageIndex = 0;

// Function to create and show toast message
function showMessageToast(message) {
    const toast = document.createElement('div');
    toast.className = 'fixed top-20 right-4 z-50 max-w-md w-full bg-white rounded-lg shadow-xl border-l-4 border-green-500 transform transition-all duration-300 translate-x-full';

    toast.innerHTML = `
        <div class="p-4">
            <div class="flex items-start gap-3">
                <div class="flex-shrink-0">
                    <div class="w-10 h-10 rounded-full bg-green-100 flex items-center justify-center">
                        <i data-lucide="message-circle" class="w-5 h-5 text-green-600"></i>
                    </div>
                </div>
                <div class="flex-1 min-w-0">
                    <div class="flex items-center justify-between mb-1">
                        <h4 class="text-sm font-semibold text-gray-900">${message.title || 'New Message'}</h4>
                        <button class="text-gray-400 hover:text-gray-600 close-toast">
                            <i data-lucide="x" class="w-4 h-4"></i>
                        </button>
                    </div>
                    <p class="text-sm text-gray-700">${message.content || message.message || 'You have a new message'}</p>
                    ${message.sender ? `<p class="text-xs text-gray-500 mt-1">From: ${message.sender}</p>` : ''}
                    <p class="text-xs text-gray-400 mt-1">${message.time || 'Just now'}</p>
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

    // Auto remove after 6 seconds
    setTimeout(() => {
        removeToast(toast);
    }, 6000);
}

function removeToast(toast) {
    toast.classList.add('translate-x-full');
    setTimeout(() => {
        toast.remove();
    }, 300);
}

// Function to fetch and display messages from backend
function fetchAndShowMessages() {
    fetch(window.routes.messagesRecent, {
        method: 'GET',
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success && data.messages && data.messages.length > 0) {
            messagesData = data.messages;
            // Show messages one by one with stagger
            messagesData.forEach((msg, index) => {
                setTimeout(() => {
                    showMessageToast(msg);
                }, index * 500); // Stagger messages by 500ms
            });
            // Clear badge after showing messages
            setTimeout(() => {
                updateMessageBadge(0);
            }, 1000);
        } else {
            showMessageToast({
                type: 'info',
                title: 'Messages',
                content: 'No new messages',
                time: 'Just now'
            });
        }
    })
    .catch(error => {
        console.error('Error fetching messages:', error);
        showMessageToast({
            type: 'error',
            title: 'Error',
            content: 'Failed to load messages',
            time: 'Just now'
        });
    });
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

// Function to fetch message count (for polling)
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
            updateMessageBadge(data.unread_count || 0);
        }
    })
    .catch(error => {
        console.error('Error fetching message count:', error);
        updateMessageBadge(0);
    });
}

// Initialize message system
function initMessages() {
    // Click handler for message bell
    messageBell?.addEventListener('click', function(e) {
        e.stopPropagation();
        fetchAndShowMessages();
    });

    // Initialize message badge
    fetchMessageCount();

    // Poll for new messages every 30 seconds
    setInterval(fetchMessageCount, 30000);

    // Update when page becomes visible
    document.addEventListener('visibilitychange', function() {
        if (!document.hidden) {
            fetchMessageCount();
        }
    });
}

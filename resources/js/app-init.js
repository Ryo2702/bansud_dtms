// Main application initialization
import { initSidebarAndUI } from './sidebar.js';
import { initNotifications } from './notifications.js';
import { initMessages } from './messages.js';

// Define routes globally for use in modules
window.routes = {
    notificationsList: '{{ route("notifications.list") }}',
    notificationsCounts: '{{ route("notifications.counts") }}',
    notificationsMarkRead: '{{ route("notifications.mark-read") }}',
    notificationsMarkAllRead: '{{ route("notifications.mark-all-read") }}',
    messagesRecent: '{{ route("messages.recent") }}',
    messagesCount: '{{ route("messages.count") }}'
};

// Initialize all modules when DOM is ready
document.addEventListener('DOMContentLoaded', function() {
    // Initialize sidebar and UI elements
    initSidebarAndUI();

    // Initialize notification system
    initNotifications();

    // Initialize message system
    initMessages();
});

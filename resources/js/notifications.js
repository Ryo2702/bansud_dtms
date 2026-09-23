const BASE_POLL_INTERVAL_MS = 30_000;
const MAX_POLL_INTERVAL_MS  = 120_000;

let notificationData = [];
let activeTab        = 'all'; // 'all' | 'unread'
let prevUnreadCount  = 0;
let pollTimer        = null;
let currentPollInterval = BASE_POLL_INTERVAL_MS;
let consecutiveNoChange = 0;

// DOM references — populated in initDOMRefs() inside DOMContentLoaded
let bell, badge, list, dropdown, markAllBtn, tabs, unreadTabBadge, subtitle, footerInfo;

// Cached CSRF token — queried once from DOM instead of on every API call
let cachedCsrfToken = null;

function initDOMRefs() {
    bell           = document.getElementById('notification-bell');
    badge          = document.getElementById('notification-badge');
    list           = document.getElementById('notification-list');
    dropdown       = document.getElementById('notification-dropdown');
    markAllBtn     = document.getElementById('mark-all-read');
    tabs           = document.querySelectorAll('.notification-tab');
    unreadTabBadge = document.getElementById('unread-tab-badge');
    subtitle       = document.getElementById('notification-subtitle');
    footerInfo     = document.getElementById('notification-footer-info');
}

// ─── Utilities ────────────────────────────────────────────────────────────────

function csrfToken() {
    if (!cachedCsrfToken) {
        cachedCsrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
    }
    return cachedCsrfToken;
}

function getIcon(type) {
    const map = {
        approved:             'check-circle',
        canceled:             'ban',
        pending:              'clock',
        received:             'inbox',
        completed:            'check-square',
        overdue:              'alert-triangle',
        reminder:             'bell',
        returned:             'corner-up-left',
        returned_to_previous: 'corner-up-left',
        update:               'refresh-cw',
        created_for_you:      'file-plus',
    };
    return map[type] ?? 'bell';
}

function getIconColors(type) {
    const map = {
        approved:             'bg-dtms-success/15 text-dtms-secondary',
        canceled:             'bg-dtms-warning/15 text-dtms-secondary',
        pending:              'bg-dtms-primary/10 text-dtms-primary',
        received:             'bg-dtms-info/15 text-dtms-secondary',
        completed:            'bg-dtms-success/15 text-dtms-secondary',
        overdue:              'bg-dtms-error/15 text-dtms-secondary',
        reminder:             'bg-dtms-warning/15 text-dtms-secondary',
        returned:             'bg-dtms-accent/15 text-dtms-secondary',
        returned_to_previous: 'bg-dtms-accent/15 text-dtms-secondary',
        update:               'bg-dtms-secondary/10 text-dtms-secondary',
        created_for_you:      'bg-dtms-info/15 text-dtms-secondary',
    };
    return map[type] ?? 'bg-gray-100 text-gray-600';
}

function getPriorityDot(priority) {
    if (priority === 'highly_urgent') {
        return '<span class="priority-dot priority-dot--high" title="Highly Urgent"></span>';
    }
    if (priority === 'urgent') {
        return '<span class="priority-dot priority-dot--mid" title="Urgent"></span>';
    }
    return '';
}

function formatTimeAgo(dateString) {
    const date = new Date(
        dateString.includes('Z') || dateString.includes('+') ? dateString : dateString + 'Z'
    );
    const secs = Math.floor((new Date() - date) / 1000);
    if (secs < 60)     return 'Just now';
    if (secs < 3600)   return `${Math.floor(secs / 60)}m ago`;
    if (secs < 86400)  return `${Math.floor(secs / 3600)}h ago`;
    if (secs < 604800) return `${Math.floor(secs / 86400)}d ago`;
    return date.toLocaleDateString('en-US', {
        month: 'short',
        day:   'numeric',
        year:  date.getFullYear() !== new Date().getFullYear() ? 'numeric' : undefined,
    });
}

function reinitIcons() {
    if (typeof lucide !== 'undefined') lucide.createIcons();
}

// ─── Bell animation ───────────────────────────────────────────────────────────

function animateBell() {
    if (!bell) return;
    bell.classList.remove('bell-ring');
    void bell.offsetWidth; // force reflow to restart the CSS animation
    bell.classList.add('bell-ring');
    bell.addEventListener('animationend', () => bell.classList.remove('bell-ring'), { once: true });
}

// ─── Badge ────────────────────────────────────────────────────────────────────

function updateBadge(count) {
    if (!badge) return;
    if (count > 0) {
        badge.textContent = count > 99 ? '99+' : count;
        badge.classList.remove('hidden');
    } else {
        badge.classList.add('hidden');
    }
}

function updateUnreadTabBadge(count) {
    if (!unreadTabBadge) return;
    if (count > 0) {
        unreadTabBadge.textContent = count > 99 ? '99+' : count;
        unreadTabBadge.classList.remove('hidden');
    } else {
        unreadTabBadge.classList.add('hidden');
    }
}

// ─── Dropdown helpers ─────────────────────────────────────────────────────────

function showListLoading() {
    if (!list) return;
    list.innerHTML = `
        <div class="py-8 text-center text-sm text-gray-400">
            <i data-lucide="loader-circle" class="w-6 h-6 mx-auto mb-2 animate-spin"></i>
            Loading...
        </div>`;
    reinitIcons();
}

function showListError(msg) {
    if (!list) return;
    list.innerHTML = `
        <div class="py-8 text-center text-sm text-dtms-error">
            <i data-lucide="wifi-off" class="mx-auto mb-2 h-6 w-6 text-dtms-error"></i>
            ${msg}
        </div>`;
    reinitIcons();
}

function openDropdown() {
    if (!dropdown) return;
    dropdown.classList.remove('hidden');
    bell?.setAttribute('aria-expanded', 'true');
    showListLoading();
    fetchNotifications();
}

function closeDropdown() {
    if (!dropdown) return;
    dropdown.classList.add('hidden');
    bell?.setAttribute('aria-expanded', 'false');
}

function toggleDropdown() {
    dropdown?.classList.contains('hidden') ? openDropdown() : closeDropdown();
}

// ─── API calls ────────────────────────────────────────────────────────────────

async function fetchNotifications() {
    try {
        const res = await fetch(window.routes.notificationsList, {
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': csrfToken(),
            },
        });
        if (!res.ok) throw new Error(`HTTP ${res.status}`);
        const data = await res.json();

        if (data.success) {
            notificationData = data.notifications;
            prevUnreadCount  = data.unread_count;
            updateBadge(data.unread_count);
            updateUnreadTabBadge(data.unread_count);
            applyTab();
        }
    } catch (err) {
        showListError('Failed to load notifications.');
        console.error('[Notifications] fetchNotifications:', err);
    }
}

async function fetchCounts() {
    try {
        const res = await fetch(window.routes.notificationsCounts, {
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': csrfToken(),
            },
        });
        if (!res.ok) throw new Error(`HTTP ${res.status}`);
        const data = await res.json();

        if (data.success) {
            const newCount = data.unread_count;
            // Ring the bell only when new notifications arrive
            if (newCount > prevUnreadCount) {
                animateBell();
                // Reset backoff when new notifications arrive
                consecutiveNoChange = 0;
                currentPollInterval = BASE_POLL_INTERVAL_MS;
                restartPolling();
            } else if (newCount === prevUnreadCount) {
                // No change — increase backoff
                consecutiveNoChange++;
                currentPollInterval = Math.min(
                    BASE_POLL_INTERVAL_MS * Math.pow(1.5, consecutiveNoChange),
                    MAX_POLL_INTERVAL_MS
                );
                restartPolling();
            }
            prevUnreadCount = newCount;
            updateBadge(newCount);
            updateUnreadTabBadge(newCount);
        }
    } catch (err) {
        console.error('[Notifications] fetchCounts:', err);
    }
}

// ─── Rendering ────────────────────────────────────────────────────────────────

function renderList(notifications) {
    if (!list) return;

    if (!notifications.length) {
        list.innerHTML = `
            <div class="py-10 text-center">
                <i data-lucide="inbox" class="w-10 h-10 mx-auto mb-3 text-gray-300"></i>
                <p class="text-sm text-gray-400">
                    ${activeTab === 'unread' ? 'No unread notifications' : 'No notifications'}
                </p>
            </div>`;
        reinitIcons();
        return;
    }

    list.innerHTML = notifications.map(n => {
        const unreadClass = !n.is_read ? 'notification-item--unread' : '';
        const iconColors  = getIconColors(n.type);
        const icon        = getIcon(n.type);
        const timeAgo     = formatTimeAgo(n.created_at);
        const priorityDot = getPriorityDot(n.priority);
        const newBadge    = !n.is_read
            ? '<span class="notification-new-badge">NEW</span>'
            : '';
        const recipientTag = window.userConfig?.isAdmin && n.recipient_name
            ? `<span class="mt-0.5 flex w-fit items-center gap-1 rounded-full border border-dtms-info/30 bg-dtms-info/10 px-1.5 py-0.5 text-[10px] text-dtms-secondary">
                <i data-lucide="user" class="w-3 h-3"></i>${n.recipient_name}</span>`
            : '';

        return `
            <div class="notification-item ${unreadClass} flex items-start gap-3 px-4 py-3 cursor-pointer transition-colors hover:bg-gray-50"
                 data-id="${n.id}"
                 data-route="${n.route || ''}"
                 data-hashid="${n.transaction_hashid || ''}">
                <div class="flex-shrink-0 mt-0.5">
                    <div class="w-9 h-9 rounded-full ${iconColors} flex items-center justify-center">
                        <i data-lucide="${icon}" class="w-4 h-4"></i>
                    </div>
                </div>
                <div class="flex-1 min-w-0">
                    <div class="flex items-center gap-1.5 mb-0.5">
                        ${priorityDot}
                        <p class="text-sm font-semibold text-gray-900 truncate flex-1">${n.title}</p>
                        ${newBadge}
                    </div>
                    <p class="text-xs text-gray-500 notification-message">${n.message}</p>
                    ${recipientTag}
                    <p class="text-xs text-gray-400 mt-1">${timeAgo}</p>
                </div>
            </div>`;
    }).join('');

    reinitIcons();
}

function applyTab() {
    const filtered = activeTab === 'unread'
        ? notificationData.filter(n => !n.is_read)
        : notificationData;

    renderList(filtered);

    const unread = notificationData.filter(n => !n.is_read).length;
    if (subtitle) {
        subtitle.textContent = unread > 0 ? `${unread} unread` : 'All caught up';
    }
    if (footerInfo) {
        footerInfo.textContent = `Showing ${filtered.length} notification${filtered.length !== 1 ? 's' : ''}`;
    }
}

function handleItemClick(el) {
    const id    = el.dataset.id;
    const route = el.dataset.route;
    const hash  = el.dataset.hashid;

    if (el.classList.contains('notification-item--unread')) {
        markAsRead(id);
    }
    closeDropdown();

    if (route) {
        window.location.href = route;
    } else if (hash) {
        window.location.href = `/transactions/${hash}`;
    }
}

// ─── Mark read (async with optimistic update) ────────────────────────────────

async function markAsRead(id) {
    try {
        const res = await fetch(window.routes.notificationsMarkRead, {
            method: 'POST',
            headers: {
                'Content-Type':     'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN':      csrfToken(),
            },
            body: JSON.stringify({ notification_id: Number(id) }),
        });
        if (!res.ok) throw new Error(`HTTP ${res.status}`);

        // Optimistic local update — no re-fetch needed
        const n = notificationData.find(x => x.id == id);
        if (n) n.is_read = true;
        const unread = notificationData.filter(x => !x.is_read).length;
        prevUnreadCount = unread;
        updateBadge(unread);
        updateUnreadTabBadge(unread);
        applyTab();
    } catch (err) {
        console.error('[Notifications] markAsRead:', err);
    }
}

async function markAllAsRead() {
    try {
        const res = await fetch(window.routes.notificationsMarkAllRead, {
            method: 'POST',
            headers: {
                'Content-Type':     'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN':      csrfToken(),
            },
        });
        if (!res.ok) throw new Error(`HTTP ${res.status}`);

        // Optimistic local update
        notificationData.forEach(n => (n.is_read = true));
        prevUnreadCount = 0;
        updateBadge(0);
        updateUnreadTabBadge(0);
        applyTab();
    } catch (err) {
        console.error('[Notifications] markAllAsRead:', err);
    }
}

// ─── Tabs ─────────────────────────────────────────────────────────────────────

function setTab(tab) {
    activeTab = tab;
    tabs.forEach(btn => {
        const active = btn.dataset.tab === tab;
        btn.classList.toggle('active-tab', active);
        btn.classList.toggle('text-gray-400', !active);
    });
    applyTab();
}

// ─── Polling with exponential backoff ─────────────────────────────────────────

function startPolling() {
    fetchCounts(); // immediate initial call on page load
    pollTimer = setInterval(fetchCounts, currentPollInterval);
}

function restartPolling() {
    if (pollTimer) clearInterval(pollTimer);
    pollTimer = setInterval(fetchCounts, currentPollInterval);
}

// ─── Debounce helper ──────────────────────────────────────────────────────────

function debounce(fn, delay) {
    let timer;
    return (...args) => {
        clearTimeout(timer);
        timer = setTimeout(() => fn(...args), delay);
    };
}

// ─── Init ─────────────────────────────────────────────────────────────────────

document.addEventListener('DOMContentLoaded', () => {
    initDOMRefs();

    if (!bell || !dropdown) return;

    // Toggle dropdown on bell click
    bell.addEventListener('click', e => {
        e.stopPropagation();
        toggleDropdown();
    });

    // Close on outside click
    document.addEventListener('click', e => {
        if (!bell.contains(e.target) && !dropdown.contains(e.target)) {
            closeDropdown();
        }
    });

    // Mark all as read
    markAllBtn?.addEventListener('click', () => markAllAsRead());

    // Tab switching
    tabs.forEach(btn => btn.addEventListener('click', () => setTab(btn.dataset.tab)));

    // Event delegation for notification items — avoids re-binding on every render
    if (list) {
        list.addEventListener('click', (e) => {
            const item = e.target.closest('.notification-item');
            if (item) handleItemClick(item);
        });
    }

    // Debounced visibility change — prevents rapid-fire fetches on tab switching
    const debouncedFetchCounts = debounce(() => {
        if (!document.hidden) fetchCounts();
    }, 500);
    document.addEventListener('visibilitychange', debouncedFetchCounts);

    startPolling();
});

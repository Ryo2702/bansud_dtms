// Mobile Sidebar and Search Functionality

// Initialize all sidebar and UI functionality on DOMContentLoaded
document.addEventListener('DOMContentLoaded', function() {
    initSidebar();
    initSearchForm();
    initNotificationBadge();
});

// Mobile sidebar functionality
function initSidebar() {
    const hamburgerBtn = document.getElementById('hamburger-btn');
    const closeBtn = document.getElementById('close-btn');
    const overlay = document.getElementById('sidebar-overlay');
    const sidebar = document.getElementById('mobile-sidebar');
    const sidebarLinks = document.querySelectorAll('#mobile-sidebar a');

    function openSidebar() {
        if (sidebar && overlay) {
            sidebar.classList.remove('-translate-x-full');
            overlay.classList.remove('hidden');
            document.body.style.overflow = 'hidden';
        }
    }

    function closeSidebar() {
        if (sidebar && overlay) {
            sidebar.classList.add('-translate-x-full');
            overlay.classList.add('hidden');
            document.body.style.overflow = '';
        }
    }

    // Only bind hamburger for mobile (LG breakpoint)
    hamburgerBtn?.addEventListener('click', (e) => {
        e.preventDefault();
        if (window.innerWidth < 1024) {
            openSidebar();
        }
    });

    closeBtn?.addEventListener('click', (e) => {
        e.preventDefault();
        closeSidebar();
    });

    overlay?.addEventListener('click', (e) => {
        e.preventDefault();
        closeSidebar();
    });

    // Close sidebar when clicking navigation links on mobile
    sidebarLinks.forEach(link => {
        link.addEventListener('click', () => {
            if (window.innerWidth < 1024) {
                setTimeout(closeSidebar, 100);
            }
        });
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && window.innerWidth < 1024) {
            closeSidebar();
        }
    });

    window.addEventListener('resize', () => {
        if (window.innerWidth >= 1024) {
            closeSidebar();
        }
    });

    if (window.innerWidth < 1024) {
        closeSidebar();
    }
}

// Enhanced search form handling
function initSearchForm() {
    const searchForm = document.getElementById('document-search-form');
    const searchInput = document.getElementById('document-search');

    searchForm?.addEventListener('submit', function(e) {
        e.preventDefault();
        const inputValue = searchInput.value.trim();

        if (inputValue) {
            let documentId = inputValue;

            if (inputValue.includes('http') || inputValue.includes('/document/')) {
                // Extract document ID from URL
                const urlMatch = inputValue.match(/\/document\/([^\/\?#]+)/);
                if (urlMatch) {
                    documentId = urlMatch[1];
                } else {
                    const parts = inputValue.split('/');
                    const lastPart = parts[parts.length - 1];

                    if (lastPart && (lastPart.match(/^[A-Z]{2,}-\d{8}-[A-Z0-9]+$/i) || lastPart.length > 5)) {
                        documentId = lastPart;
                    } else {
                        alert('Could not extract document ID from URL. Please check the format.');
                        return;
                    }
                }
            }

            // Validate document ID format (optional but recommended)
            if (documentId && documentId.length > 2) {
                // Redirect to document review page with the extracted document ID
                window.location.href = `/document/${encodeURIComponent(documentId)}`;
            } else {
                alert('Please enter a valid document ID or URL');
            }
        } else {
            alert('Please enter a document ID or paste a URL to search');
        }
    });
}

// Update notification count for badge (lightweight version)
function initNotificationBadge() {
    const notificationBadge = document.getElementById('notification-badge');

    function updateNotificationBadge() {
        fetch(window.routes.notificationsCounts, {
            method: 'GET',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const totalCount = data.unread_count || 0;
                if (totalCount > 0) {
                    notificationBadge.textContent = totalCount > 99 ? '99+' : totalCount;
                    notificationBadge.classList.remove('hidden');
                } else {
                    notificationBadge.classList.add('hidden');
                }
            }
        })
        .catch(error => {
            console.error('Error fetching notification counts:', error);
        });
    }

    updateNotificationBadge();
    // Poll every 5 seconds for immediate response
    setInterval(updateNotificationBadge, 5000);

    document.addEventListener('visibilitychange', function() {
        if (!document.hidden) {
            updateNotificationBadge();
        }
    });
}

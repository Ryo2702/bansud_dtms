(() => {
    const modal = document.getElementById('urgentQueueModal');
    if (!modal) {
        return;
    }

    // Don't show urgent queue modal if already on a review page
    const path = window.location.pathname;
    const isOnReviewPage = /\/transactions\/reviews\/\d+/.test(path) || 
                           document.querySelector('[data-review-page]') !== null;
    
    if (isOnReviewPage) {
        console.log('Urgent queue disabled: already on review page');
        return;
    }

    const listElement = document.getElementById('urgentQueueList');
    const reviewButton = document.getElementById('urgentQueueReviewBtn');
    const countElement = document.getElementById('urgentQueueCount');
    const closeButton = document.getElementById('closeUrgentQueueBtn');

    let isFetching = false;
    let queue = [];
    let selectedIndex = 0; // Track which transaction is selected

    const STORAGE_KEY = 'urgentQueueSeenCodes';
    const SHOWN_KEY = 'urgentQueueShownThisSession';
    const SESSION_ID_KEY = 'urgentQueueSessionId';

    // Reset shown flag when a new PHP login session is detected
    // (sessionStorage persists within the same tab across navigations,
    //  so without this, re-login in the same tab would never show the modal again)
    const currentSessionId = modal.dataset.sessionId;
    if (currentSessionId) {
        const storedSessionId = sessionStorage.getItem(SESSION_ID_KEY);
        if (storedSessionId !== currentSessionId) {
            sessionStorage.removeItem(SHOWN_KEY);
            sessionStorage.removeItem(STORAGE_KEY);
            sessionStorage.setItem(SESSION_ID_KEY, currentSessionId);
        }
    }

    const getSeenCodes = () => {
        try {
            const stored = sessionStorage.getItem(STORAGE_KEY);
            return stored ? JSON.parse(stored) : [];
        } catch (e) {
            return [];
        }
    };

    const setSeenCodes = (codes) => {
        try {
            sessionStorage.setItem(STORAGE_KEY, JSON.stringify(codes));
        } catch (e) {
            console.error('Failed to save seen codes:', e);
        }
    };

    const hasBeenShown = () => {
        try {
            return sessionStorage.getItem(SHOWN_KEY) === 'true';
        } catch (e) {
            return false;
        }
    };

    const markAsShown = () => {
        try {
            sessionStorage.setItem(SHOWN_KEY, 'true');
        } catch (e) {
            console.error('Failed to mark as shown:', e);
        }
    };

    const closeModal = () => {
        modal.classList.add('hidden');
        document.body.classList.remove('urgent-queue-active');
    };

    if (closeButton) {
        closeButton.addEventListener('click', closeModal);
    }

    const clamp = (value, min, max) => Math.min(Math.max(value, min), max);

    const formatMinutes = (minutes) => {
        const absMinutes = Math.abs(minutes);
        if (absMinutes < 1) {
            return minutes < 0 ? 'Overdue by <1 min' : '<1 min';
        }
        if (absMinutes < 60) {
            return minutes < 0 ? `Overdue by ${Math.round(absMinutes)} min` : `${Math.round(absMinutes)} min`;
        }
        const hours = Math.floor(absMinutes / 60);
        const remainingMinutes = Math.round(absMinutes % 60);
        const label = `${hours}h ${remainingMinutes}m`;
        return minutes < 0 ? `Overdue by ${label}` : label;
    };

    const renderQueue = () => {
        if (!listElement || !reviewButton || !countElement) {
            return;
        }

        if (!queue.length) {
            countElement.textContent = '0';
            listElement.innerHTML = '<div class="text-sm text-gray-500">No urgent transactions detected.</div>';
            modal.classList.add('hidden');
            document.body.classList.remove('urgent-queue-active');
            return;
        }

        // Show if there are any urgent items (approaching deadline OR already overdue)
        const shouldShow = !hasBeenShown() && queue.length > 0;
        
        if (!shouldShow) {
            modal.classList.add('hidden');
            document.body.classList.remove('urgent-queue-active');
            return;
        }
        
        // Mark that modal has been shown this session
        markAsShown();

        countElement.textContent = queue.length.toString();
        listElement.innerHTML = queue
            .map((item, index) => {
                const percent = clamp(Number(item.percent_used ?? 0), 0, 999);
                const barWidth = clamp(percent, 0, 100);
                const remaining = Number(item.remaining_minutes ?? 0);
                const remainingLabel = formatMinutes(remaining);
                const percentLabel = `${percent.toFixed(1)}%`;
                const isSelected = index === selectedIndex;
                const highlightClass = isSelected
                    ? 'border-dtms-error bg-dtms-error/10 ring-2 ring-dtms-error'
                    : 'border-gray-200 bg-white hover:border-dtms-error hover:bg-dtms-error/10';

                return `
                    <div class="border ${highlightClass} rounded-lg p-4 cursor-pointer transition-all" data-transaction-index="${index}">
                        ${isSelected ? '<div class="absolute top-2 right-2"><span class="badge badge-error badge-sm">SELECTED</span></div>' : ''}
                        <div class="flex items-start justify-between gap-4">
                            <div>
                                <div class="text-sm text-gray-500">Transaction</div>
                                <div class="font-mono font-semibold text-gray-900">${item.transaction_code ?? 'N/A'}</div>
                            </div>
                            <div class="text-right">
                                <div class="text-sm text-gray-500">Remaining</div>
                                <div class="text-sm font-semibold ${remaining < 0 ? 'text-dtms-error' : 'text-dtms-secondary'}">${remainingLabel}</div>
                            </div>
                        </div>
                        <div class="mt-3">
                            <div class="flex items-center justify-between text-xs text-gray-600">
                                <span>Progress used</span>
                                <span class="font-semibold text-gray-800">${percentLabel}</span>
                            </div>
                            <div class="mt-2 h-2 w-full rounded-full bg-gray-200 overflow-hidden">
                                <div class="h-2 rounded-full ${percent >= 80 ? 'bg-dtms-error' : 'bg-dtms-accent'}" style="width: ${barWidth}%;"></div>
                            </div>
                        </div>
                    </div>
                `;
            })
            .join('');

        // Add click handlers to each transaction item
        listElement.querySelectorAll('[data-transaction-index]').forEach((el) => {
            el.addEventListener('click', () => {
                const index = parseInt(el.dataset.transactionIndex);
                if (index !== selectedIndex) {
                    selectedIndex = index;
                    renderQueue();
                }
            });
        });

        reviewButton.setAttribute('href', queue[selectedIndex]?.review_url ?? '#');

        modal.classList.remove('hidden');
        document.body.classList.add('urgent-queue-active');

        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
    };

    const fetchQueue = () => {
        if (isFetching) {
            return;
        }
        isFetching = true;

        fetch('/transactions/reviews/urgent-queue', {
            method: 'GET',
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
            .then((response) => response.json())
            .then((data) => {
                queue = Array.isArray(data?.urgent) ? data.urgent : [];
                renderQueue();
            })
            .catch((error) => {
                console.error('Failed to load urgent queue:', error);
            })
            .finally(() => {
                isFetching = false;
            });
    };

    fetchQueue();
    setInterval(fetchQueue, 30000);

    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) {
            fetchQueue();
        }
    });
})();

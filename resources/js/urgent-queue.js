(() => {
    const modal = document.getElementById('urgentQueueModal');
    if (!modal) {
        return;
    }

    const listElement = document.getElementById('urgentQueueList');
    const reviewButton = document.getElementById('urgentQueueReviewBtn');
    const countElement = document.getElementById('urgentQueueCount');

    let isFetching = false;
    let queue = [];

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

        countElement.textContent = queue.length.toString();
        listElement.innerHTML = queue
            .map((item, index) => {
                const percent = clamp(Number(item.percent_used ?? 0), 0, 999);
                const barWidth = clamp(percent, 0, 100);
                const remaining = Number(item.remaining_minutes ?? 0);
                const remainingLabel = formatMinutes(remaining);
                const percentLabel = `${percent.toFixed(1)}%`;
                const highlightClass = index === 0 ? 'border-red-500 bg-red-50' : 'border-gray-200 bg-white';

                return `
                    <div class="border ${highlightClass} rounded-lg p-4">
                        <div class="flex items-start justify-between gap-4">
                            <div>
                                <div class="text-sm text-gray-500">Transaction</div>
                                <div class="font-mono font-semibold text-gray-900">${item.transaction_code ?? 'N/A'}</div>
                            </div>
                            <div class="text-right">
                                <div class="text-sm text-gray-500">Remaining</div>
                                <div class="text-sm font-semibold ${remaining < 0 ? 'text-red-700' : 'text-orange-700'}">${remainingLabel}</div>
                            </div>
                        </div>
                        <div class="mt-3">
                            <div class="flex items-center justify-between text-xs text-gray-600">
                                <span>Progress used</span>
                                <span class="font-semibold text-gray-800">${percentLabel}</span>
                            </div>
                            <div class="mt-2 h-2 w-full rounded-full bg-gray-200 overflow-hidden">
                                <div class="h-2 rounded-full ${percent >= 80 ? 'bg-red-500' : 'bg-orange-400'}" style="width: ${barWidth}%;"></div>
                            </div>
                        </div>
                    </div>
                `;
            })
            .join('');

        reviewButton.setAttribute('href', queue[0]?.review_url ?? '#');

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

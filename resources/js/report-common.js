/**
 * report-common.js
 *
 * Shared JavaScript for admin-report and head-report pages.
 *
 * Usage – call ReportCommon.init(config) inside DOMContentLoaded:
 *
 *   ReportCommon.init({
 *     statusOptions: {
 *       created:  [{ value, label }, ...],
 *       reviewed: [{ value, label }, ...],
 *     },
 *     reportUrl:        '/reports',          // fetch URL (no query string)
 *     exportUrl:        '/reports/export',   // export URL (no query string)
 *     extraFilters:     ['origin_department_id', 'reviewer_department_id'],  // optional
 *     renderCreatedRow:  function(tx)     { return '<tr>...</tr>'; },
 *     renderReviewedRow: function(review) { return '<tr>...</tr>'; },
 *   });
 *
 * Shared badge HTML is exposed on ReportCommon.badges and ReportCommon.NA_BADGE
 * so page-specific row renderers can reference them.
 */

window.ReportCommon = (function () {

    // ── Shared badge definitions ──────────────────────────────────────────────

    const badges = {
        processStatus: {
            'on_time':        '<span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-dtms-success/10 text-dtms-secondary">On Time</span>',
            'beyond_process': '<span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-dtms-warning/15 text-dtms-secondary">Beyond Process</span>',
            'overdue':        '<span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-dtms-error/10 text-dtms-secondary">Overdue</span>',
        },

        classification: {
            'simple':           '<span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-dtms-success/10 text-dtms-secondary">Simple</span>',
            'complex':          '<span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-dtms-warning/15 text-dtms-secondary">Complex</span>',
            'highly_technical': '<span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-dtms-error/10 text-dtms-secondary">Highly Technical</span>',
        },

        // cls + label so row renderers can pick either independently
        reviewStatus: {
            'pending':  { cls: 'bg-dtms-warning/15 text-dtms-secondary', label: 'Pending' },
            'returned': { cls: 'bg-dtms-error/10 text-dtms-secondary',       label: 'Returned' },
            'approved': { cls: 'bg-dtms-success/10 text-dtms-secondary',   label: 'Approved' },
        },

        approveType: {
            'review':          '<span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-dtms-primary/10 text-dtms-primary">Review</span>',
            'validate':        '<span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-dtms-secondary/10 text-dtms-secondary">Validate</span>',
            'approve':         '<span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-dtms-success/10 text-dtms-secondary">Approve</span>',
            'certify':         '<span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-dtms-info/10 text-dtms-secondary">Certify</span>',
            'return_revision': '<span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-dtms-accent/10 text-dtms-secondary">Return Revision</span>',
            'resubmit':        '<span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-dtms-warning/15 text-dtms-secondary">Resubmit</span>',
            // Sentinel: no action taken yet
            '':                '<span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-dtms-warning/15 text-dtms-secondary">Pending</span>',
            'null':            '<span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-dtms-warning/15 text-dtms-secondary">Pending</span>',
        },
        // Helper used by row renderers to resolve approve_type with Pending fallback
        approveTypeBadge: function(val) {
            var map = window.ReportCommon && window.ReportCommon.badges.approveType;
            if (!val || val === 'null') return map[''] || '<span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-dtms-warning/15 text-dtms-secondary">Pending</span>';
            return map[val] || map[''];
        },
    };

    const NA_BADGE      = '<span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-gray-100 text-gray-800">N/A</span>';
    const PENDING_BADGE  = '<span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-dtms-warning/15 text-dtms-secondary">Pending</span>';

    // ── Base filter IDs shared by both report pages ───────────────────────────

    const BASE_FILTER_IDS = [
        'transaction_type_id',
        'classification',
        'date_from',
        'date_to',
        'requested_by',
        'year',
        'period',
        'process_status',
    ];

    // ── Main initialiser ──────────────────────────────────────────────────────

    function init(config) {
        var statusOptions    = config.statusOptions;
        var reportUrl        = config.reportUrl;
        var exportUrl        = config.exportUrl;
        var extraFilters     = config.extraFilters     || [];
        var renderCreatedRow  = config.renderCreatedRow;
        var renderReviewedRow = config.renderReviewedRow;

        var reportTypeSelect   = document.getElementById('report_type');
        var reportStatusSelect = document.getElementById('report_status');
        var generateBtn        = document.getElementById('generateReportBtn');
        var resetBtn           = document.getElementById('resetFiltersBtn');
        var exportBtn          = document.getElementById('exportReportBtn');
        var loadingIndicator   = document.getElementById('loadingIndicator');
        var reportResults      = document.getElementById('reportResults');

        // ── Status dropdown ───────────────────────────────────────────────────

        function updateStatusOptions() {
            var reportType    = reportTypeSelect.value;
            var currentStatus = reportStatusSelect.value;

            reportStatusSelect.innerHTML = '';

            if (reportType && statusOptions[reportType]) {
                statusOptions[reportType].forEach(function (option) {
                    var el        = document.createElement('option');
                    el.value       = option.value;
                    el.textContent = option.label;
                    if (currentStatus === option.value) {
                        el.selected = true;
                    }
                    reportStatusSelect.appendChild(el);
                });
            }
        }

        updateStatusOptions();

        reportTypeSelect.addEventListener('change', function () {
            reportStatusSelect.value = '';
            updateStatusOptions();
        });

        // ── Generate ──────────────────────────────────────────────────────────

        generateBtn.addEventListener('click', function () {
            var reportType   = reportTypeSelect.value;
            var reportStatus = reportStatusSelect.value;

            if (!reportType) {
                alert('Please select Report Type');
                return;
            }

            // Collect all filters
            var filters = {
                report_type:   reportType,
                report_status: reportStatus,
            };

            BASE_FILTER_IDS.concat(extraFilters).forEach(function (id) {
                var el = document.getElementById(id);
                if (el) {
                    filters[id] = el.value;
                }
            });

            // Show loading state
            loadingIndicator.classList.remove('hidden');
            reportResults.classList.add('hidden');

            var queryString = Object.entries(filters)
                .filter(function (_ref) { return _ref[1] !== ''; })
                .map(function (_ref) {
                    return encodeURIComponent(_ref[0]) + '=' + encodeURIComponent(_ref[1]);
                })
                .join('&');

            fetch(reportUrl + '?' + queryString, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept':           'application/json',
                },
            })
            .then(function (response) { return response.json(); })
            .then(function (data) {
                loadingIndicator.classList.add('hidden');
                displayReportResults(data, reportType);
                exportBtn.disabled = false;
            })
            .catch(function (error) {
                console.error('Error fetching report:', error);
                loadingIndicator.classList.add('hidden');
                alert('Error generating report. Please try again.');
            });
        });

        // ── Reset ─────────────────────────────────────────────────────────────

        resetBtn.addEventListener('click', function () {
            document.getElementById('reportFilterForm').reset();
            reportTypeSelect.value = 'created';
            updateStatusOptions();
            reportResults.classList.add('hidden');
            exportBtn.disabled = true;
        });

        // ── Export ────────────────────────────────────────────────────────────

        exportBtn.addEventListener('click', function () {
            var formData    = new FormData(document.getElementById('reportFilterForm'));
            var queryString = new URLSearchParams(formData).toString();
            
            window.location.href = exportUrl + '?' + queryString;
        });

        // ── Display helpers ───────────────────────────────────────────────────

        function displayReportResults(data, reportType) {
            reportResults.classList.remove('hidden');

            document.getElementById('createdTransactionsTable').classList.add('hidden');
            document.getElementById('reviewedTransactionsTable').classList.add('hidden');
            document.getElementById('emptyState').classList.add('hidden');

            if (reportType === 'created') {
                var createdData = data.created_transactions || {};
                updateSummaryCards(createdData.stats || {});
                displayCreatedTransactions(createdData.transactions || []);
            } else if (reportType === 'reviewed') {
                var reviewedData = data.reviewed_transactions || {};
                updateSummaryCards(reviewedData.stats || {});
                displayReviewedTransactions(reviewedData.reviews || []);
            }
        }

        function updateSummaryCards(stats) {
            document.getElementById('summaryCards').innerHTML = `
                <div class="bg-white rounded-lg shadow-md p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-gray-600">Total Records</p>
                            <p class="text-3xl font-bold text-gray-900 mt-2">${stats.total || 0}</p>
                        </div>
                        <div class="bg-dtms-primary/10 rounded-full p-3">
                            <svg class="w-8 h-8 text-dtms-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                            </svg>
                        </div>
                    </div>
                </div>
                <div class="bg-white rounded-lg shadow-md p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-gray-600">Pending</p>
                            <p class="text-3xl font-bold text-dtms-warning mt-2">${stats.pending || 0}</p>
                        </div>
                        <div class="bg-dtms-warning/15 rounded-full p-3">
                            <svg class="w-8 h-8 text-dtms-warning" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                        </div>
                    </div>
                </div>
                <div class="bg-white rounded-lg shadow-md p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-gray-600">Completed</p>
                            <p class="text-3xl font-bold text-dtms-primary mt-2">${stats.completed || 0}</p>
                        </div>
                        <div class="bg-dtms-primary/10 rounded-full p-3">
                            <svg class="w-8 h-8 text-dtms-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                        </div>
                    </div>
                </div>
                <div class="bg-white rounded-lg shadow-md p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-gray-600">Returned</p>
                            <p class="text-3xl font-bold text-dtms-secondary mt-2">${stats.returned || 0}</p>
                        </div>
                        <div class="bg-dtms-accent/10 rounded-full p-3">
                            <svg class="w-8 h-8 text-dtms-secondary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6"></path>
                            </svg>
                        </div>
                    </div>
                </div>
                <div class="bg-white rounded-lg shadow-md p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-gray-600">Cancelled</p>
                            <p class="text-3xl font-bold text-dtms-error mt-2">${stats.cancelled || 0}</p>
                        </div>
                        <div class="bg-dtms-error/10 rounded-full p-3">
                            <svg class="w-8 h-8 text-dtms-error" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                            </svg>
                        </div>
                    </div>
                </div>
            `;

            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
        }

        var PAGE_SIZE = 10;

        // ── Generic paginator ─────────────────────────────────────────────────

        function renderPagination(containerId, infoId, controlsId, currentPage, totalItems, onPageChange) {
            var totalPages  = Math.ceil(totalItems / PAGE_SIZE);
            var paginationEl = document.getElementById(containerId);
            var infoEl       = document.getElementById(infoId);
            var controlsEl   = document.getElementById(controlsId);

            if (totalPages <= 1) {
                paginationEl.classList.add('hidden');
                return;
            }

            var start = (currentPage - 1) * PAGE_SIZE + 1;
            var end   = Math.min(currentPage * PAGE_SIZE, totalItems);
            infoEl.textContent = 'Showing ' + start + '\u2013' + end + ' of ' + totalItems + ' records';

            // Build page buttons (show at most 5 page numbers around current)
            var buttons = '';
            var btnBase = 'inline-flex min-h-9 items-center justify-center rounded-lg px-3 py-1 text-sm font-medium border ';
            var btnActive  = btnBase + 'bg-dtms-primary text-white border-dtms-primary';
            var btnInactive = btnBase + 'bg-white text-gray-700 border-gray-300 hover:bg-gray-50';
            var btnDisabled = btnBase + 'bg-white text-gray-300 border-gray-200 cursor-not-allowed';

            // Prev
            buttons += '<button class="' + (currentPage === 1 ? btnDisabled : btnInactive) + '" data-page="' + (currentPage - 1) + '" ' + (currentPage === 1 ? 'disabled' : '') + '>&lsaquo;</button>';

            var rangeStart = Math.max(1, currentPage - 2);
            var rangeEnd   = Math.min(totalPages, currentPage + 2);

            if (rangeStart > 1) {
                buttons += '<button class="' + btnInactive + '" data-page="1">1</button>';
                if (rangeStart > 2) buttons += '<span class="px-2 py-1 text-gray-500 text-sm">&hellip;</span>';
            }
            for (var p = rangeStart; p <= rangeEnd; p++) {
                buttons += '<button class="' + (p === currentPage ? btnActive : btnInactive) + '" data-page="' + p + '">' + p + '</button>';
            }
            if (rangeEnd < totalPages) {
                if (rangeEnd < totalPages - 1) buttons += '<span class="px-2 py-1 text-gray-500 text-sm">&hellip;</span>';
                buttons += '<button class="' + btnInactive + '" data-page="' + totalPages + '">' + totalPages + '</button>';
            }

            // Next
            buttons += '<button class="' + (currentPage === totalPages ? btnDisabled : btnInactive) + '" data-page="' + (currentPage + 1) + '" ' + (currentPage === totalPages ? 'disabled' : '') + '>&rsaquo;</button>';

            controlsEl.innerHTML = buttons;
            paginationEl.classList.remove('hidden');

            controlsEl.querySelectorAll('button:not([disabled])').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    onPageChange(parseInt(this.dataset.page));
                });
            });
        }

        function displayCreatedTransactions(transactions) {
            if (!transactions || transactions.length === 0) {
                document.getElementById('emptyState').classList.remove('hidden');
                return;
            }

            var table = document.getElementById('createdTransactionsTable');
            var tbody = document.getElementById('createdTransactionsBody');
            document.getElementById('createdCount').textContent = transactions.length + ' transaction(s)';

            function renderPage(page) {
                var start  = (page - 1) * PAGE_SIZE;
                var slice  = transactions.slice(start, start + PAGE_SIZE);
                tbody.innerHTML = slice.map(function (tx) { return renderCreatedRow(tx); }).join('');
                renderPagination(
                    'createdPagination', 'createdPaginationInfo', 'createdPaginationControls',
                    page, transactions.length, renderPage
                );
            }

            renderPage(1);
            table.classList.remove('hidden');
        }

        function displayReviewedTransactions(reviews) {
            if (!reviews || reviews.length === 0) {
                document.getElementById('emptyState').classList.remove('hidden');
                return;
            }

            var table = document.getElementById('reviewedTransactionsTable');
            var tbody = document.getElementById('reviewedTransactionsBody');
            document.getElementById('reviewedCount').textContent = reviews.length + ' review(s)';

            function renderPage(page) {
                var start = (page - 1) * PAGE_SIZE;
                var slice = reviews.slice(start, start + PAGE_SIZE);
                tbody.innerHTML = slice.map(function (review) { return renderReviewedRow(review); }).join('');
                renderPagination(
                    'reviewedPagination', 'reviewedPaginationInfo', 'reviewedPaginationControls',
                    page, reviews.length, renderPage
                );
            }

            renderPage(1);
            table.classList.remove('hidden');
        }
    }

    // ── Public API ────────────────────────────────────────────────────────────

    return { init: init, badges: badges, NA_BADGE: NA_BADGE, PENDING_BADGE: PENDING_BADGE };

})();

@extends('layouts.app')

@section('content')
<div class="mx-auto px-4 sm:px-6 lg:px-8 py-8">
    {{-- Page Header --}}
    <div class="mb-8">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Generate Reports</h1>
                <p class="mt-2 text-sm text-gray-600">
                    Filter and generate transaction reports dynamically
                </p>
            </div>
            <div class="bg-green-100 border border-green-200 rounded-lg px-4 py-2">
                <p class="text-sm font-medium text-green-800">
                    <i data-lucide="globe" class="w-4 h-4 inline mr-1"></i>
                    Global View
                </p>
                <p class="text-xs text-green-600 mt-1">
                    Showing all transactions across all departments
                </p>
            </div>
        </div>
    </div>

    {{-- Filters Section --}}
    <div class="bg-white rounded-lg shadow-md p-6 mb-6">
        <h2 class="text-xl font-semibold text-gray-900 mb-4">Report Filters</h2>
        <form id="reportFilterForm" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            {{-- Report Type Filter --}}
            <div>
                <label for="report_type" class="block text-sm font-medium text-gray-700 mb-1">Report Type <span class="text-red-500">*</span></label>
                <select name="report_type" id="report_type" class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500" required>
                    <option value="">Select Report Type</option>
                    <option value="created" {{ request('report_type') == 'created' || !request('report_type') ? 'selected' : '' }}>Created Transactions</option>
                    <option value="reviewed" {{ request('report_type') == 'reviewed' ? 'selected' : '' }}>Reviewed Transactions</option>
                </select>
            </div>

            {{-- Report Status Filter (dynamic based on report type) --}}
            <div>
                <label for="report_status" class="block text-sm font-medium text-gray-700 mb-1">Document Status</label>
                <select name="report_status" id="report_status" class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    <option value="">All</option>
                    {{-- Options will be populated by JavaScript based on report_type --}}
                </select>
            </div>

            {{-- Transaction Type Filter --}}
            <div>
                <label for="transaction_type_id" class="block text-sm font-medium text-gray-700 mb-1">Transaction Type</label>
                <select name="transaction_type_id" id="transaction_type_id" class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    <option value="">All Types</option>
                    @foreach($transactionTypes as $type)
                        <option value="{{ $type->id }}" {{ request('transaction_type_id') == $type->id ? 'selected' : '' }}>
                            {{ $type->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- Classification Filter --}}
            <div>
                <label for="classification" class="block text-sm font-medium text-gray-700 mb-1">Classification</label>
                <select name="classification" id="classification" class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    <option value="">All Classifications</option>
                    <option value="simple" {{ request('classification') == 'simple' ? 'selected' : '' }}>Simple</option>
                    <option value="complex" {{ request('classification') == 'complex' ? 'selected' : '' }}>Complex</option>
                    <option value="highly_technical" {{ request('classification') == 'highly_technical' ? 'selected' : '' }}>Highly Technical</option>
                </select>
            </div>

            {{-- Origin Department Filter (Where transaction was created) --}}
            <div>
                <label for="origin_department_id" class="block text-sm font-medium text-gray-700 mb-1">Origin Department</label>
                <select name="origin_department_id" id="origin_department_id" class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    <option value="">All Departments</option>
                    @foreach($departments as $department)
                        <option value="{{ $department->id }}" {{ request('origin_department_id') == $department->id ? 'selected' : '' }}>
                            {{ $department->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- Reviewer Department Filter (Which department reviewed) --}}
            <div>
                <label for="reviewer_department_id" class="block text-sm font-medium text-gray-700 mb-1">Reviewer Department</label>
                <select name="reviewer_department_id" id="reviewer_department_id" class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    <option value="">All Departments</option>
                    @foreach($departments as $department)
                        <option value="{{ $department->id }}" {{ request('reviewer_department_id') == $department->id ? 'selected' : '' }}>
                            {{ $department->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- Date From Filter --}}
            <div>
                <label for="date_from" class="block text-sm font-medium text-gray-700 mb-1">Date From</label>
                <input type="date" name="date_from" id="date_from" value="{{ request('date_from') }}" class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
            </div>

            {{-- Date To Filter --}}
            <div>
                <label for="date_to" class="block text-sm font-medium text-gray-700 mb-1">Date To</label>
                <input type="date" name="date_to" id="date_to" value="{{ request('date_to') }}" class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
            </div>

            {{-- Requested By Filter --}}
            <div>
                <label for="requested_by" class="block text-sm font-medium text-gray-700 mb-1">Requested By</label>
                <select name="requested_by" id="requested_by" class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    <option value="">All Requesters</option>
                    @foreach($requesters as $group)
                        <optgroup label="{{ $group['label'] }}">
                            @foreach($group['options'] as $requester)
                                <option value="{{ $requester['type'] }}_{{ $requester['id'] }}"
                                    {{ request('requested_by') == $requester['type'] . '_' . $requester['id'] ? 'selected' : '' }}>
                                    {{ $requester['name'] }}
                                </option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
            </div>

            {{-- Year Filter --}}
            <div>
                <label for="year" class="block text-sm font-medium text-gray-700 mb-1">Year</label>
                <select name="year" id="year" class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    <option value="">All Years</option>
                    @foreach($availableYears as $year)
                        <option value="{{ $year }}" {{ request('year') == $year ? 'selected' : '' }}>
                            {{ $year }}
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- Period Filter --}}
            <div>
                <label for="period" class="block text-sm font-medium text-gray-700 mb-1">Period</label>
                <select name="period" id="period" class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    <option value="">Whole Year</option>
                    <option value="q1" {{ request('period') == 'q1' ? 'selected' : '' }}>Q1 (January - March)</option>
                    <option value="q2" {{ request('period') == 'q2' ? 'selected' : '' }}>Q2 (April - June)</option>
                    <option value="q3" {{ request('period') == 'q3' ? 'selected' : '' }}>Q3 (July - September)</option>
                    <option value="q4" {{ request('period') == 'q4' ? 'selected' : '' }}>Q4 (October - December)</option>
                </select>
            </div>

            {{-- Process Status Filter --}}
            <div>
                <label for="process_status" class="block text-sm font-medium text-gray-700 mb-1">Process Status</label>
                <select name="process_status" id="process_status" class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    <option value="">All Status</option>
                    <option value="on_time" {{ request('process_status') == 'on_time' ? 'selected' : '' }}>On Time</option>
                    <option value="beyond_process" {{ request('process_status') == 'beyond_process' ? 'selected' : '' }}>Beyond Process</option>
                    <option value="overdue" {{ request('process_status') == 'overdue' ? 'selected' : '' }}>Overdue</option>
                </select>
            </div>

            {{-- Action Buttons --}}
            <div class="md:col-span-2 lg:col-span-3 flex gap-2">
                <button type="button" id="generateReportBtn" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-md transition duration-150 font-medium">
                    <i data-lucide="filter" class="w-4 h-4 inline mr-1"></i>
                    Generate Report
                </button>
                <button type="button" id="resetFiltersBtn" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-md transition duration-150">
                    <i data-lucide="x-circle" class="w-4 h-4 inline mr-1"></i>
                    Reset Filters
                </button>
                <button type="button" id="exportReportBtn" class="bg-green-600 hover:bg-green-700 text-white px-6 py-2 rounded-md transition duration-150 ml-auto" disabled>
                    <i data-lucide="download" class="w-4 h-4 inline mr-1"></i>
                    Export to PDF
                </button>
            </div>
        </form>
    </div>

    {{-- Loading Indicator --}}
    <div id="loadingIndicator" class="hidden bg-white rounded-lg shadow-md p-8 mb-6">
        <div class="flex flex-col items-center justify-center">
            <div class="animate-spin rounded-full h-12 w-12 border-b-2 border-blue-600"></div>
            <p class="mt-4 text-gray-600">Loading report data...</p>
        </div>
    </div>

    {{-- Report Results Container (Hidden by default) --}}
    <div id="reportResults" class="hidden">
        {{-- Summary Cards --}}
        <div id="summaryCards" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            {{-- Will be populated dynamically --}}
        </div>

        {{-- Created Transactions Table (for cancelled transactions) --}}
        <div id="createdTransactionsTable" class="bg-white rounded-lg shadow-md p-6 mb-8 hidden">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-xl font-semibold text-gray-900">Created Transactions</h2>
                <span class="text-sm text-gray-600" id="createdCount">0 transactions</span>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Document Tracking Number</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Type</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Classification</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Origin Department</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Offices Involved</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Created By</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Reviewer</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Reviewer Department</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Process Status</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Overall Process Time</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Created At</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Updated At</th>
                        </tr>
                    </thead>
                    <tbody id="createdTransactionsBody" class="bg-white divide-y divide-gray-200">
                        {{-- Will be populated dynamically --}}
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Reviewed Transactions Table (for pending, returned, approved) --}}
        <div id="reviewedTransactionsTable" class="bg-white rounded-lg shadow-md p-6 mb-8 hidden">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-xl font-semibold text-gray-900">Reviewed Transactions</h2>
                <span class="text-sm text-gray-600" id="reviewedCount">0 reviews</span>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Review ID</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Document Tracking Number</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Type</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Classification</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Reviewer</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Reviewer Department</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Origin Department</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Offices Involved</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Document Status</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Approve Type</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Process Status</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Overall Process Time</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Requested By</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Created At</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Reviewed At</th>
                        </tr>
                    </thead>
                    <tbody id="reviewedTransactionsBody" class="bg-white divide-y divide-gray-200">
                        {{-- Will be populated dynamically --}}
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Empty State --}}
        <div id="emptyState" class="hidden bg-white rounded-lg shadow-md p-12 text-center">
            <div class="flex flex-col items-center">
                <svg class="w-16 h-16 text-gray-400 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                </svg>
                <h3 class="text-lg font-medium text-gray-900 mb-2">No Results Found</h3>
                <p class="text-gray-500">No transactions match your filter criteria. Try adjusting your filters.</p>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const reportTypeSelect = document.getElementById('report_type');
    const reportStatusSelect = document.getElementById('report_status');
    const generateBtn = document.getElementById('generateReportBtn');
    const resetBtn = document.getElementById('resetFiltersBtn');
    const exportBtn = document.getElementById('exportReportBtn');
    const loadingIndicator = document.getElementById('loadingIndicator');
    const reportResults = document.getElementById('reportResults');

    // Status options for different report types
    const statusOptions = {
        created: [
            { value: '', label: 'All' },
            { value: 'draft', label: 'Draft' },
            { value: 'in_progress', label: 'In Progress' },
            { value: 'completed', label: 'Completed' },
            { value: 'cancelled', label: 'Cancelled' },
            { value: 'overdue', label: 'Overdue' }
        ],
        reviewed: [
            { value: '', label: 'All' },
            { value: 'pending', label: 'Pending' },
            { value: 'returned', label: 'Returned' },
            { value: 'approved', label: 'Approved' },
            { value: 'cancelled', label: 'Cancelled' }
        ]
    };

    // Update status dropdown based on report type
    function updateStatusOptions() {
        const reportType = reportTypeSelect.value;
        const currentStatus = reportStatusSelect.value;

        reportStatusSelect.innerHTML = '';

        if (reportType && statusOptions[reportType]) {
            statusOptions[reportType].forEach(option => {
                const optionElement = document.createElement('option');
                optionElement.value = option.value;
                optionElement.textContent = option.label;
                if (currentStatus === option.value) {
                    optionElement.selected = true;
                }
                reportStatusSelect.appendChild(optionElement);
            });
        }
    }

    // Initialize status options on page load
    updateStatusOptions();

    // Update status options when report type changes
    reportTypeSelect.addEventListener('change', function() {
        reportStatusSelect.value = '';
        updateStatusOptions();
    });

    // Generate report
    generateBtn.addEventListener('click', function() {
        const reportType = reportTypeSelect.value;
        const reportStatus = reportStatusSelect.value;

        if (!reportType) {
            alert('Please select Report Type');
            return;
        }

        // Get all filter values
        const filters = {
            report_type: reportType,
            report_status: reportStatus,
            transaction_type_id: document.getElementById('transaction_type_id').value,
            classification: document.getElementById('classification').value,
            origin_department_id: document.getElementById('origin_department_id').value,
            reviewer_department_id: document.getElementById('reviewer_department_id').value,
            date_from: document.getElementById('date_from').value,
            date_to: document.getElementById('date_to').value,
            requested_by: document.getElementById('requested_by').value,
            year: document.getElementById('year').value,
            period: document.getElementById('period').value,
            process_status: document.getElementById('process_status').value
        };

        // Show loading
        loadingIndicator.classList.remove('hidden');
        reportResults.classList.add('hidden');

        // Build query string
        const queryString = Object.entries(filters)
            .filter(([key, value]) => value !== '')
            .map(([key, value]) => `${encodeURIComponent(key)}=${encodeURIComponent(value)}`)
            .join('&');

        // Debug: Log the filters being sent
        console.log('Filters being sent:', filters);
        console.log('Query string:', queryString);

        // Fetch report data
        fetch(`{{ route('reports.index') }}?${queryString}`, {
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        })
        .then(response => {
            console.log('Response status:', response.status);
            return response.json();
        })
        .then(data => {
            loadingIndicator.classList.add('hidden');
            console.log('Report data received:', data);
            console.log('Report type:', reportType);
            
            // Debug: Check the actual data structure
            if (reportType === 'reviewed') {
                console.log('Reviewed transactions data:', data.reviewed_transactions);
                console.log('Stats:', data.reviewed_transactions?.stats);
                console.log('Reviews count:', data.reviewed_transactions?.reviews?.length);
            }
            
            displayReportResults(data, reportType);
            exportBtn.disabled = false;
        })
        .catch(error => {
            console.error('Error fetching report:', error);
            loadingIndicator.classList.add('hidden');
            alert('Error generating report. Please try again.');
        });
    });

    // Reset filters
    resetBtn.addEventListener('click', function() {
        document.getElementById('reportFilterForm').reset();
        reportTypeSelect.value = 'created';
        updateStatusOptions();
        reportResults.classList.add('hidden');
        exportBtn.disabled = true;
    });

    // Export report
    exportBtn.addEventListener('click', function() {
        const form = document.getElementById('reportFilterForm');
        const formData = new FormData(form);
        const queryString = new URLSearchParams(formData).toString();
        window.location.href = `{{ route('reports.export') }}?${queryString}`;
    });

    // Display report results
    function displayReportResults(data, reportType) {
        reportResults.classList.remove('hidden');

        // Hide all tables first
        document.getElementById('createdTransactionsTable').classList.add('hidden');
        document.getElementById('reviewedTransactionsTable').classList.add('hidden');
        document.getElementById('emptyState').classList.add('hidden');

        // Access the correct nested data based on report type
        if (reportType === 'created') {
            const createdData = data.created_transactions || {};
            updateSummaryCards(createdData.stats || {});
            displayCreatedTransactions(createdData.transactions || []);
        } else if (reportType === 'reviewed') {
            const reviewedData = data.reviewed_transactions || {};
            updateSummaryCards(reviewedData.stats || {});
            displayReviewedTransactions(reviewedData.reviews || []);
        }
    }

    // Update summary cards
    function updateSummaryCards(stats) {
        const summaryCards = document.getElementById('summaryCards');

        summaryCards.innerHTML = `
            <div class="bg-white rounded-lg shadow-md p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-600">Total Records</p>
                        <p class="text-3xl font-bold text-gray-900 mt-2">${stats.total || 0}</p>
                    </div>
                    <div class="bg-blue-100 rounded-full p-3">
                        <svg class="w-8 h-8 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                        </svg>
                    </div>
                </div>
            </div>
            <div class="bg-white rounded-lg shadow-md p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-600">On Time</p>
                        <p class="text-3xl font-bold text-green-600 mt-2">${stats.on_time || 0}</p>
                    </div>
                    <div class="bg-green-100 rounded-full p-3">
                        <svg class="w-8 h-8 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                        </svg>
                    </div>
                </div>
            </div>
            <div class="bg-white rounded-lg shadow-md p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-600">Beyond Process</p>
                        <p class="text-3xl font-bold text-yellow-600 mt-2">${stats.beyond_process || 0}</p>
                    </div>
                    <div class="bg-yellow-100 rounded-full p-3">
                        <svg class="w-8 h-8 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                </div>
            </div>
            <div class="bg-white rounded-lg shadow-md p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-600">Overdue</p>
                        <p class="text-3xl font-bold text-red-600 mt-2">${stats.overdue || 0}</p>
                    </div>
                    <div class="bg-red-100 rounded-full p-3">
                        <svg class="w-8 h-8 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </div>
                </div>
            </div>
        `;

        // Re-initialize lucide icons
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
    }

    // Display created transactions
    function displayCreatedTransactions(transactions) {
        if (!transactions || transactions.length === 0) {
            document.getElementById('emptyState').classList.remove('hidden');
            return;
        }

        const table = document.getElementById('createdTransactionsTable');
        const tbody = document.getElementById('createdTransactionsBody');

        document.getElementById('createdCount').textContent = `${transactions.length} transaction(s)`;

        const statusBadges = {
            draft: 'bg-gray-100 text-gray-800',
            in_progress: 'bg-blue-100 text-blue-800',
            completed: 'bg-green-100 text-green-800',
            cancelled: 'bg-red-100 text-red-800',
            overdue: 'bg-red-100 text-red-800'
        };

        const statusLabels = {
            draft: 'Draft',
            in_progress: 'In Progress',
            completed: 'Completed',
            cancelled: 'Cancelled',
            overdue: 'Overdue'
        };

        tbody.innerHTML = transactions.map(tx => {
            const badgeClass = statusBadges[tx.status] || 'bg-gray-100 text-gray-800';
            const statusLabel = statusLabels[tx.status] || tx.status;
            const officesInvolved = tx.offices_involved && tx.offices_involved.length > 0
                ? tx.offices_involved.join(', ')
                : 'N/A';

            const processStatusBadge = {
                'on_time': '<span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">On Time</span>',
                'beyond_process': '<span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-yellow-100 text-yellow-800">Beyond Process</span>',
                'overdue': '<span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800">Overdue</span>'
            };

            const classificationBadges = {
                'simple': '<span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-blue-100 text-blue-800">Simple</span>',
                'complex': '<span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-purple-100 text-purple-800">Complex</span>',
                'highly_technical': '<span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800">Highly Technical</span>'
            };

            return `
                <tr class="hover:bg-gray-50">
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">${tx.id}</td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-blue-600">${tx.transaction_code}</td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">${tx.type || 'N/A'}</td>
                    <td class="px-6 py-4 whitespace-nowrap">${classificationBadges[tx.classification] || '<span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-gray-100 text-gray-800">N/A</span>'}</td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">${tx.origin_department || tx.department || 'N/A'}</td>
                    <td class="px-6 py-4 text-sm text-gray-900">
                        <div class="max-w-xs truncate" title="${officesInvolved}">${officesInvolved}</div>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">${tx.created_by || 'N/A'}</td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">${tx.reviewer || 'N/A'}</td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">${tx.reviewer_department || 'N/A'}</td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full ${badgeClass}">
                            ${statusLabel}
                        </span>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        ${processStatusBadge[tx.process_status] || '<span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-gray-100 text-gray-800">N/A</span>'}
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                        <span class="font-semibold">${tx.processing_time || 'N/A'}</span>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">${tx.created_at || 'N/A'}</td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">${tx.updated_at || 'N/A'}</td>
                </tr>
            `;
        }).join('');

        table.classList.remove('hidden');
    }

    // Display reviewed transactions
    function displayReviewedTransactions(reviews) {
        if (!reviews || reviews.length === 0) {
            document.getElementById('emptyState').classList.remove('hidden');
            return;
        }

        const table = document.getElementById('reviewedTransactionsTable');
        const tbody = document.getElementById('reviewedTransactionsBody');

        document.getElementById('reviewedCount').textContent = `${reviews.length} review(s)`;

        const statusBadgeClasses = {
            pending: 'bg-yellow-100 text-yellow-800',
            returned: 'bg-red-100 text-red-800',
            approved: 'bg-green-100 text-green-800'
        };

        const processStatusBadge = {
            'on_time': '<span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">On Time</span>',
            'beyond_process': '<span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-yellow-100 text-yellow-800">Beyond Process</span>',
            'overdue': '<span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800">Overdue</span>'
        };

        const classificationBadges = {
            'simple': '<span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-blue-100 text-blue-800">Simple</span>',
            'complex': '<span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-purple-100 text-purple-800">Complex</span>',
            'highly_technical': '<span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800">Highly Technical</span>'
        };

        const approveTypeBadges = {
            'review': '<span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-blue-100 text-blue-800">Review</span>',
            'validate': '<span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-purple-100 text-purple-800">Validate</span>',
            'approve': '<span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">Approve</span>',
            'certify': '<span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-teal-100 text-teal-800">Certify</span>',
            'return_revision': '<span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-orange-100 text-orange-800">Return Revision</span>',
            'resubmit': '<span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-yellow-100 text-yellow-800">Resubmit</span>'
        };

        const returnReasonBadges = {
            'incomplete_documents': '<span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-orange-100 text-orange-800">Incomplete Docs</span>',
            'incorrect_information': '<span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800">Incorrect Info</span>',
            'missing_signatures': '<span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-yellow-100 text-yellow-800">Missing Signatures</span>',
            'compliance_issues': '<span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-purple-100 text-purple-800">Compliance Issues</span>',
            'budget_concerns': '<span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-pink-100 text-pink-800">Budget Concerns</span>',
            'policy_violation': '<span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800">Policy Violation</span>',
            'technical_errors': '<span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-indigo-100 text-indigo-800">Technical Errors</span>',
            'other': '<span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-gray-100 text-gray-800">Other</span>'
        };

        tbody.innerHTML = reviews.map(review => {
            const officesInvolved = review.offices_involved && review.offices_involved.length > 0
                ? review.offices_involved.join(', ')
                : 'N/A';

            return `
                <tr class="hover:bg-gray-50">
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">${review.id}</td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-blue-600">${review.transaction_code}</td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">${review.type || 'N/A'}</td>
                    <td class="px-6 py-4 whitespace-nowrap">${classificationBadges[review.classification] || '<span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-gray-100 text-gray-800">N/A</span>'}</td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">${review.reviewer || 'N/A'}</td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">${review.reviewer_department || 'N/A'}</td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">${review.origin_department || 'N/A'}</td>
                    <td class="px-6 py-4 text-sm text-gray-900">
                        <div class="max-w-xs truncate" title="${officesInvolved}">${officesInvolved}</div>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full ${statusBadgeClasses[review.status] || 'bg-gray-100 text-gray-800'}">
                            ${review.status_label || review.status}
                        </span>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">${approveTypeBadges[review.approve_type] || '<span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-gray-100 text-gray-800">N/A</span>'}</td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        ${processStatusBadge[review.process_status] || '<span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-gray-100 text-gray-800">N/A</span>'}
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                        <span class="font-semibold">${review.processing_time || 'N/A'}</span>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">${review.requested_by || 'N/A'}</td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">${review.created_at || 'N/A'}</td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">${review.reviewed_at || 'N/A'}</td>
                </tr>
            `;
        }).join('');

        table.classList.remove('hidden');
    }
});
</script>
@endpush
@endsection

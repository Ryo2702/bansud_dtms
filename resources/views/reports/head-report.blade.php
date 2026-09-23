@extends('layouts.app')

@section('content')
    <div class="mx-auto w-full max-w-screen-2xl px-4 py-6 sm:px-6 lg:px-8">
        {{-- Page Header --}}
        <div class="mb-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-3xl font-bold text-gray-900">Generate Reports</h1>
                    <p class="mt-2 text-sm text-gray-600">
                        Filter and generate transaction reports for your department
                    </p>
                </div>
                <div class="bg-blue-100 border border-blue-200 rounded-lg px-4 py-2">
                    <p class="text-sm font-medium text-blue-800">
                        <i data-lucide="building" class="w-4 h-4 inline mr-1"></i>
                        Department View
                    </p>
                    <p class="text-xs text-blue-600 mt-1">
                        Showing transactions from your department only
                    </p>
                </div>
            </div>
        </div>

        {{-- Filters Section --}}
        <div class="bg-white rounded-lg shadow-md p-6 mb-6">
            <h2 class="text-xl font-semibold text-gray-900 mb-4">Report Filters</h2>
            <form id="reportFilterForm" class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
                <input type="hidden" name="is_head_report" value="1">
                {{-- Report Type Filter --}}
                <div>
                    <label for="report_type" class="block text-sm font-medium text-gray-700 mb-1">Report Type <span
                            class="text-red-500">*</span></label>
                    <select name="report_type" id="report_type"
                        class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                        required>
                        <option value="">Select Report Type</option>
                        <option value="created"
                            {{ request('report_type') == 'created' || !request('report_type') ? 'selected' : '' }}>Created
                            Transactions</option>
                        <option value="reviewed" {{ request('report_type') == 'reviewed' ? 'selected' : '' }}>Reviewed
                            Transactions</option>
                    </select>
                </div>

                {{-- Report Status Filter (dynamic based on report type) --}}
                <div>
                    <label for="report_status" class="block text-sm font-medium text-gray-700 mb-1">Report Status</label>
                    <select name="report_status" id="report_status"
                        class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        <option value="">All</option>
                        {{-- Options will be populated by JavaScript based on report_type --}}
                    </select>
                </div>

                {{-- Transaction Type Filter --}}
                <div>
                    <label for="transaction_type_id" class="block text-sm font-medium text-gray-700 mb-1">Transaction
                        Type</label>
                    <select name="transaction_type_id" id="transaction_type_id"
                        class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        <option value="">All Types</option>
                        @foreach ($transactionTypes as $type)
                            <option value="{{ $type->id }}"
                                {{ request('transaction_type_id') == $type->id ? 'selected' : '' }}>
                                {{ $type->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Classification Filter --}}
                <div>
                    <label for="classification" class="block text-sm font-medium text-gray-700 mb-1">Classification</label>
                    <select name="classification" id="classification"
                        class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        <option value="">All Classifications</option>
                        <option value="simple" {{ request('classification') == 'simple' ? 'selected' : '' }}>Simple</option>
                        <option value="complex" {{ request('classification') == 'complex' ? 'selected' : '' }}>Complex
                        </option>
                        <option value="highly_technical"
                            {{ request('classification') == 'highly_technical' ? 'selected' : '' }}>Highly Technical
                        </option>
                    </select>
                </div>

                {{-- Date From Filter --}}
                <div>
                    <label for="date_from" class="block text-sm font-medium text-gray-700 mb-1">Date From</label>
                    <input type="date" name="date_from" id="date_from" value="{{ request('date_from') }}"
                        class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                </div>

                {{-- Date To Filter --}}
                <div>
                    <label for="date_to" class="block text-sm font-medium text-gray-700 mb-1">Date To</label>
                    <input type="date" name="date_to" id="date_to" value="{{ request('date_to') }}"
                        class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                </div>

                {{-- Requested By Filter --}}
                <div>
                    <label for="requested_by" class="block text-sm font-medium text-gray-700 mb-1">Requested By</label>
                    <select name="requested_by" id="requested_by"
                        class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        <option value="">All Requesters</option>
                        @foreach ($requesters as $group)
                            <optgroup label="{{ $group['label'] }}">
                                @foreach ($group['options'] as $requester)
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
                    <select name="year" id="year"
                        class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        <option value="">All Years</option>
                        @foreach ($availableYears as $year)
                            <option value="{{ $year }}" {{ request('year') == $year ? 'selected' : '' }}>
                                {{ $year }}
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Period Filter --}}
                <div>
                    <label for="period" class="block text-sm font-medium text-gray-700 mb-1">Period</label>
                    <select name="period" id="period"
                        class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        <option value="">Whole Year</option>
                        <option value="q1" {{ request('period') == 'q1' ? 'selected' : '' }}>Q1 (January - March)
                        </option>
                        <option value="q2" {{ request('period') == 'q2' ? 'selected' : '' }}>Q2 (April - June)</option>
                        <option value="q3" {{ request('period') == 'q3' ? 'selected' : '' }}>Q3 (July - September)
                        </option>
                        <option value="q4" {{ request('period') == 'q4' ? 'selected' : '' }}>Q4 (October - December)
                        </option>
                    </select>
                </div>

                {{-- Process Status Filter --}}
                <div>
                    <label for="process_status" class="block text-sm font-medium text-gray-700 mb-1">Process Status</label>
                    <select name="process_status" id="process_status"
                        class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        <option value="">All Status</option>
                        <option value="on_time" {{ request('process_status') == 'on_time' ? 'selected' : '' }}>On Time
                        </option>
                        <option value="beyond_process"
                            {{ request('process_status') == 'beyond_process' ? 'selected' : '' }}>Beyond Process</option>
                        <option value="overdue" {{ request('process_status') == 'overdue' ? 'selected' : '' }}>Overdue
                        </option>
                    </select>
                </div>

                {{-- Action Buttons --}}
                <div class="md:col-span-2 lg:col-span-3 flex gap-2">
                    <button type="button" id="generateReportBtn"
                        class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-md transition duration-150 font-medium">
                        <i data-lucide="filter" class="w-4 h-4 inline mr-1"></i>
                        Generate Report
                    </button>
                    <button type="button" id="resetFiltersBtn"
                        class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-md transition duration-150">
                        <i data-lucide="x-circle" class="w-4 h-4 inline mr-1"></i>
                        Reset Filters
                    </button>
                    <button type="button" id="exportReportBtn"
                        class="bg-green-600 hover:bg-green-700 text-white px-6 py-2 rounded-md transition duration-150 ml-auto"
                        disabled>
                        <i data-lucide="download" class="w-4 h-4 inline mr-1"></i>
                        Export to PDF
                    </button>
                </div>
            </form>
        </div>

        @include('reports.partials._report_partials', ['adminView' => false])
    </div>

    @push('scripts')
        @vite('resources/js/report-common.js')
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                var B = ReportCommon.badges;
                var NA = ReportCommon.NA_BADGE;
                var PENDING = ReportCommon.PENDING_BADGE;

                // Head-specific status badges for created transactions
                var createdStatusBadges = {
                    completed: 'bg-green-100 text-green-800',
                    returned: 'bg-orange-100 text-orange-800',
                    returned_to_origin: 'bg-orange-100 text-orange-800',
                    cancelled: 'bg-red-100 text-red-800',
                    pending: 'bg-yellow-100 text-yellow-800',
                    in_progress: 'bg-blue-100 text-blue-800',
                };
                var createdStatusLabels = {
                    completed: 'Completed',
                    returned: 'Returned',
                    cancelled: 'Cancelled',
                    pending: 'Pending',
                    in_progress: 'In Progress',
                    returned_to_origin: 'Returned to Origin',
                };

                ReportCommon.init({
                    statusOptions: {
                        created: [{
                                value: '',
                                label: 'All'
                            },
                            {
                                value: 'completed',
                                label: 'Completed'
                            },
                            {
                                value: 'returned',
                                label: 'Returned'
                            },
                            {
                                value: 'cancelled',
                                label: 'Cancelled'
                            },
                            {
                                value: 'returned_to_origin',
                                label: 'Returned to Origin'
                            },
                        ],
                        reviewed: [{
                                value: '',
                                label: 'All'
                            },
                            {
                                value: 'pending',
                                label: 'In Progress'
                            },
                            {
                                value: 'returned',
                                label: 'Returned'
                            },
                            {
                                value: 'approved',
                                label: 'Approved'
                            },
                        ],
                    },
                    reportUrl: '{{ route('reports.headReport') }}',
                    exportUrl: '{{ route('reports.export') }}',

                    renderCreatedRow: function(tx) {
                        var badgeClass = createdStatusBadges[tx.status] || 'bg-gray-100 text-gray-800';
                        var statusLabel = createdStatusLabels[tx.status] || tx.status;
                        var offices = tx.offices_involved && tx.offices_involved.length > 0 ?
                            tx.offices_involved.join(', ') : 'N/A';
                        return `
                    <tr class="hover:bg-gray-50">
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">${tx.id}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-blue-600">${tx.transaction_code}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">${tx.type || 'N/A'}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">${tx.department || 'N/A'}</td>
                        <td class="px-6 py-4 text-sm text-gray-900">
                            <div class="max-w-xs truncate" title="${offices}">${offices}</div>
                        </td>
                        <td cTransaction Typelass="px-6 py-4 whitespace-nowrap text-sm text-gray-900">${tx.created_by || 'N/A'}</td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full ${badgeClass}">${statusLabel}</span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">${B.processStatus[tx.process_status] || PENDING}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                            <span class="font-semibold">${tx.processing_time || 'N/A'}</span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">${tx.created_at || 'N/A'}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">${tx.updated_at || 'N/A'}</td>
                    </tr>
                `;
                    },

                    renderReviewedRow: function(review) {
                        var rs = B.reviewStatus[review.status] || {
                            cls: 'bg-gray-100 text-gray-800',
                            label: review.status
                        };
                        var offices = review.offices_involved && review.offices_involved.length > 0 ?
                            review.offices_involved.join(', ') : 'N/A';
                        return `
                    <tr class="hover:bg-gray-50">
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">${review.id}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-blue-600">${review.transaction_code}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">${review.type || 'N/A'}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">${review.reviewer || 'N/A'}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">${review.department || 'N/A'}</td>
                        <td class="px-6 py-4 text-sm text-gray-900">
                            <div class="max-w-xs truncate" title="${offices}">${offices}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full ${rs.cls}">
                                ${review.status_label || rs.label}
                            </span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">${B.processStatus[review.process_status] || NA}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                            <span class="font-semibold">${review.processing_time || 'N/A'}</span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">${review.requested_by || 'N/A'}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">${review.created_at || 'N/A'}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">${review.reviewed_at || 'N/A'}</td>
                    </tr>
                `;
                    },
                });
            });
        </script>
    @endpush
@endsection

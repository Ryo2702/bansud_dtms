{{-- Loading Indicator --}}
<div id="loadingIndicator" class="hidden bg-white rounded-lg shadow-md p-8 mb-6">
    <div class="flex flex-col items-center justify-center">
        <div class="animate-spin rounded-full h-12 w-12 border-b-2 border-blue-600"></div>
        <p class="mt-4 text-gray-600">Loading report data...</p>
    </div>
</div>

{{-- Report Results Container (hidden by default, shown after fetch) --}}
<div id="reportResults" class="hidden">

    {{-- Summary Cards --}}
    <div id="summaryCards" class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        {{-- Populated dynamically by ReportCommon.updateSummaryCards() --}}
    </div>

    {{-- ── Created Transactions Table ─────────────────────────────────────── --}}
    <div id="createdTransactionsTable" class="bg-white rounded-lg shadow-md p-6 mb-8 hidden">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-xl font-semibold text-gray-900">Created Transactions</h2>
            <span class="text-sm text-gray-600" id="createdCount">0 transactions</span>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            Document Tracking Number</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            Request By</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Type
                        </th>
                        @if ($adminView ?? false)
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Classification</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Origin Department</th>
                        @else
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Department</th>
                        @endif
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            Offices Involved</th>
                        @if ($adminView ?? false)
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Reviewer</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Reviewer Department</th>
                        @endif
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            Status</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            Remarks</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            Overall Process Time</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            Created At</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            Updated At</th>
                    </tr>
                </thead>
                <tbody id="createdTransactionsBody" class="bg-white divide-y divide-gray-200">
                    {{-- Populated dynamically --}}
                </tbody>
            </table>
        </div>
        {{-- Pagination --}}
        <div id="createdPagination" class="hidden mt-4 flex items-center justify-between">
            <p id="createdPaginationInfo" class="text-sm text-gray-600"></p>
            <div id="createdPaginationControls" class="flex items-center gap-1"></div>
        </div>
    </div>

    {{-- ── Reviewed Transactions Table ─────────────────────────────────────── --}}
    <div id="reviewedTransactionsTable" class="bg-white rounded-lg shadow-md p-6 mb-8 hidden">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-xl font-semibold text-gray-900">Reviewed Transactions</h2>
            <span class="text-sm text-gray-600" id="reviewedCount">0 reviews</span>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            Review ID</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            Document Tracking Number</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Type
                        </th>
                        @if ($adminView ?? false)
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Classification</th>
                        @endif
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            Reviewer</th>
                        @if ($adminView ?? false)
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Reviewer Department</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Origin Department</th>
                        @else
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Department</th>
                        @endif
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            Offices Involved</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            {{ $adminView ?? false ? 'Document Status' : 'Status' }}</th>
                        @if ($adminView ?? false)
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Approve Type</th>
                        @endif
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            Process Status</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            Overall Process Time</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            Requested By</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            Created At</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            Reviewed At</th>
                    </tr>
                </thead>
                <tbody id="reviewedTransactionsBody" class="bg-white divide-y divide-gray-200">
                    {{-- Populated dynamically --}}
                </tbody>
            </table>
        </div>
        {{-- Pagination --}}
        <div id="reviewedPagination" class="hidden mt-4 flex items-center justify-between">
            <p id="reviewedPaginationInfo" class="text-sm text-gray-600"></p>
            <div id="reviewedPaginationControls" class="flex items-center gap-1"></div>
        </div>
    </div>

    {{-- Empty State --}}
    <div id="emptyState" class="hidden bg-white rounded-lg shadow-md p-12 text-center">
        <div class="flex flex-col items-center">
            <svg class="w-16 h-16 text-gray-400 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z">
                </path>
            </svg>
            <h3 class="text-lg font-medium text-gray-900 mb-2">No Results Found</h3>
            <p class="text-gray-500">No transactions match your filter criteria. Try adjusting your filters.</p>
        </div>
    </div>

</div>

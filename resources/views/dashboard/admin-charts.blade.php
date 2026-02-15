@php
    // Get all transaction types for dropdown
    $transactionTypes = \App\Models\TransactionType::where('is_active', 1)->orderBy('name')->get();
@endphp

{{-- Analytics Section Header --}}
<div class="flex items-center justify-between mb-6">
    <div>
        <h2 class="text-2xl font-bold text-gray-900">Analytics Overview</h2>
        <p class="text-sm text-gray-500 mt-1">System-wide transaction insights</p>
    </div>
    <div class="flex items-center gap-3">
        <a href="{{ route('reports.adminReport') }}" class="px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 flex items-center gap-2">
            <i data-lucide="file-bar-chart" class="w-4 h-4"></i>
            View Reports
        </a>
        <button id="refreshAllCharts" class="px-4 py-2 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 flex items-center gap-2">
            <i data-lucide="refresh-cw" class="w-4 h-4"></i>
            Refresh
        </button>
    </div>
</div>

{{-- Charts Section --}}
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
    {{-- Top Transaction Types Chart --}}
    <div class="bg-white rounded-lg shadow-md overflow-hidden">
        <div class="p-6 border-b border-gray-200">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="text-lg font-semibold text-gray-900">Top Transaction Types</h3>
                    <p class="text-sm text-gray-500 mt-1">Transaction volume by type</p>
                </div>
                <div>
                    <select id="transactionTypeFilter" class="text-sm border-gray-300 rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        <option value="">All Types</option>
                        @foreach($transactionTypes as $type)
                            <option value="{{ $type->id }}">{{ $type->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>
        <div class="p-6">
            <canvas id="workflowUsageChart" height="120"></canvas>
        </div>
    </div>

    {{-- Department Requests Chart --}}
    <div class="bg-white rounded-lg shadow-md overflow-hidden">
        <div class="p-6 border-b border-gray-200">
            <h3 class="text-lg font-semibold text-gray-900">Department Transaction Requests</h3>
            <p class="text-sm text-gray-500 mt-1">Transaction requests by department</p>
        </div>
        <div class="p-6">
            <canvas id="departmentRequestsChart" height="120"></canvas>
        </div>
    </div>
</div>

{{-- Transaction Status Chart (Full Width) --}}
<div class="grid grid-cols-1 gap-6 mb-6">
    <div class="bg-white rounded-lg shadow-md overflow-hidden">
        <div class="p-6 border-b border-gray-200">
            <h3 class="text-lg font-semibold text-gray-900">Transaction Status Overview</h3>
            <p class="text-sm text-gray-500 mt-1">Current status distribution</p>
        </div>
        <div class="p-6">
            <canvas id="transactionStatusChart" height="100"></canvas>
        </div>
    </div>
</div>

{{-- Additional Analytics Charts --}}
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
    {{-- Transaction Trends Over Time --}}
    <div class="bg-white rounded-lg shadow-md overflow-hidden">
        <div class="p-6 border-b border-gray-200">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="text-lg font-semibold text-gray-900">Transaction Trends</h3>
                    <p class="text-sm text-gray-500 mt-1">Last 30 days activity</p>
                </div>
                <select id="trendPeriod" class="text-sm border-gray-300 rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    <option value="7">Last 7 Days</option>
                    <option value="30" selected>Last 30 Days</option>
                    <option value="90">Last 90 Days</option>
                </select>
            </div>
        </div>
        <div class="p-6">
            <canvas id="transactionTrendsChart" height="120"></canvas>
        </div>
    </div>

    {{-- Processing Time by Department --}}
    <div class="bg-white rounded-lg shadow-md overflow-hidden">
        <div class="p-6 border-b border-gray-200">
            <h3 class="text-lg font-semibold text-gray-900">Avg. Processing Time by Department</h3>
            <p class="text-sm text-gray-500 mt-1">Department efficiency comparison</p>
        </div>
        <div class="p-6">
            <canvas id="processingTimeChart" height="120"></canvas>
        </div>
    </div>
</div>

{{-- Reviewer Performance --}}
<div class="grid grid-cols-1 gap-6 mb-6">
    <div class="bg-white rounded-lg shadow-md overflow-hidden">
        <div class="p-6 border-b border-gray-200">
            <h3 class="text-lg font-semibold text-gray-900">Top Reviewers Performance</h3>
            <p class="text-sm text-gray-500 mt-1">Most active reviewers in the last 30 days</p>
        </div>
        <div class="p-6">
            <canvas id="reviewerPerformanceChart" height="80"></canvas>
        </div>
    </div>
</div>

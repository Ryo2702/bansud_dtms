@php
    // Get all transaction types for dropdown
    $transactionTypes = \App\Models\TransactionType::where('is_active', 1)->orderBy('name')->get();
@endphp

{{-- Analytics Section Header --}}
<div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
    <div>
        <h2 class="text-xl font-bold text-gray-900 sm:text-2xl">Analytics Overview</h2>
        <p class="mt-1 text-sm text-gray-500">System-wide transaction insights</p>
    </div>
    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('reports.adminReport') }}" class="btn btn-primary btn-sm">
            <i data-lucide="file-bar-chart" class="w-4 h-4"></i>
            View Reports
        </a>
        <button id="refreshAllCharts" class="btn btn-ghost btn-sm">
            <i data-lucide="refresh-cw" class="w-4 h-4"></i>
            Refresh
        </button>
    </div>
</div>

{{-- Charts Section --}}
<div class="mb-6 grid grid-cols-1 gap-4 xl:grid-cols-2">
    {{-- Top Transaction Types Chart --}}
    <div class="card overflow-hidden">
        <div class="border-b border-gray-200 p-4 sm:p-5">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="text-lg font-semibold text-gray-900">Top Transaction Types</h3>
                    <p class="text-sm text-gray-500 mt-1">Transaction volume by type</p>
                </div>
                <div>
                    <select id="transactionTypeFilter" class="select w-auto text-sm">
                        <option value="">All Types</option>
                        @foreach($transactionTypes as $type)
                            <option value="{{ $type->id }}">{{ $type->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>
        <div class="p-4 sm:p-5">
            <canvas id="workflowUsageChart" height="120"></canvas>
        </div>
    </div>

    {{-- Department Requests Chart --}}
    <div class="card overflow-hidden">
        <div class="border-b border-gray-200 p-4 sm:p-5">
            <h3 class="text-lg font-semibold text-gray-900">Department Transaction Requests</h3>
            <p class="text-sm text-gray-500 mt-1">Transaction requests by department</p>
        </div>
        <div class="p-4 sm:p-5">
            <canvas id="departmentRequestsChart" height="120"></canvas>
        </div>
    </div>
</div>

{{-- Transaction Status Chart (Full Width) --}}
<div class="grid grid-cols-1 gap-6 mb-6">
    <div class="card overflow-hidden">
        <div class="border-b border-gray-200 p-4 sm:p-5">
            <h3 class="text-lg font-semibold text-gray-900">Transaction Status Overview</h3>
            <p class="text-sm text-gray-500 mt-1">Current status distribution</p>
        </div>
        <div class="p-4 sm:p-5">
            <canvas id="transactionStatusChart" height="100"></canvas>
        </div>
    </div>
</div>

{{-- Additional Analytics Charts --}}
<div class="mb-6 grid grid-cols-1 gap-4 xl:grid-cols-2">
    {{-- Transaction Trends Over Time --}}
    <div class="card overflow-hidden">
        <div class="border-b border-gray-200 p-4 sm:p-5">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="text-lg font-semibold text-gray-900">Transaction Trends</h3>
                    <p class="text-sm text-gray-500 mt-1">Last 30 days activity</p>
                </div>
                    <select id="trendPeriod" class="select w-auto text-sm">
                    <option value="7">Last 7 Days</option>
                    <option value="30" selected>Last 30 Days</option>
                    <option value="90">Last 90 Days</option>
                </select>
            </div>
        </div>
        <div class="p-4 sm:p-5">
            <canvas id="transactionTrendsChart" height="120"></canvas>
        </div>
    </div>

    {{-- Processing Time by Department --}}
    <div class="card overflow-hidden">
        <div class="border-b border-gray-200 p-4 sm:p-5">
            <h3 class="text-lg font-semibold text-gray-900">Avg. Processing Time by Department</h3>
            <p class="text-sm text-gray-500 mt-1">Department efficiency comparison</p>
        </div>
        <div class="p-4 sm:p-5">
            <canvas id="processingTimeChart" height="120"></canvas>
        </div>
    </div>
</div>

{{-- Reviewer Performance --}}
<div class="grid grid-cols-1 gap-6 mb-6">
    <div class="card overflow-hidden">
        <div class="border-b border-gray-200 p-4 sm:p-5">
            <h3 class="text-lg font-semibold text-gray-900">Top Reviewers Performance</h3>
            <p class="text-sm text-gray-500 mt-1">Most active reviewers in the last 30 days</p>
        </div>
        <div class="p-4 sm:p-5">
            <canvas id="reviewerPerformanceChart" height="80"></canvas>
        </div>
    </div>
</div>

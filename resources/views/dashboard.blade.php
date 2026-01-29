@extends('layouts.app')

@section('content')
    <div class="mx-auto sm:px-6 lg:px-8 py-8">
        {{-- Page Header --}}
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900">
                Welcome, {{ auth()->user()->name }}!
                @if (!auth()->user()->hasRole('Admin'))
                    <span class="text-lg font-normal text-gray-600 ml-2">{{ auth()->user()->employee_id }}</span>
                @endif
            </h1>
            <p class="mt-2 text-sm text-gray-600">Document Tracking Management System</p>
        </div>

        @php
            $user = auth()->user();
        @endphp

        {{-- Admin Dashboard --}}
        @if ($user->hasRole('Admin'))
            @php
                // Admin Statistics
                $totalUsers = \App\Models\User::whereDoesntHave('roles', function($q) {
                    $q->where('name', 'Admin');
                })->count();

                // Count unique user requesters only (from created_by field)
                $totalRequesters = \App\Models\Transaction::distinct('created_by')->count('created_by');

                $totalDepartments = \App\Models\Department::where('status', 1)->count();
                $totalDocumentTags = \App\Models\Transaction::whereNotNull('custom_document_attach')->count();
                $totalTransactions = \App\Models\Transaction::count();
            @endphp

            {{-- Stats Grid --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                {{-- Total Users Card (excluding admins) --}}
                <a href="{{ route('admin.users.index') }}"
                    class="block bg-white rounded-lg shadow-md hover:shadow-xl hover:scale-105 transition-all duration-300 overflow-hidden group cursor-pointer">
                    <div class="p-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-600">Total Users</p>
                                <p class="text-3xl font-bold text-gray-900 mt-2">{{ $totalUsers }}</p>
                            </div>
                            <div
                                class="w-12 h-12 bg-blue-50 rounded-lg flex items-center justify-center group-hover:scale-110 transition-transform duration-300">
                                <svg class="w-6 h-6 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                                </svg>
                            </div>
                        </div>
                        <div class="mt-4">
                            <span class="text-xs text-gray-500">Excluding admins</span>
                        </div>
                    </div>
                </a>

                {{-- Total Requesters Card --}}
                <div class="bg-white rounded-lg shadow-md hover:shadow-xl hover:scale-105 transition-all duration-300 overflow-hidden cursor-pointer">
                    <div class="p-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-600">Total Requesters</p>
                                <p class="text-3xl font-bold text-gray-900 mt-2">{{ $totalRequesters }}</p>
                            </div>
                            <div class="w-12 h-12 bg-emerald-50 rounded-lg flex items-center justify-center">
                                <svg class="w-6 h-6 text-emerald-500" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                </svg>
                            </div>
                        </div>
                        <div class="mt-4">
                            <span class="text-xs text-gray-500">Unique requesters</span>
                        </div>
                    </div>
                </div>

                {{-- Total Departments Card --}}
                <div class="bg-white rounded-lg shadow-md hover:shadow-xl hover:scale-105 transition-all duration-300 overflow-hidden cursor-pointer">
                    <div class="p-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-600">Total Departments</p>
                                <p class="text-3xl font-bold text-gray-900 mt-2">{{ $totalDepartments }}</p>
                            </div>
                            <div class="w-12 h-12 bg-violet-50 rounded-lg flex items-center justify-center">
                                <svg class="w-6 h-6 text-violet-500" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                                </svg>
                            </div>
                        </div>
                        <div class="mt-4">
                            <span class="text-xs text-gray-500">Active departments</span>
                        </div>
                    </div>
                </div>

                {{-- Total Document Attachments Card --}}
                <div class="bg-white rounded-lg shadow-md hover:shadow-xl hover:scale-105 transition-all duration-300 overflow-hidden cursor-pointer">
                    <div class="p-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-600">Document Tags</p>
                                <p class="text-3xl font-bold text-gray-900 mt-2">{{ $totalDocumentTags }}</p>
                            </div>
                            <div class="w-12 h-12 bg-orange-50 rounded-lg flex items-center justify-center">
                                <svg class="w-6 h-6 text-orange-500" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                                </svg>
                            </div>
                        </div>
                        <div class="mt-4">
                            <span class="text-xs text-gray-500">Total attachments</span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Reports Quick Access for Admin --}}
            <div class="grid grid-cols-1 md:grid-cols-1 gap-6 mb-6">
                <a href="{{ route('reports.index') }}" class="block bg-white rounded-lg shadow-md p-6 hover:shadow-lg transition duration-150">
                    <div class="flex items-center">
                        <div class="bg-indigo-100 rounded-full p-3">
                            <svg class="w-8 h-8 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                            </svg>
                        </div>
                        <div class="ml-4">
                            <h3 class="font-semibold text-gray-900">View Reports & Analytics</h3>
                            <p class="text-sm text-gray-600 mt-1">Access comprehensive reports and transaction statistics</p>
                        </div>
                    </div>
                </a>
            </div>

            {{-- Charts Section --}}
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
                {{-- Top Workflows Chart --}}
                <div class="bg-white rounded-lg shadow-md overflow-hidden">
                    <div class="p-6 border-b border-gray-200">
                        <h3 class="text-lg font-semibold text-gray-900">Top Workflows</h3>
                        <p class="text-sm text-gray-500 mt-1">Most used workflows (by transactions)</p>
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
                        <h3 class="text-lg font-semibold text-gray-900">Transaction Status</h3>
                        <p class="text-sm text-gray-500 mt-1">By status (excluding admins)</p>
                    </div>
                    <div class="p-6">
                        <canvas id="transactionStatusChart" height="100"></canvas>
                    </div>
                </div>
            </div>


            <div class="flex items-center justify-between gap-4 mb-4">
                <div class="flex items-center gap-2">
                    <select id="rangeSelect" class="form-select">
                        <option value="7">Last 7 days</option>
                        <option value="30" selected>Last 30 days</option>
                        <option value="90">Last 90 days</option>
                        <option value="custom">Custom</option>
                    </select>

                    <input type="date" id="fromDate" class="hidden form-input" />
                    <input type="date" id="toDate" class="hidden form-input" />
                    <button id="refreshBtn" class="btn btn-sm">Refresh</button>
                </div>

                <div class="flex items-center gap-2">
                    <div id="kpiTotal" class="px-3 py-2 bg-gray-50 rounded shadow-sm text-sm">Total: —</div>
                    <div id="kpiDelta" class="px-3 py-2 rounded text-sm">Δ: —</div>
                    <button id="exportBtn" class="btn btn-outline btn-sm">Export CSV</button>
                </div>
            </div>
        @else
            {{-- Head/Staff Dashboard --}}
            @php
                // Get user-specific statistics
                $allTransactions = \App\Models\Transaction::count();
                $pendingReviews = \App\Models\Transaction::whereHas('reviewers', function ($q) use ($user) {
                    $q->where('reviewer_id', $user->id)->where('status', 'pending');
                })
                    ->where('transaction_status', 'in_progress')
                    ->count();

                $completedTransactions = \App\Models\Transaction::where('created_by', $user->id)
                    ->where('transaction_status', 'completed')
                    ->count();

                $resubmittedTransactions = \App\Models\Transaction::where('created_by', $user->id)
                    ->where('transaction_status', 'resubmitted')
                    ->count();
            @endphp

            {{-- Stats Grid --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                {{-- All Transactions Card --}}
                <div class="bg-white rounded-lg shadow-md hover:shadow-xl hover:scale-105 transition-all duration-300 overflow-hidden cursor-pointer">
                    <div class="p-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-600">All Transactions</p>
                                <p class="text-3xl font-bold text-gray-900 mt-2">{{ $allTransactions }}</p>
                            </div>
                            <div class="w-12 h-12 bg-blue-50 rounded-lg flex items-center justify-center">
                                <svg class="w-6 h-6 text-blue-500" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                </svg>
                            </div>
                        </div>
                        <div class="mt-4">
                            <span class="text-xs text-gray-500">Total system transactions</span>
                        </div>
                    </div>
                </div>

                {{-- Pending Reviews Card --}}
                <div class="bg-white rounded-lg shadow-md hover:shadow-xl hover:scale-105 transition-all duration-300 overflow-hidden cursor-pointer">
                    <div class="p-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-600">Pending Reviews</p>
                                <p class="text-3xl font-bold text-gray-900 mt-2">{{ $pendingReviews }}</p>
                            </div>
                            <div class="w-12 h-12 bg-amber-50 rounded-lg flex items-center justify-center">
                                <svg class="w-6 h-6 text-amber-500" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </div>
                        </div>
                        <div class="mt-4">
                            <span class="text-xs text-gray-500">Assigned to you</span>
                        </div>
                    </div>
                </div>

                {{-- Completed Card --}}
                <div class="bg-white rounded-lg shadow-md hover:shadow-xl hover:scale-105 transition-all duration-300 overflow-hidden cursor-pointer">
                    <div class="p-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-600">Completed</p>
                                <p class="text-3xl font-bold text-gray-900 mt-2">{{ $completedTransactions }}</p>
                            </div>
                            <div class="w-12 h-12 bg-emerald-50 rounded-lg flex items-center justify-center">
                                <svg class="w-6 h-6 text-emerald-500" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </div>
                        </div>
                        <div class="mt-4">
                            <span class="text-xs text-gray-500">Total processed</span>
                        </div>
                    </div>
                </div>

                {{-- Resubmitted Card --}}
                <div class="bg-white rounded-lg shadow-md hover:shadow-xl hover:scale-105 transition-all duration-300 overflow-hidden cursor-pointer">
                    <div class="p-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-600">Resubmitted</p>
                                <p class="text-3xl font-bold text-gray-900 mt-2">{{ $resubmittedTransactions }}</p>
                            </div>
                            <div class="w-12 h-12 bg-violet-50 rounded-lg flex items-center justify-center">
                                <svg class="w-6 h-6 text-violet-500" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                </svg>
                            </div>
                        </div>
                        <div class="mt-4">
                            <span class="text-xs text-gray-500">Pending resubmission</span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Quick Actions --}}
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
                <div class="bg-white rounded-lg shadow-md overflow-hidden">
                    <div class="p-6 border-b border-gray-200">
                        <h3 class="text-lg font-semibold text-gray-900">Quick Actions</h3>
                    </div>
                    <div class="p-6">
                        <div class="space-y-3">
                            <a href="{{ route('transactions.create') }}"
                                class="flex items-center p-4 bg-blue-50 hover:bg-blue-100 rounded-lg transition-colors duration-200">
                                <div class="w-10 h-10 bg-blue-500 rounded-lg flex items-center justify-center mr-4">
                                    <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M12 4v16m8-8H4" />
                                    </svg>
                                </div>
                                <div>
                                    <p class="font-medium text-gray-900">Create New Transaction</p>
                                    <p class="text-sm text-gray-500">Start a new document workflow</p>
                                </div>
                            </a>
                            <a href="{{ route('transactions.list') }}"
                                class="flex items-center p-4 bg-gray-50 hover:bg-gray-100 rounded-lg transition-colors duration-200">
                                <div class="w-10 h-10 bg-gray-500 rounded-lg flex items-center justify-center mr-4">
                                    <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M4 6h16M4 12h16M4 18h16" />
                                    </svg>
                                </div>
                                <div>
                                    <p class="font-medium text-gray-900">View All Transactions</p>
                                    <p class="text-sm text-gray-500">Browse transaction history</p>
                                </div>
                            </a>
                            <a href="{{ route('reports.index') }}"
                                class="flex items-center p-4 bg-purple-50 hover:bg-purple-100 rounded-lg transition-colors duration-200">
                                <div class="w-10 h-10 bg-purple-500 rounded-lg flex items-center justify-center mr-4">
                                    <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                    </svg>
                                </div>
                                <div>
                                    <p class="font-medium text-gray-900">View Reports</p>
                                    <p class="text-sm text-gray-500">Access analytics and insights</p>
                                </div>
                            </a>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-lg shadow-md overflow-hidden">
                    <div class="p-6 border-b border-gray-200">
                        <h3 class="text-lg font-semibold text-gray-900">Recent Activity</h3>
                    </div>
                    <div class="p-6">
                        @php
                            $controller = app(\App\Http\Controllers\ProfileController::class);
                            $activities = $controller->getRecentActivity();
                        @endphp

                        @if ($activities->count() > 0)
                            <div class="space-y-3 mt-4">
                                @foreach ($activities as $activity)
                                    <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg border border-gray-200">
                                        <div class="flex items-center gap-3">
                                            <div class="w-2 h-2 rounded-full {{ $activity['type'] === 'review_assigned' ? 'bg-blue-500' : 'bg-green-500' }}"></div>
                                            <div>
                                                <p class="text-sm font-medium text-gray-900">{{ $activity['description'] }}</p>
                                                <p class="text-xs text-gray-500">{{ $activity['date']->diffForHumans() }}</p>
                                            </div>
                                        </div>
                                        <div class="flex items-center gap-2">
                                            <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium {{ $activity['status'] === 'pending' ? 'bg-yellow-100 text-yellow-800' : ($activity['status'] === 'approved' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800') }}">
                                                {{ ucfirst($activity['status']) }}
                                            </span>
                                            <a href="{{ $activity['url'] }}" class="inline-flex items-center px-3 py-1 text-xs font-medium text-blue-600 hover:text-blue-800 border border-blue-600 rounded-lg hover:bg-blue-50 transition-colors">View</a>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="text-center py-8 text-gray-500">
                                <i data-lucide="inbox" class="w-12 h-12 mx-auto mb-2 opacity-50"></i>
                                <p>No recent activity</p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        @endif
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Workflow Usage Chart
            const endpoint = '{{ route('admin.stats.workflow-usage') }}';
            fetch(endpoint, {
                    credentials: 'same-origin'
                })
                .then(r => r.json())
                .then(json => {
                    const labels = json.data.map(d => d.name + ' (' + d.id + ')');
                    const data = json.data.map(d => d.count);

                    const ctx = document.getElementById('workflowUsageChart').getContext('2d');
                    new Chart(ctx, {
                        type: 'bar',
                        data: {
                            labels,
                            datasets: [{
                                label: 'Transactions',
                                data,
                                backgroundColor: '#6366F1',
                                borderRadius: 6,
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            scales: {
                                y: {
                                    beginAtZero: true,
                                    ticks: {
                                        precision: 0
                                    }
                                }
                            },
                            plugins: {
                                legend: {
                                    display: false
                                },
                                tooltip: {
                                    mode: 'index',
                                    intersect: false
                                }
                            }
                        }
                    });
                })
                .catch(err => {
                    console.error('Failed to load workflow usage stats', err);
                });

            // Department Requests Pie Chart
            const deptEndpoint = '{{ route('admin.stats.department-requests') }}';
            fetch(deptEndpoint, {
                    credentials: 'same-origin'
                })
                .then(r => r.json())
                .then(json => {
                    const labels = json.data.map(d => d.department);
                    const data = json.data.map(d => d.count);

                    // Generate colors for pie chart
                    const colors = [
                        '#6366F1', '#8B5CF6', '#EC4899', '#F59E0B',
                        '#10B981', '#3B82F6', '#EF4444', '#14B8A6',
                        '#F97316', '#06B6D4', '#84CC16', '#A855F7'
                    ];

                    const ctx = document.getElementById('departmentRequestsChart').getContext('2d');
                    new Chart(ctx, {
                        type: 'pie',
                        data: {
                            labels,
                            datasets: [{
                                label: 'Requests',
                                data,
                                backgroundColor: colors.slice(0, labels.length),
                                borderWidth: 2,
                                borderColor: '#fff'
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: {
                                    position: 'right',
                                    labels: {
                                        padding: 15,
                                        font: {
                                            size: 12
                                        },
                                        generateLabels: function(chart) {
                                            const data = chart.data;
                                            if (data.labels.length && data.datasets.length) {
                                                return data.labels.map((label, i) => {
                                                    const value = data.datasets[0].data[i];
                                                    const total = data.datasets[0].data.reduce((a, b) => a + b, 0);
                                                    const percentage = ((value / total) * 100).toFixed(1);
                                                    return {
                                                        text: `${label}: ${value} (${percentage}%)`,
                                                        fillStyle: data.datasets[0].backgroundColor[i],
                                                        hidden: false,
                                                        index: i
                                                    };
                                                });
                                            }
                                            return [];
                                        }
                                    }
                                },
                                tooltip: {
                                    callbacks: {
                                        label: function(context) {
                                            const label = context.label || '';
                                            const value = context.parsed;
                                            const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                            const percentage = ((value / total) * 100).toFixed(1);
                                            return `${label}: ${value} requests (${percentage}%)`;
                                        }
                                    }
                                }
                            }
                        }
                    });
                })
                .catch(err => {
                    console.error('Failed to load department requests stats', err);
                });

            // Transaction Status Bar Chart
            const statusEndpoint = '{{ route('admin.stats.transaction-status') }}';
            fetch(statusEndpoint, {
                    credentials: 'same-origin'
                })
                .then(r => r.json())
                .then(json => {
                    const labels = json.data.map(d => d.status);
                    const data = json.data.map(d => d.count);

                    // Colors for status
                    const statusColors = {
                        'Completed': '#10B981',
                        'Resubmitted': '#8B5CF6',
                        'Cancelled': '#EF4444'
                    };
                    const backgroundColors = labels.map(label => statusColors[label] || '#6B7280');

                    const ctx = document.getElementById('transactionStatusChart').getContext('2d');
                    new Chart(ctx, {
                        type: 'bar',
                        data: {
                            labels,
                            datasets: [{
                                label: 'Transactions',
                                data,
                                backgroundColor: backgroundColors,
                                borderRadius: 6,
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            scales: {
                                y: {
                                    beginAtZero: true,
                                    ticks: {
                                        precision: 0
                                    }
                                }
                            },
                            plugins: {
                                legend: {
                                    display: false
                                },
                                tooltip: {
                                    mode: 'index',
                                    intersect: false
                                }
                            }
                        }
                    });
                })
                .catch(err => {
                    console.error('Failed to load transaction status stats', err);
                });
        });



        document.addEventListener('DOMContentLoaded', function() {
            const rangeSelect = document.getElementById('rangeSelect');
            const fromInput = document.getElementById('fromDate');
            const toInput = document.getElementById('toDate');
            const refreshBtn = document.getElementById('refreshBtn');
            const exportBtn = document.getElementById('exportBtn');

            function getParams() {
                if (rangeSelect.value === 'custom' && fromInput.value && toInput.value) {
                    return `from=${fromInput.value}&to=${toInput.value}`;
                }
                return `range=${encodeURIComponent(rangeSelect.value)}`;
            }

            async function loadChart() {
                const endpoint = '{{ route('admin.stats.workflow-usage') }}?' + getParams();
                const r = await fetch(endpoint, {
                    credentials: 'same-origin'
                });
                const json = await r.json();

                const labels = json.data.map(d => d.name + ' (' + d.id + ')');
                const data = json.data.map(d => d.count);

                // update KPIs
                document.getElementById('kpiTotal').textContent = 'Total: ' + (json.kpis?.total_current ?? '—');
                const pct = json.kpis?.percent_change;
                const kpDelta = document.getElementById('kpiDelta');
                kpDelta.textContent = 'Δ: ' + (pct === null ? '—' : (pct > 0 ? '+' + pct + '%' : pct + '%'));

                // (re)render chart or update dataset
                // assume you created global Chart instance `workflowChart`
                if (window.workflowChart) {
                    window.workflowChart.data.labels = labels;
                    window.workflowChart.data.datasets[0].data = data;
                    window.workflowChart.update();
                } else {
                    const ctx = document.getElementById('workflowUsageChart').getContext('2d');
                    window.workflowChart = new Chart(ctx, {
                        type: 'bar',
                        data: {
                            labels,
                            datasets: [{
                                label: 'Transactions',
                                data,
                                backgroundColor: '#6366F1'
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            scales: {
                                y: {
                                    beginAtZero: true
                                }
                            }
                        }
                    });
                }
            }

            refreshBtn.addEventListener('click', loadChart);
            rangeSelect.addEventListener('change', function() {
                if (this.value === 'custom') {
                    fromInput.classList.remove('hidden');
                    toInput.classList.remove('hidden');
                } else {
                    fromInput.classList.add('hidden');
                    toInput.classList.add('hidden');
                }
            });

            exportBtn.addEventListener('click', function() {
                const endpoint = '{{ route('admin.stats.workflow-usage.export') }}?' + getParams();
                window.location = endpoint; // browsers will download CSV
            });

            // initial load
            loadChart();
        });
    </script>
@endsection

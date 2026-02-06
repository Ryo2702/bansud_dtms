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
                $totalTransactions = \App\Models\Transaction::count();

                // Get all transaction types for dropdown
                $transactionTypes = \App\Models\TransactionType::where('is_active', 1)->orderBy('name')->get();
            @endphp

            {{-- Stats Grid --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 mb-8">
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
            </div>

            {{-- Performance Metrics --}}
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-6 mb-8">
                {{-- Average Processing Time --}}
                <div class="bg-gradient-to-br from-blue-500 to-blue-600 rounded-lg shadow-md p-6 text-white">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-blue-100">Avg. Processing Time</p>
                            <p class="text-3xl font-bold mt-2" id="avgProcessingTime">—</p>
                            <p class="text-xs text-blue-100 mt-1">days per transaction</p>
                        </div>
                        <div class="w-12 h-12 bg-blue-400 bg-opacity-30 rounded-lg flex items-center justify-center">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </div>
                    </div>
                </div>

                {{-- On-Time Completion Rate --}}
                <div class="bg-gradient-to-br from-green-500 to-green-600 rounded-lg shadow-md p-6 text-white">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-green-100">On-Time Rate</p>
                            <p class="text-3xl font-bold mt-2" id="onTimeRate">—</p>
                            <p class="text-xs text-green-100 mt-1">completed on schedule</p>
                        </div>
                        <div class="w-12 h-12 bg-green-400 bg-opacity-30 rounded-lg flex items-center justify-center">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </div>
                    </div>
                </div>

                {{-- Active Transactions --}}
                <div class="bg-gradient-to-br from-purple-500 to-purple-600 rounded-lg shadow-md p-6 text-white">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-purple-100">Active Now</p>
                            <p class="text-3xl font-bold mt-2" id="activeTransactions">—</p>
                            <p class="text-xs text-purple-100 mt-1">in progress</p>
                        </div>
                        <div class="w-12 h-12 bg-purple-400 bg-opacity-30 rounded-lg flex items-center justify-center">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                            </svg>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Analytics Section Header --}}
            <div class="flex items-center justify-between mb-6">
                <div>
                    <h2 class="text-2xl font-bold text-gray-900">Analytics Overview</h2>
                    <p class="text-sm text-gray-500 mt-1">System-wide transaction insights</p>
                </div>
                <div class="flex items-center gap-3">
                    <a href="{{ route('reports.index') }}" class="px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 flex items-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                        View Reports
                    </a>
                    <button id="refreshAllCharts" class="px-4 py-2 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 flex items-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                        </svg>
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
        @else
            {{-- Head Dashboard --}}
            @php
                // Get user-specific statistics
                $myTransactions = \App\Models\Transaction::where('created_by', $user->id)->count();

                $totalReviews = \App\Models\Transaction::whereHas('reviewers', function ($q) use ($user) {
                    $q->where('reviewer_id', $user->id);
                })->count();

                $completedTransactions = \App\Models\Transaction::where('created_by', $user->id)
                    ->where('transaction_status', 'completed')
                    ->count();

                $myRequests = \App\Models\Transaction::where('created_by', $user->id)
                    ->count();
            @endphp

            {{-- Stats Grid --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                {{-- My Transactions Card --}}
                <div class="bg-white rounded-lg shadow-md hover:shadow-xl hover:scale-105 transition-all duration-300 overflow-hidden cursor-pointer">
                    <div class="p-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-600">Total Transactions</p>
                                <p class="text-3xl font-bold text-gray-900 mt-2">{{ $myTransactions }}</p>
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
                            <span class="text-xs text-gray-500">Transactions created by you</span>
                        </div>
                    </div>
                </div>

                {{-- Total Reviews Card --}}
                <div class="bg-white rounded-lg shadow-md hover:shadow-xl hover:scale-105 transition-all duration-300 overflow-hidden cursor-pointer">
                    <div class="p-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-600">Total Reviews</p>
                                <p class="text-3xl font-bold text-gray-900 mt-2">{{ $totalReviews }}</p>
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
                            <span class="text-xs text-gray-500">All reviews assigned to you</span>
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

                {{-- My Requests Card --}}
                <div class="bg-white rounded-lg shadow-md hover:shadow-xl hover:scale-105 transition-all duration-300 overflow-hidden cursor-pointer">
                    <div class="p-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-600">Total Requests</p>
                                <p class="text-3xl font-bold text-gray-900 mt-2">{{ $myRequests }}</p>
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
                            <span class="text-xs text-gray-500">Total requests</span>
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
                            <a href="{{ route('reports.headReport') }}"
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

            {{-- Head Analytics Section --}}
            <div class="mb-6">
                <h2 class="text-2xl font-bold text-gray-900 mb-1">My Analytics</h2>
                <p class="text-sm text-gray-500">Your personal performance metrics</p>
            </div>

            {{-- Head Charts --}}
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
                {{-- My Transaction Status --}}
                <div class="bg-white rounded-lg shadow-md overflow-hidden">
                    <div class="p-6 border-b border-gray-200">
                        <h3 class="text-lg font-semibold text-gray-900">My Transaction Status</h3>
                        <p class="text-sm text-gray-500 mt-1">Status breakdown of your transactions</p>
                    </div>
                    <div class="p-6">
                        <canvas id="myTransactionStatusChart" height="120"></canvas>
                    </div>
                </div>

                {{-- My Review Activity --}}
                <div class="bg-white rounded-lg shadow-md overflow-hidden">
                    <div class="p-6 border-b border-gray-200">
                        <h3 class="text-lg font-semibold text-gray-900">My Review Activity</h3>
                        <p class="text-sm text-gray-500 mt-1">Your review decisions in the last 30 days</p>
                    </div>
                    <div class="p-6">
                        <canvas id="myReviewActivityChart" height="120"></canvas>
                    </div>
                </div>
            </div>

            {{-- Monthly Trends --}}
            <div class="grid grid-cols-1 gap-6 mb-6">
                <div class="bg-white rounded-lg shadow-md overflow-hidden">
                    <div class="p-6 border-b border-gray-200">
                        <h3 class="text-lg font-semibold text-gray-900">My Transaction Trends</h3>
                        <p class="text-sm text-gray-500 mt-1">Your activity over the last 30 days</p>
                    </div>
                    <div class="p-6">
                        <canvas id="myTransactionTrendsChart" height="100"></canvas>
                    </div>
                </div>
            </div>
        @endif
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // === Performance Metrics ===
            async function loadPerformanceMetrics() {
                try {
                    const response = await fetch('{{ route("admin.stats.workflow-usage") }}?range=30');
                    const data = await response.json();

                    // Update performance metrics
                    const avgDays = data.kpis?.avg_completion_days || 0;
                    document.getElementById('avgProcessingTime').textContent = avgDays ? avgDays.toFixed(1) : '—';

                    // Calculate on-time rate
                    const completedCount = data.data?.reduce((sum, item) => {
                        return sum + (item.status === 'completed' ? item.count : 0);
                    }, 0) || 0;
                    const totalCount = data.data?.reduce((sum, item) => sum + item.count, 0) || 0;
                    const onTimeRate = totalCount > 0 ? ((completedCount / totalCount) * 100).toFixed(1) : 0;
                    document.getElementById('onTimeRate').textContent = onTimeRate + '%';

                    // Get active transactions count
                    const activeResponse = await fetch('{{ route("admin.stats.transaction-status") }}');
                    const activeData = await activeResponse.json();
                    const activeCount = activeData.data.reduce((sum, item) => sum + item.count, 0);
                    document.getElementById('activeTransactions').textContent = activeCount;
                } catch (error) {
                    console.error('Failed to load performance metrics', error);
                }
            }

            // === Transaction Types Chart ===
            let transactionTypeChart = null;
            const transactionTypeFilter = document.getElementById('transactionTypeFilter');

            function loadTransactionTypeChart() {
                const typeId = transactionTypeFilter ? transactionTypeFilter.value : '';
                const endpoint = '{{ route("admin.stats.workflow-usage") }}' + (typeId ? '?transaction_type_id=' + typeId : '');

                fetch(endpoint, {
                        credentials: 'same-origin'
                    })
                    .then(r => r.json())
                    .then(json => {
                        const labels = json.data.map(d => d.name);
                        const data = json.data.map(d => d.count);

                        const ctx = document.getElementById('workflowUsageChart').getContext('2d');

                        // Destroy existing chart if it exists
                        if (transactionTypeChart) {
                            transactionTypeChart.destroy();
                        }

                        transactionTypeChart = new Chart(ctx, {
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
                        console.error('Failed to load transaction type stats', err);
                    });
            }

            // Load initial chart
            loadTransactionTypeChart();

            // Add event listener for filter change
            if (transactionTypeFilter) {
                transactionTypeFilter.addEventListener('change', loadTransactionTypeChart);
            }

            // === Department Requests Pie Chart ===
            function loadDepartmentChart() {
                const deptEndpoint = '{{ route("admin.stats.department-requests") }}';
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
            }

            // === Transaction Status Bar Chart ===
            function loadStatusChart() {
                const statusEndpoint = '{{ route("admin.stats.transaction-status") }}';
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
            }

            // === Transaction Trends Chart ===
            let transactionTrendsChart = null;
            function loadTransactionTrendsChart() {
                const period = document.getElementById('trendPeriod')?.value || '30';
                const endpoint = '{{ route("admin.stats.transaction-trends") }}?days=' + period;

                fetch(endpoint, { credentials: 'same-origin' })
                    .then(r => r.json())
                    .then(json => {
                        const labels = json.data.map(d => d.date);
                        const data = json.data.map(d => d.count);

                        const ctx = document.getElementById('transactionTrendsChart').getContext('2d');

                        if (transactionTrendsChart) {
                            transactionTrendsChart.destroy();
                        }

                        transactionTrendsChart = new Chart(ctx, {
                            type: 'line',
                            data: {
                                labels,
                                datasets: [{
                                    label: 'Transactions',
                                    data,
                                    borderColor: '#6366F1',
                                    backgroundColor: 'rgba(99, 102, 241, 0.1)',
                                    fill: true,
                                    tension: 0.4,
                                    borderWidth: 2,
                                    pointRadius: 4,
                                    pointHoverRadius: 6
                                }]
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                scales: {
                                    y: {
                                        beginAtZero: true,
                                        ticks: { precision: 0 }
                                    }
                                },
                                plugins: {
                                    legend: { display: false },
                                    tooltip: {
                                        backgroundColor: 'rgba(0, 0, 0, 0.8)',
                                        padding: 12,
                                        titleColor: '#fff',
                                        bodyColor: '#fff'
                                    }
                                }
                            }
                        });
                    })
                    .catch(err => console.error('Failed to load transaction trends', err));
            }

            // === Processing Time by Department Chart ===
            function loadProcessingTimeChart() {
                const endpoint = '{{ route("admin.stats.processing-time-department") }}';

                fetch(endpoint, { credentials: 'same-origin' })
                    .then(r => r.json())
                    .then(json => {
                        const labels = json.data.map(d => d.department);
                        const data = json.data.map(d => parseFloat(d.avg_days));

                        const ctx = document.getElementById('processingTimeChart').getContext('2d');
                        new Chart(ctx, {
                            type: 'bar',
                            data: {
                                labels,
                                datasets: [{
                                    label: 'Avg. Days',
                                    data,
                                    backgroundColor: '#10B981',
                                    borderRadius: 6
                                }]
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                indexAxis: 'y',
                                scales: {
                                    x: {
                                        beginAtZero: true,
                                        ticks: { precision: 1 }
                                    }
                                },
                                plugins: {
                                    legend: { display: false },
                                    tooltip: {
                                        backgroundColor: 'rgba(0, 0, 0, 0.8)',
                                        padding: 12,
                                        callbacks: {
                                            label: function(context) {
                                                return context.parsed.x.toFixed(1) + ' days';
                                            }
                                        }
                                    }
                                }
                            }
                        });
                    })
                    .catch(err => console.error('Failed to load processing time stats', err));
            }

            // === Reviewer Performance Chart ===
            function loadReviewerPerformanceChart() {
                const endpoint = '{{ route("admin.stats.reviewer-performance") }}';

                fetch(endpoint, { credentials: 'same-origin' })
                    .then(r => r.json())
                    .then(json => {
                        const labels = json.data.map(d => d.reviewer);
                        const data = json.data.map(d => d.count);

                        const ctx = document.getElementById('reviewerPerformanceChart').getContext('2d');
                        new Chart(ctx, {
                            type: 'bar',
                            data: {
                                labels,
                                datasets: [{
                                    label: 'Reviews Completed',
                                    data,
                                    backgroundColor: '#8B5CF6',
                                    borderRadius: 6
                                }]
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                scales: {
                                    y: {
                                        beginAtZero: true,
                                        ticks: { precision: 0 }
                                    }
                                },
                                plugins: {
                                    legend: { display: false },
                                    tooltip: {
                                        backgroundColor: 'rgba(0, 0, 0, 0.8)',
                                        padding: 12
                                    }
                                }
                            }
                        });
                    })
                    .catch(err => console.error('Failed to load reviewer performance', err));
            }

            // Trend period filter
            const trendPeriodFilter = document.getElementById('trendPeriod');
            if (trendPeriodFilter) {
                trendPeriodFilter.addEventListener('change', loadTransactionTrendsChart);
            }

            // === Refresh All Charts ===
            const refreshAllBtn = document.getElementById('refreshAllCharts');
            if (refreshAllBtn) {
                refreshAllBtn.addEventListener('click', function() {
                    loadPerformanceMetrics();
                    loadTransactionTypeChart();
                    loadDepartmentChart();
                    loadStatusChart();
                    loadTransactionTrendsChart();
                    loadProcessingTimeChart();
                    loadReviewerPerformanceChart();
                });
            }

            // === Initial Load ===
            @if(auth()->user()->hasRole('Admin'))
                loadPerformanceMetrics();
                loadTransactionTypeChart();
                loadDepartmentChart();
                loadStatusChart();
                loadTransactionTrendsChart();
                loadProcessingTimeChart();
                loadReviewerPerformanceChart();

                // Auto-refresh every 5 minutes
                setInterval(function() {
                    loadPerformanceMetrics();
                    loadTransactionTypeChart();
                    loadDepartmentChart();
                    loadStatusChart();
                    loadTransactionTrendsChart();
                    loadProcessingTimeChart();
                    loadReviewerPerformanceChart();
                }, 300000);
            @else
                // Load Head dashboard charts
                loadMyTransactionStatus();
                loadMyReviewActivity();
                loadMyTransactionTrends();

                // Auto-refresh every 5 minutes
                setInterval(function() {
                    loadMyTransactionStatus();
                    loadMyReviewActivity();
                    loadMyTransactionTrends();
                }, 300000);
            @endif

            // === Head Dashboard Functions ===
            function loadMyTransactionStatus() {
                const endpoint = '/api/head/my-transaction-status';
                fetch(endpoint, { credentials: 'same-origin' })
                    .then(r => r.json())
                    .then(json => {
                        const labels = json.data.map(d => d.status);
                        const data = json.data.map(d => d.count);

                        const statusColors = {
                            'Pending': '#F59E0B',
                            'In Progress': '#3B82F6',
                            'Completed': '#10B981',
                            'Resubmitted': '#8B5CF6',
                            'Cancelled': '#EF4444'
                        };
                        const backgroundColors = labels.map(label => statusColors[label] || '#6B7280');

                        const ctx = document.getElementById('myTransactionStatusChart')?.getContext('2d');
                        if (!ctx) return;

                        new Chart(ctx, {
                            type: 'doughnut',
                            data: {
                                labels,
                                datasets: [{
                                    data,
                                    backgroundColor: backgroundColors,
                                    borderWidth: 2,
                                    borderColor: '#fff'
                                }]
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                plugins: {
                                    legend: {
                                        position: 'bottom',
                                        labels: {
                                            padding: 15,
                                            font: { size: 12 }
                                        }
                                    },
                                    tooltip: {
                                        backgroundColor: 'rgba(0, 0, 0, 0.8)',
                                        padding: 12,
                                        callbacks: {
                                            label: function(context) {
                                                const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                                const percentage = ((context.parsed / total) * 100).toFixed(1);
                                                return context.label + ': ' + context.parsed + ' (' + percentage + '%)';
                                            }
                                        }
                                    }
                                }
                            }
                        });
                    })
                    .catch(err => console.error('Failed to load my transaction status', err));
            }

            function loadMyReviewActivity() {
                const endpoint = '/api/head/my-review-activity';
                fetch(endpoint, { credentials: 'same-origin' })
                    .then(r => r.json())
                    .then(json => {
                        const labels = json.data.map(d => d.action);
                        const data = json.data.map(d => d.count);

                        const actionColors = {
                            'Approved': '#10B981',
                            'Rejected': '#EF4444',
                            'Returned': '#F59E0B'
                        };
                        const backgroundColors = labels.map(label => actionColors[label] || '#6B7280');

                        const ctx = document.getElementById('myReviewActivityChart')?.getContext('2d');
                        if (!ctx) return;

                        new Chart(ctx, {
                            type: 'bar',
                            data: {
                                labels,
                                datasets: [{
                                    label: 'Reviews',
                                    data,
                                    backgroundColor: backgroundColors,
                                    borderRadius: 6
                                }]
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                scales: {
                                    y: {
                                        beginAtZero: true,
                                        ticks: { precision: 0 }
                                    }
                                },
                                plugins: {
                                    legend: { display: false },
                                    tooltip: {
                                        backgroundColor: 'rgba(0, 0, 0, 0.8)',
                                        padding: 12
                                    }
                                }
                            }
                        });
                    })
                    .catch(err => console.error('Failed to load my review activity', err));
            }

            function loadMyTransactionTrends() {
                const endpoint = '/api/head/my-transaction-trends?days=30';
                fetch(endpoint, { credentials: 'same-origin' })
                    .then(r => r.json())
                    .then(json => {
                        const labels = json.data.map(d => d.date);
                        const data = json.data.map(d => d.count);

                        const ctx = document.getElementById('myTransactionTrendsChart')?.getContext('2d');
                        if (!ctx) return;

                        new Chart(ctx, {
                            type: 'line',
                            data: {
                                labels,
                                datasets: [{
                                    label: 'Transactions',
                                    data,
                                    borderColor: '#6366F1',
                                    backgroundColor: 'rgba(99, 102, 241, 0.1)',
                                    fill: true,
                                    tension: 0.4,
                                    borderWidth: 2,
                                    pointRadius: 4,
                                    pointHoverRadius: 6
                                }]
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                scales: {
                                    y: {
                                        beginAtZero: true,
                                        ticks: { precision: 0 }
                                    }
                                },
                                plugins: {
                                    legend: { display: false },
                                    tooltip: {
                                        backgroundColor: 'rgba(0, 0, 0, 0.8)',
                                        padding: 12
                                    }
                                }
                            }
                        });
                    })
                    .catch(err => console.error('Failed to load my transaction trends', err));
            }
        });
    </script>
@endsection

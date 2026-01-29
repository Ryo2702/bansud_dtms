@extends('layouts.app')

@section('content')
<div class="mx-auto px-4 sm:px-6 lg:px-8 py-8">
    {{-- Page Header --}}
    <div class="mb-8">
        <h1 class="text-3xl font-bold text-gray-900">Reports</h1>
        <p class="mt-2 text-sm text-gray-600">View and analyze transaction statistics and reports</p>
    </div>

    {{-- Filters Section --}}
    <div class="bg-white rounded-lg shadow-md p-6 mb-6">
        <h2 class="text-xl font-semibold text-gray-900 mb-4">Filters</h2>
        <form method="GET" action="{{ route('reports.index') }}" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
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

            {{-- Department Filter --}}
            <div>
                <label for="department_id" class="block text-sm font-medium text-gray-700 mb-1">Department</label>
                <select name="department_id" id="department_id" class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    <option value="">All Departments</option>
                    @foreach($departments as $department)
                        <option value="{{ $department->id }}" {{ request('department_id') == $department->id ? 'selected' : '' }}>
                            {{ $department->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- Status Filter --}}
            <div>
                <label for="status" class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                <select name="status" id="status" class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    <option value="">All Statuses</option>
                    <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="in_progress" {{ request('status') == 'in_progress' ? 'selected' : '' }}>In Progress</option>
                    <option value="completed" {{ request('status') == 'completed' ? 'selected' : '' }}>Completed</option>
                    <option value="rejected" {{ request('status') == 'rejected' ? 'selected' : '' }}>Rejected</option>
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

            {{-- Action Buttons --}}
            <div class="md:col-span-2 lg:col-span-3 flex gap-2">
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-md transition duration-150">
                    Apply Filters
                </button>
                <a href="{{ route('reports.index') }}" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-md transition duration-150">
                    Reset Filters
                </a>
                <a href="{{ route('reports.export', request()->all()) }}" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-md transition duration-150 ml-auto">
                    Export to Excel
                </a>
            </div>
        </form>
    </div>

    {{-- Statistics Cards --}}
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
        {{-- Total Transactions --}}
        <div class="bg-white rounded-lg shadow-md p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">Total Transactions</p>
                    <p class="text-3xl font-bold text-gray-900 mt-2">{{ $stats['total_transactions'] }}</p>
                </div>
                <div class="bg-blue-100 rounded-full p-3">
                    <svg class="w-8 h-8 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                    </svg>
                </div>
            </div>
        </div>

        {{-- Transaction Creators --}}
        <div class="bg-white rounded-lg shadow-md p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">Transaction Creators</p>
                    <p class="text-3xl font-bold text-gray-900 mt-2">{{ $stats['unique_requesters'] }}</p>
                </div>
                <div class="bg-purple-100 rounded-full p-3">
                    <svg class="w-8 h-8 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path>
                    </svg>
                </div>
            </div>
        </div>

        {{-- Completed Transactions --}}
        <div class="bg-white rounded-lg shadow-md p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">Completed</p>
                    <p class="text-3xl font-bold text-gray-900 mt-2">{{ $stats['status_counts']['completed'] ?? 0 }}</p>
                </div>
                <div class="bg-green-100 rounded-full p-3">
                    <svg class="w-8 h-8 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                </div>
            </div>
        </div>

        {{-- Pending Transactions --}}
        <div class="bg-white rounded-lg shadow-md p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">Pending</p>
                    <p class="text-3xl font-bold text-gray-900 mt-2">{{ $stats['status_counts']['pending'] ?? 0 }}</p>
                </div>
                <div class="bg-yellow-100 rounded-full p-3">
                    <svg class="w-8 h-8 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                </div>
            </div>
        </div>
    </div>

    {{-- Transactions by Type --}}
    <div class="bg-white rounded-lg shadow-md p-6 mb-8">
        <h2 class="text-xl font-semibold text-gray-900 mb-4">Transactions by Type</h2>
        <div class="space-y-4">
            @forelse($stats['type_counts'] as $typeName => $count)
                <div class="flex items-center justify-between p-4 bg-gray-50 rounded-lg">
                    <div class="flex-1">
                        <h3 class="font-medium text-gray-900">{{ $typeName }}</h3>
                        <div class="mt-2 w-full bg-gray-200 rounded-full h-2">
                            <div class="bg-blue-600 h-2 rounded-full" style="width: {{ $stats['total_transactions'] > 0 ? ($count / $stats['total_transactions'] * 100) : 0 }}%"></div>
                        </div>
                    </div>
                    <div class="ml-4">
                        <span class="text-2xl font-bold text-gray-900">{{ $count }}</span>
                    </div>
                </div>
            @empty
                <p class="text-gray-500 text-center py-4">No transactions found</p>
            @endforelse
        </div>
    </div>

    {{-- Transactions by Department --}}
    <div class="bg-white rounded-lg shadow-md p-6 mb-8">
        <h2 class="text-xl font-semibold text-gray-900 mb-4">Transactions by Department</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            @forelse($stats['department_counts'] as $deptName => $count)
                <div class="p-4 bg-gradient-to-br from-blue-50 to-purple-50 rounded-lg border border-gray-200">
                    <h3 class="font-medium text-gray-900">{{ $deptName }}</h3>
                    <p class="text-3xl font-bold text-blue-600 mt-2">{{ $count }}</p>
                    <p class="text-sm text-gray-600 mt-1">transactions</p>
                </div>
            @empty
                <p class="text-gray-500 text-center py-4 col-span-3">No data available</p>
            @endforelse
        </div>
    </div>

    {{-- Quick Links by Transaction Type --}}
    <div class="bg-white rounded-lg shadow-md p-6 mb-8">
        <h2 class="text-xl font-semibold text-gray-900 mb-4">Reports by Transaction Type</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach($transactionTypes as $type)
                <a href="{{ route('reports.show', $type->slug) }}" class="block bg-gradient-to-br from-blue-50 to-indigo-50 rounded-lg p-4 border-2 border-blue-200 hover:border-blue-400 transition duration-150">
                    <div class="flex items-center">
                        <div class="bg-blue-500 rounded-full p-2">
                            <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                            </svg>
                        </div>
                        <div class="ml-3">
                            <h3 class="font-semibold text-gray-900 text-sm">{{ $type->name }}</h3>
                            <p class="text-xs text-gray-600 mt-1">View detailed report</p>
                        </div>
                    </div>
                </a>
            @endforeach
        </div>
    </div>

    {{-- Completed Transactions Details --}}
    @if(isset($stats['completed_transactions']) && $stats['completed_transactions']->count() > 0)
    <div class="bg-white rounded-lg shadow-md p-6">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-xl font-semibold text-gray-900">Completed Transactions Details</h2>
            <span class="text-sm text-gray-600">Showing latest {{ $stats['completed_transactions']->count() }} completed transactions</span>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Transaction Code</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">TS#</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Workflow Name</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Requested By</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Workflow Route</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Assigned Staff</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Last Step Dept</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Revision #</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Resubmits</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Completed At</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @foreach($stats['completed_transactions'] as $transaction)
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3 text-sm font-medium text-gray-900">
                            {{ $transaction->transaction_code }}
                        </td>
                        <td class="px-4 py-3 text-sm text-gray-900">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                {{ $transaction->workflow_id ?? 'N/A' }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-sm text-gray-900">
                            {{ $transaction->workflow?->transactionType?->name ?? 'N/A' }}
                        </td>
                        <td class="px-4 py-3 text-sm text-gray-900">
                            @if($transaction->requestedByStaff)
                                <div class="text-sm text-gray-900">{{ $transaction->requestedByStaff->full_name }}</div>
                                <div class="text-xs text-gray-500">Staff</div>
                            @elseif($transaction->creator)
                                <div class="text-sm text-gray-900">{{ $transaction->creator->name }}</div>
                                <div class="text-xs text-gray-500">{{ $transaction->creator->employee_id }}</div>
                            @else
                                <span class="text-gray-400">N/A</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-sm text-gray-600">
                            @php
                                $routeDepartments = $transaction->getWorkflowRouteDepartments();
                            @endphp
                            @if(!empty($routeDepartments))
                                <div class="flex flex-wrap gap-1">
                                    @foreach($routeDepartments as $index => $dept)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-purple-100 text-purple-800">
                                            {{ $index + 1 }}. {{ $dept }}
                                        </span>
                                    @endforeach
                                </div>
                            @else
                                <span class="text-gray-400">No route defined</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-sm text-gray-900">
                            {{ $transaction->assignStaff?->full_name ?? 'Not Assigned' }}
                        </td>
                        <td class="px-4 py-3 text-sm text-gray-900">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                {{ $transaction->getLastStepDepartment() ?? 'N/A' }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-sm text-center">
                            <span class="inline-flex items-center justify-center w-8 h-8 rounded-full {{ $transaction->revision_number > 0 ? 'bg-orange-100 text-orange-800' : 'bg-gray-100 text-gray-600' }} font-semibold">
                                {{ $transaction->revision_number ?? 0 }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-sm text-center">
                            @php
                                $resubmitCount = $transaction->getResubmitCount();
                            @endphp
                            <span class="inline-flex items-center justify-center w-8 h-8 rounded-full {{ $resubmitCount > 0 ? 'bg-red-100 text-red-800' : 'bg-gray-100 text-gray-600' }} font-semibold">
                                {{ $resubmitCount }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-sm text-gray-600">
                            {{ $transaction->completed_at?->format('M d, Y H:i') ?? 'N/A' }}
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif
</div>
@endsection

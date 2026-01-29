@extends('layouts.app')

@section('content')
    <div class="mx-auto px-4 sm:px-6 lg:px-8 py-8">
        {{-- Page Header --}}
        <div class="mb-8">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-3xl font-bold text-gray-900">
                        @if ($transactionType)
                            {{ $transactionType->name }} Report
                        @else
                            Detailed Transaction Report
                        @endif
                    </h1>
                    <p class="mt-2 text-sm text-gray-600">View detailed transaction data and requesters</p>
                </div>
                <a href="{{ route('reports.index') }}"
                    class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-md transition duration-150">
                    Back to Reports
                </a>
            </div>
        </div>

        {{-- Filters Section --}}
        <div class="bg-white rounded-lg shadow-md p-6 mb-6">
            <h2 class="text-xl font-semibold text-gray-900 mb-4">Filters</h2>
            <form method="GET"
                action="{{ $transactionType ? route('reports.show', $transactionType->slug) : route('reports.show', 'all') }}"
                class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                {{-- Transaction Type Filter (only show if not specific type) --}}
                @if (!$transactionType)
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
                @endif

                {{-- Department Filter --}}
                <div>
                    <label for="department_id" class="block text-sm font-medium text-gray-700 mb-1">Department</label>
                    <select name="department_id" id="department_id"
                        class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        <option value="">All Departments</option>
                        @foreach ($departments as $department)
                            <option value="{{ $department->id }}"
                                {{ request('department_id') == $department->id ? 'selected' : '' }}>
                                {{ $department->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Status Filter --}}
                <div>
                    <label for="status" class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                    <select name="status" id="status"
                        class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        <option value="">All Statuses</option>
                        <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>Pending</option>
                        <option value="in_progress" {{ request('status') == 'in_progress' ? 'selected' : '' }}>In Progress
                        </option>
                        <option value="completed" {{ request('status') == 'completed' ? 'selected' : '' }}>Completed
                        </option>
                        <option value="rejected" {{ request('status') == 'rejected' ? 'selected' : '' }}>Rejected</option>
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

                {{-- Action Buttons --}}
                <div class="md:col-span-2 lg:col-span-3 flex gap-2">
                    <button type="submit"
                        class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-md transition duration-150">
                        Apply Filters
                    </button>
                    <a href="{{ $transactionType ? route('reports.show', $transactionType->slug) : route('reports.show', 'all') }}"
                        class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-md transition duration-150">
                        Reset Filters
                    </a>
                    <a href="{{ route('reports.export', request()->all()) }}"
                        class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-md transition duration-150 ml-auto">
                        Export to Excel
                    </a>
                </div>
            </form>
        </div>

        {{-- Requesters List --}}
        @if ($requestersList->isNotEmpty())
            <div class="bg-white rounded-lg shadow-md p-6 mb-6">
                <h2 class="text-xl font-semibold text-gray-900 mb-4">
                    Requesters ({{ $requestersList->count() }})
                </h2>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    @foreach ($requestersList as $requesterData)
                        @if ($requesterData['user'])
                            <div class="p-4 bg-gradient-to-br from-blue-50 to-purple-50 rounded-lg border border-gray-200">
                                <div class="flex items-center">
                                    <div class="flex-shrink-0">
                                        <div
                                            class="w-12 h-12 bg-blue-600 rounded-full flex items-center justify-center text-white font-bold">
                                            {{ strtoupper(substr($requesterData['user']->name, 0, 2)) }}
                                        </div>
                                    </div>
                                    <div class="ml-4 flex-1">
                                        <h3 class="font-semibold text-gray-900">{{ $requesterData['user']->name }}</h3>
                                        <p class="text-sm text-gray-600">{{ $requesterData['user']->employee_id }}</p>
                                        @if ($requesterData['department'])
                                            <p class="text-xs text-gray-500">{{ $requesterData['department']->name }}</p>
                                        @endif
                                    </div>
                                    <div class="text-right">
                                        <span
                                            class="text-2xl font-bold text-blue-600">{{ $requesterData['request_count'] }}</span>
                                        <p class="text-xs text-gray-600">requests</p>
                                    </div>
                                </div>
                            </div>
                        @endif
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Transactions Table --}}
        <div class="bg-white rounded-lg shadow-md overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200">
                <h2 class="text-xl font-semibold text-gray-900">
                    Transactions ({{ $transactions->total() }})
                </h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th scope="col"
                                class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">TS#
                            </th>

                            <th scope="col"
                                class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Transaction Code</th>
                            <th scope="col"
                                class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Type
                            </th>
                            <th scope="col"
                                class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Requested By</th>
                            <th scope="col"
                                class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Workflow Route</th>
                            <th scope="col"
                                class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Department</th>
                            <th scope="col"
                                class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Last
                                Step Dept</th>
                            <th scope="col"
                                class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Revision #</th>
                            <th scope="col"
                                class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Resubmits</th>
                            <th scope="col"
                                class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Status</th>
                            <th scope="col"
                                class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Created Date</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($transactions as $transaction)
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span
                                        class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                        {{ $transaction->workflow_id ?? 'N/A' }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm font-medium text-gray-900">{{ $transaction->transaction_code }}
                                    </div>
                                </td>

                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm text-gray-900">{{ $transaction->transactionType->name ?? 'N/A' }}
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    @if ($transaction->requestedByStaff)
                                        <div class="text-sm text-gray-900">{{ $transaction->requestedByStaff->full_name }}
                                        </div>
                                        <div class="text-xs text-gray-500">Staff</div>
                                    @elseif($transaction->creator)
                                        <div class="text-sm text-gray-900">{{ $transaction->creator->name }}</div>
                                        <div class="text-xs text-gray-500">{{ $transaction->creator->employee_id ?? '' }}
                                        </div>
                                    @else
                                        <span class="text-gray-400">N/A</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4">
                                    @php
                                        $routeDepartments = $transaction->getWorkflowRouteDepartments();
                                    @endphp
                                    @if (!empty($routeDepartments))
                                        <div class="flex flex-wrap gap-1">
                                            @foreach ($routeDepartments as $index => $dept)
                                                <span
                                                    class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-purple-100 text-purple-800">
                                                    {{ $index + 1 }}. {{ $dept }}
                                                </span>
                                            @endforeach
                                        </div>
                                    @else
                                        <span class="text-gray-400 text-sm">No route</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm text-gray-900">{{ $transaction->department->name ?? 'N/A' }}</div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span
                                        class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                        {{ $transaction->getLastStepDepartment() ?? 'N/A' }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-center">
                                    <span
                                        class="inline-flex items-center justify-center w-8 h-8 rounded-full {{ $transaction->revision_number > 0 ? 'bg-orange-100 text-orange-800' : 'bg-gray-100 text-gray-600' }} font-semibold">
                                        {{ $transaction->revision_number ?? 0 }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-center">
                                    @php
                                        $resubmitCount = $transaction->getResubmitCount();
                                    @endphp
                                    <span
                                        class="inline-flex items-center justify-center w-8 h-8 rounded-full {{ $resubmitCount > 0 ? 'bg-red-100 text-red-800' : 'bg-gray-100 text-gray-600' }} font-semibold">
                                        {{ $resubmitCount }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span
                                        class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full
                                {{ $transaction->transaction_status == 'completed' ? 'bg-green-100 text-green-800' : '' }}
                                {{ $transaction->transaction_status == 'pending' ? 'bg-yellow-100 text-yellow-800' : '' }}
                                {{ $transaction->transaction_status == 'in_progress' ? 'bg-blue-100 text-blue-800' : '' }}
                                {{ $transaction->transaction_status == 'rejected' ? 'bg-red-100 text-red-800' : '' }}">
                                        {{ ucfirst(str_replace('_', ' ', $transaction->transaction_status)) }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    {{ $transaction->created_at->format('M d, Y') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="11" class="px-6 py-8 text-center text-gray-500">
                                    No transactions found matching the selected filters.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Pagination --}}
            @if ($transactions->hasPages())
                <div class="px-6 py-4 border-t border-gray-200">
                    {{ $transactions->links() }}
                </div>
            @endif
        </div>

        {{-- Completed Transactions Details --}}
        @if (isset($completedTransactions) && $completedTransactions->count() > 0)
            <div class="bg-white rounded-lg shadow-md p-6 mt-6">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-xl font-semibold text-gray-900">Completed Transactions Details</h2>
                    <span class="text-sm text-gray-600">Showing latest {{ $completedTransactions->count() }} completed
                        transactions</span>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Transaction Code</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    TS#</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Workflow Name</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Requested By</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Workflow Route</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Assigned Staff</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Last Step Dept</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Revision #</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Resubmits</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Completed At</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @foreach ($completedTransactions as $transaction)
                                <tr class="hover:bg-gray-50">
                                    <td class="px-4 py-3 text-sm font-medium text-gray-900">
                                        {{ $transaction->transaction_code }}
                                    </td>
                                    <td class="px-4 py-3 text-sm text-gray-900">
                                        <span
                                            class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                            {{ $transaction->workflow_id ?? 'N/A' }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-sm text-gray-900">
                                        {{ $transaction->workflow?->transactionType?->name ?? 'N/A' }}
                                    </td>
                                    <td class="px-4 py-3 text-sm text-gray-900">
                                        @if ($transaction->requestedByStaff)
                                            <div class="text-sm text-gray-900">
                                                {{ $transaction->requestedByStaff->full_name }}</div>
                                            <div class="text-xs text-gray-500">Staff</div>
                                        @elseif($transaction->creator)
                                            <div class="text-sm text-gray-900">{{ $transaction->creator->name }}</div>
                                            <div class="text-xs text-gray-500">{{ $transaction->creator->employee_id }}
                                            </div>
                                        @else
                                            <span class="text-gray-400">N/A</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-sm text-gray-600">
                                        @php
                                            $routeDepartments = $transaction->getWorkflowRouteDepartments();
                                        @endphp
                                        @if (!empty($routeDepartments))
                                            <div class="flex flex-wrap gap-1">
                                                @foreach ($routeDepartments as $index => $dept)
                                                    <span
                                                        class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-purple-100 text-purple-800">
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
                                        <span
                                            class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                            {{ $transaction->getLastStepDepartment() ?? 'N/A' }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-sm text-center">
                                        <span
                                            class="inline-flex items-center justify-center w-8 h-8 rounded-full {{ $transaction->revision_number > 0 ? 'bg-orange-100 text-orange-800' : 'bg-gray-100 text-gray-600' }} font-semibold">
                                            {{ $transaction->revision_number ?? 0 }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-sm text-center">
                                        @php
                                            $resubmitCount = $transaction->getResubmitCount();
                                        @endphp
                                        <span
                                            class="inline-flex items-center justify-center w-8 h-8 rounded-full {{ $resubmitCount > 0 ? 'bg-red-100 text-red-800' : 'bg-gray-100 text-gray-600' }} font-semibold">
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

@props([
    'route' => 'transactions.list',
    'title' => 'Filter Transactions',
    'tab' => null,
])

<x-card class="mb-6">
    <div class="flex items-center gap-2 mb-4 pb-4 border-b">
        <i data-lucide="list-filter" class="w-5 h-5 text-primary"></i>
        <h3 class="text-lg font-semibold">{{ $title }}</h3>
    </div>
    <form method="GET" action="{{ route($route) }}"
        class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
        @if ($tab)
            <input type="hidden" name="tab" value="{{ $tab }}" />
        @endif

        <div>
            <label for="workflow_id" class="block text-sm font-medium text-gray-700 mb-2">
                TS# (Workflow ID)
            </label>
            <input type="text" id="workflow_id" name="workflow_id" value="{{ request('workflow_id') }}"
                placeholder="e.g., TS0001..."
                class="input" />
        </div>

        <div>
            <label for="transaction_code" class="block text-sm font-medium text-gray-700 mb-2">
                Document Tracking Number
            </label>
            <input type="text" id="transaction_code" name="transaction_code"
                value="{{ request('transaction_code') }}" placeholder="Search by code..."
                class="input" />
        </div>

        <div>
            <label for="transaction_type" class="block text-sm font-medium text-gray-700 mb-2">
                Transaction Type
            </label>
            <input type="text" id="transaction_type" name="transaction_type"
                value="{{ request('transaction_type') }}" placeholder="Filter by type..."
                class="input" />
        </div>

        <div>
            <label for="date_from" class="block text-sm font-medium text-gray-700 mb-2">From Date</label>
            <input type="date" id="date_from" name="date_from" value="{{ request('date_from') }}"
                class="input" />
        </div>

        <div>
            <label for="date_to" class="block text-sm font-medium text-gray-700 mb-2">To Date</label>
            <input type="date" id="date_to" name="date_to" value="{{ request('date_to') }}"
                class="input" />
        </div>

        <div class="flex gap-2 items-end">
            <button type="submit"
                class="btn btn-primary btn-sm">
                <i data-lucide="search" class="w-4 h-4 mr-2"></i>
                Filter
            </button>
            @if (request('date_from') || request('date_to') || request('transaction_code') || request('transaction_type') || request('workflow_id'))
                <a href="{{ route($route, ['tab' => $tab]) }}"
                    class="btn btn-ghost btn-sm">
                    <i data-lucide="x" class="w-4 h-4 mr-2"></i>
                    Clear
                </a>
            @endif
        </div>
    </form>
</x-card>

@extends('layouts.app')

@section('title', 'Transactions List')

@section('content')
    <x-container>
        {{-- Header with Tabs --}}
        <div>
            <div class="flex flex-col lg:flex-row justify-between items-start lg:items-end mb-4">
                <div>
                    <h1 class="text-3xl font-bold">Documents List</h1>
                    <p class="text-gray-600 mt-1">Track and manage your submitted transactions</p>
                </div>

                @if (!Auth::user()->isAdmin())
                    <div class="flex gap-2">
                        <a href="{{ route('transactions.create') }}"
                            class="inline-flex items-center px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white font-medium rounded-lg transition-colors">
                            <i data-lucide="plus" class="w-4 h-4 mr-2"></i>
                            New Transaction
                        </a>
                    </div>
                @endif
            </div>

            {{-- Tabs --}}
            <x-transactions.tabs :tab="$tab" :stats="$stats" />
        </div>

        {{-- Filter Section --}}
        <x-filter-section
            title="Filter Transactions"
            :filters="[
                [
                    'id' => 'workflow_id',
                    'label' => 'TS# (Workflow ID)',
                    'type' => 'text',
                    'placeholder' => 'e.g., TS0001...',
                ],
                [
                    'id' => 'transaction_code',
                    'label' => 'Document Tracking Number',
                    'type' => 'text',
                    'placeholder' => 'Search by code...'
                ],
                [
                    'id' => 'transaction_type',
                    'label' => 'Transaction Type',
                    'type' => 'text',
                    'placeholder' => 'Filter by type...'
                ],
                [
                    'id' => 'date_from',
                    'label' => 'From Date',
                    'type' => 'date',
                ],
                [
                    'id' => 'date_to',
                    'label' => 'To Date',
                    'type' => 'date',
                ],
            ]"
            :showActiveFilters="true"
            :showResultsCount="false"
        />

        {{-- Transactions Table --}}
        <x-card class="overflow-hidden">
            @if ($transactions->isEmpty())
                <div class="text-center py-12">
                    <i data-lucide="inbox" class="w-16 h-16 mx-auto text-gray-400 mb-4"></i>
                    <h3 class="text-lg font-semibold text-gray-900 mb-2">No transactions found</h3>
                    <p class="text-gray-600">There are no transactions matching your current filters.</p>
                </div>
            @else
                <x-data-table
                    :headers="['TS#', 'Code', 'Type', 'Classification', 'Time Method', 'Requested By', 'Workflow', 'Status', 'Current Step', 'Urgency', 'Created', 'Due Date', 'Process Time', 'Actions']"
                >
                    @foreach ($transactions as $transaction)
                        <x-transactions.table-row
                            :transaction="$transaction"
                            :tab="$tab"
                            :classificationLabels="$classificationLabels"
                            :timeCalculationLabels="$timeCalculationLabels"
                        />
                    @endforeach
                </x-data-table>
            @endif

            {{-- Pagination --}}
            <div class="mt-4">
                {{ $transactions->links() }}
            </div>
        </x-card>
    </x-container>

    {{-- Modals --}}
    <x-transactions.confirm-receive-modal />
    <x-transactions.return-to-skipped-modal />
    <x-transactions.reminder-modal />
@endsection

@push('scripts')
    @vite('resources/js/transactions-list.js')
@endpush


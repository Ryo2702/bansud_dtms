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

        {{-- Filter Form --}}
        @include('transactions.partials._filter_form', ['tab' => $tab])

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
                    :headers="['TS#', 'Document Tracking Number', 'Type', 'Classification', 'Requested By', 'Status', 'Current Step', 'Urgency', 'Created', 'Process Time', 'Actions']"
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
    <x-transactions.reminder-modal />
    <x-transactions.creator-resubmit-modal />

    {{-- Reviewer Receive Modals (for returned-to-origin and general reviewer receipt from the list view) --}}
    <x-receive-modal
        id="receiveModal"
        title="Confirm Receipt of Transaction"
        type="received"
        icon="package-check"
        iconColor="green"
        hasReceiverSelection="true"
    >
        <x-slot:warning>
            <ul class="list-disc list-inside space-y-1">
                <li>The review timer will start immediately after receiving</li>
                <li>You must complete the review before the deadline</li>
                <li>This action cannot be undone</li>
            </ul>
        </x-slot:warning>
        By clicking "Confirm Receipt", you acknowledge that you have received this transaction and the review
        timer will begin.
    </x-receive-modal>

    <x-receive-modal
        id="notReceivedModal"
        title="Mark as Not Received"
        type="not_received"
        icon="package-x"
        iconColor="red"
    >
        This transaction will be marked as not received. The review timer will <strong>not start</strong>
        until the transaction is marked as received.<br><br>
        Are you sure you want to mark this transaction as not received?
    </x-receive-modal>
@endsection

@push('scripts')
    @vite('resources/js/transactions-list.js')
@endpush


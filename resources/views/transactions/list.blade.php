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

                <div class="flex gap-2">
                    <a href="{{ route('transactions.create') }}"
                        class="inline-flex items-center px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white font-medium rounded-lg transition-colors">
                        <i data-lucide="plus" class="w-4 h-4 mr-2"></i>
                        New Transaction
                    </a>
                </div>
            </div>

            {{-- Tabs --}}
            <div class="border-b border-gray-200">
                <nav class="flex space-x-1 overflow-x-auto" aria-label="Tabs">
                    <a href="{{ route('transactions.my', ['tab' => 'all']) }}"
                        class="whitespace-nowrap px-4 py-3 text-sm font-medium border-b-2 transition-colors inline-flex items-center gap-2 {{ $tab === 'all' ? 'border-blue-600 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}">
                        All
                        <span class="inline-flex items-center justify-center px-2 py-0.5 text-xs font-bold text-white bg-gray-400 rounded-full">{{ $stats['all'] ?? 0 }}</span>
                    </a>
                    <a href="{{ route('transactions.my', ['tab' => 'in_progress']) }}"
                        class="whitespace-nowrap px-4 py-3 text-sm font-medium border-b-2 transition-colors inline-flex items-center gap-2 {{ $tab === 'in_progress' ? 'border-blue-600 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}">
                        In Progress
                        <span class="inline-flex items-center justify-center px-2 py-0.5 text-xs font-bold text-white {{ ($stats['in_progress'] ?? 0) > 0 ? 'bg-blue-500' : 'bg-gray-400' }} rounded-full">{{ $stats['in_progress'] ?? 0 }}</span>
                    </a>
                    <a href="{{ route('transactions.my', ['tab' => 'rejected']) }}"
                        class="whitespace-nowrap px-4 py-3 text-sm font-medium border-b-2 transition-colors inline-flex items-center gap-2 {{ $tab === 'rejected' ? 'border-blue-600 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}">
                        Resubmission
                        <span class="inline-flex items-center justify-center px-2 py-0.5 text-xs font-bold text-white {{ ($stats['rejected'] ?? 0) > 0 ? 'bg-red-500' : 'bg-gray-400' }} rounded-full">{{ $stats['rejected'] ?? 0 }}</span>
                    </a>
                    <a href="{{ route('transactions.my', ['tab' => 'pending_receipt']) }}"
                        class="whitespace-nowrap px-4 py-3 text-sm font-medium border-b-2 transition-colors inline-flex items-center gap-2 {{ $tab === 'pending_receipt' ? 'border-blue-600 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}">
                        On Receive
                        <span class="inline-flex items-center justify-center px-2 py-0.5 text-xs font-bold text-white {{ ($stats['pending_receipt'] ?? 0) > 0 ? 'bg-yellow-500' : 'bg-gray-400' }} rounded-full">{{ $stats['pending_receipt'] ?? 0 }}</span>
                    </a>
                    <a href="{{ route('transactions.my', ['tab' => 'completed']) }}"
                        class="whitespace-nowrap px-4 py-3 text-sm font-medium border-b-2 transition-colors inline-flex items-center gap-2 {{ $tab === 'completed' ? 'border-blue-600 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}">
                        Completed
                        <span class="inline-flex items-center justify-center px-2 py-0.5 text-xs font-bold text-white {{ ($stats['completed'] ?? 0) > 0 ? 'bg-green-500' : 'bg-gray-400' }} rounded-full">{{ $stats['completed'] ?? 0 }}</span>
                    </a>
                    <a href="{{ route('transactions.my', ['tab' => 'cancelled']) }}"
                        class="whitespace-nowrap px-4 py-3 text-sm font-medium border-b-2 transition-colors inline-flex items-center gap-2 {{ $tab === 'cancelled' ? 'border-blue-600 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}">
                        Cancelled
                        <span class="inline-flex items-center justify-center px-2 py-0.5 text-xs font-bold text-white bg-gray-400 rounded-full">{{ $stats['cancelled'] ?? 0 }}</span>
                    </a>
                </nav>
            </div>
        </div>

        {{-- Date Filter Section --}}
        <x-card class="mb-6">
            <div class="flex items-center gap-2 mb-4 pb-4 border-b">
                <i data-lucide="list-filter" class="w-5 h-5 text-primary"></i>
                <h3 class="text-lg font-semibold">Filter Transactions</h3>
            </div>
            <form method="GET" action="{{ route('transactions.my') }}"
                class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                <input type="hidden" name="tab" value="{{ $tab }}" />
                <div>
                    <label for="workflow_id" class="block text-sm font-medium text-gray-700">
                        TS# (Workflow ID)
                    </label>
                    <input type="text" id="workflow_id" name="workflow_id" value="{{ request('workflow_id') }}"
                        placeholder="e.g., TS0001..."
                        class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent" />
                </div>
                <div>
                    <label for="transaction_code" class="block text-sm font-medium text-gray-700">
                        Transaction Code
                    </label>
                    <input type="text" id="transaction_code" name="transaction_code"
                        value="{{ request('transaction_code') }}" placeholder="Search by code..."
                        class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent" />
                </div>
                <div>
                    <label for="transaction_type" class="block text-sm font-medium text-gray-700">
                        Transaction Type
                    </label>
                    <input type="text" id="transaction_type" name="transaction_type"
                        value="{{ request('transaction_type') }}" placeholder="Filter by type..."
                        class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent" />
                </div>
                <div>
                    <label for="date_from" class="block text-sm font-medium text-gray-700">From Date</label>
                    <input type="date" id="date_from" name="date_from" value="{{ request('date_from') }}"
                        class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent" />
                </div>
                <div>
                    <label for="date_to" class="block text-sm font-medium text-gray-700">To Date</label>
                    <input type="date" id="date_to" name="date_to" value="{{ request('date_to') }}"
                        class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent" />
                </div>
                <div class="flex gap-2 items-end">
                    <button type="submit"
                        class="inline-flex items-center px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-lg transition-colors">
                        <i data-lucide="search" class="w-4 h-4 mr-2"></i>
                        Filter
                    </button>
                    @if (request('date_from') ||
                            request('date_to') ||
                            request('transaction_code') ||
                            request('transaction_type') ||
                            request('workflow_id'))
                        <a href="{{ route('transactions.my', ['tab' => $tab]) }}"
                            class="inline-flex items-center px-3 py-2 border border-gray-300 text-gray-700 text-sm font-medium rounded-lg hover:bg-gray-100">
                            <i data-lucide="x" class="w-4 h-4"></i>
                        </a>
                    @endif
                </div>
            </form>
        </x-card>

        {{-- Rejected Transactions Alert --}}
        @if ($stats['rejected'] > 0)
            <div class="mb-6 bg-red-50 border-l-4 border-red-500 p-4 rounded-lg shadow-sm">
                <div class="flex items-start gap-3">
                    <i data-lucide="alert-circle" class="w-6 h-6 text-red-600 flex-shrink-0 mt-0.5"></i>
                    <div class="flex-1">
                        <h3 class="text-lg font-semibold text-red-800 mb-1">
                            {{ $stats['rejected'] }} {{ Str::plural('Transaction', $stats['rejected']) }} Requires
                            Attention
                        </h3>
                        <p class="text-sm text-red-700 mb-3">
                            You have transactions that have been rejected and returned to you for corrections. Please review
                            the rejection reasons and resubmit after making the necessary changes.
                        </p>
                        <a href="{{ route('transactions.my', ['tab' => 'rejected']) }}"
                            class="inline-flex items-center px-4 py-2 bg-red-600 hover:bg-red-700 text-white text-sm font-medium rounded-lg transition-colors">
                            <i data-lucide="clipboard-list" class="w-4 h-4 mr-2"></i>
                            View Rejected Documents
                        </a>
                    </div>
                </div>
            </div>
        @endif

        {{-- Transactions Table --}}
        <x-card>
            @if ($transactions->isEmpty())
                <div class="p-8 text-center text-gray-500">
                    <i data-lucide="file-text" class="w-12 h-12 mx-auto mb-4"></i>
                    <p class="text-lg font-medium">No transactions yet.</p>
                </div>
            @else
                <x-data-table :headers="[
                    ['label' => 'ID', 'key' => 'id', 'sortable' => true],
                    ['label' => 'TS#', 'key' => 'workflow_id', 'sortable' => true],
                    ['label' => 'Document Track #', 'key' => 'transaction_code', 'sortable' => true],
                    ['label' => 'Transaction Type'],
                    ['label' => 'Requester'],
                    ['label' => 'Workflow'],
                    ['label' => 'Status', 'key' => 'status', 'sortable' => true],
                    ['label' => 'Current Step'],
                    ['label' => 'Urgency', 'key' => 'urgency', 'sortable' => true],
                    ['label' => 'Created', 'key' => 'created_at', 'sortable' => true],
                    ['label' => 'Due Date', 'key' => 'due_date', 'sortable' => true],
                    ['label' => 'Actions'],
                ]" emptyMessage="You haven't created any transactions yet."
                    emptyIcon="file-text">
                    @foreach ($transactions as $transaction)
                        <tr class="hover:bg-gray-50 {{ str_starts_with($transaction->current_state, 'returned_to_') ? 'bg-red-50 border-l-4 border-l-red-500' : '' }}">
                            {{-- ID --}}
                            <td class="px-4 py-3">
                                <span class="text-sm text-gray-600">#{{ $transaction->id }}</span>
                            </td>

                            {{-- TS# --}}
                            <td class="px-4 py-3">
                                <span class="font-mono font-semibold text-gray-700">{{ $transaction->workflow_id ?? 'N/A' }}</span>
                                @if (str_starts_with($transaction->current_state, 'returned_to_'))
                                    <div class="mt-1">
                                        <span class="inline-flex items-center px-2 py-1 text-xs font-semibold text-red-800 bg-red-100 rounded-full">
                                            <i data-lucide="alert-circle" class="w-3 h-3 mr-1"></i>
                                            Action Required
                                        </span>
                                    </div>
                                @endif
                            </td>

                            {{-- Transaction Code --}}
                            <td class="px-4 py-3">
                                <a href="{{ route('transactions.show', $transaction) }}" class="font-mono text-sm text-blue-600 hover:underline">
                                    {{ $transaction->transaction_code }}
                                </a>
                            </td>

                            {{-- Transaction Type --}}
                            <td class="px-4 py-3">
                                <div class="font-medium text-sm">
                                    {{ $transaction->workflow->transaction_name ?? ($transaction->transactionType->name ?? 'N/A') }}
                                </div>
                            </td>

                            {{-- Requested By --}}
                            <td class="px-4 py-3">
                                @if ($transaction->requested_by_staff_id && $transaction->requestedByStaff)
                                    <div class="font-medium text-sm">{{ $transaction->requestedByStaff->full_name }}</div>
                                    <div class="text-xs text-gray-500">{{ $transaction->requestedByStaff->position ?? $transaction->requestedByStaff->role }}</div>
                                @elseif ($transaction->requester)
                                    <div class="font-medium text-sm">{{ $transaction->requester->name }}</div>
                                    <div class="text-xs text-gray-500">{{ $transaction->requester->email }}</div>
                                @else
                                    <div class="font-medium text-sm">{{ $transaction->creator->name ?? 'N/A' }}</div>
                                    <div class="text-xs text-gray-500">{{ $transaction->creator->email ?? '' }}</div>
                                @endif
                            </td>

                            {{-- Workflow --}}
                            <td class="px-4 py-3">
                                @if ($transaction->current_workflow_step !== null)
                                    @php
                                        $workflowSteps = $transaction->workflow_snapshot['steps'] ?? $transaction->workflow->getWorkflowSteps();
                                        $totalSteps = count($workflowSteps);

                                        // For returned transactions, show the step where it was rejected (not decremented)
                                        $displayStep = $transaction->current_workflow_step;
                                        if (str_starts_with($transaction->current_state, 'returned_to_')) {
                                            $lastRejectedReviewer = $transaction->reviewers()
                                                ->where('status', 're_submit')
                                                ->latest('reviewed_at')
                                                ->first();

                                            if ($lastRejectedReviewer && $lastRejectedReviewer->department_id) {
                                                // Find which step this department is at
                                                foreach ($workflowSteps as $stepIndex => $step) {
                                                    if ($step['department_id'] == $lastRejectedReviewer->department_id) {
                                                        $displayStep = $stepIndex + 1; // Convert to 1-indexed
                                                        break;
                                                    }
                                                }
                                            }
                                        }
                                    @endphp
                                    <div class="text-sm">
                                        <span class="font-medium">{{ $displayStep }}</span> / {{ $totalSteps }}
                                        @if (str_starts_with($transaction->current_state, 'returned_to_'))
                                            <div class="text-xs text-red-600 mt-1">
                                                <i data-lucide="corner-down-left" class="w-3 h-3 inline"></i>
                                                Awaiting resubmission
                                            </div>
                                        @endif
                                    </div>
                                    <div class="w-full bg-gray-200 rounded-full h-2 mt-1">
                                        <div class="bg-blue-600 h-2 rounded-full" style="width: {{ ($displayStep / $totalSteps) * 100 }}%"></div>
                                    </div>
                                @else
                                    <span class="text-sm text-gray-500">N/A</span>
                                @endif
                            </td>

                            {{-- Status --}}
                            <td class="px-4 py-3">
                                @php
                                    $statusConfig = [
                                        'in_progress' => ['bg' => 'bg-blue-100', 'text' => 'text-blue-800', 'label' => 'In Progress'],
                                        'completed' => ['bg' => 'bg-green-100', 'text' => 'text-green-800', 'label' => 'Completed'],
                                        'cancelled' => ['bg' => 'bg-gray-100', 'text' => 'text-gray-800', 'label' => 'Cancelled'],
                                    ];

                                    $status = $transaction->transaction_status;
                                    if (str_starts_with($transaction->current_state, 'returned_to_')) {
                                        $config = ['bg' => 'bg-red-100', 'text' => 'text-red-800', 'label' => 'Returned'];
                                    } else {
                                        $config = $statusConfig[$status] ?? ['bg' => 'bg-gray-100', 'text' => 'text-gray-800', 'label' => ucfirst($status)];
                                    }
                                @endphp
                                <span class="inline-flex items-center px-2 py-1 text-xs font-semibold rounded-full {{ $config['bg'] }} {{ $config['text'] }}" data-status="{{ $config['label'] }}">
                                    {{ $config['label'] }}
                                </span>
                            </td>

                            {{-- Current Step --}}
                            <td class="px-4 py-3">
                                @if ($transaction->current_workflow_step !== null && $transaction->department)
                                    <div class="text-sm font-medium">{{ $transaction->department->name }}</div>
                                    @if ($transaction->currentReviewer)
                                        <div class="text-xs text-gray-500">{{ $transaction->currentReviewer->name }}</div>
                                    @endif
                                @else
                                    <span class="text-sm text-gray-500">-</span>
                                @endif
                            </td>

                            {{-- Urgency --}}
                            <td class="px-4 py-3">
                                @php
                                    $urgencyConfig = [
                                        'highly_urgent' => ['bg' => 'bg-red-100', 'text' => 'text-red-800', 'icon' => 'alert-triangle', 'label' => 'Highly Urgent'],
                                        'urgent' => ['bg' => 'bg-orange-100', 'text' => 'text-orange-800', 'icon' => 'alert-circle', 'label' => 'Urgent'],
                                        'normal' => ['bg' => 'bg-blue-100', 'text' => 'text-blue-800', 'icon' => 'info', 'label' => 'Normal'],
                                    ];
                                    $urgency = $transaction->level_of_urgency ?? 'normal';
                                    $urgencyStyle = $urgencyConfig[$urgency] ?? $urgencyConfig['normal'];
                                @endphp
                                <span class="inline-flex items-center px-2 py-1 text-xs font-semibold rounded-full {{ $urgencyStyle['bg'] }} {{ $urgencyStyle['text'] }}" data-urgency="{{ $urgencyStyle['label'] }}">
                                    <i data-lucide="{{ $urgencyStyle['icon'] }}" class="w-3 h-3 mr-1"></i>
                                    {{ $urgencyStyle['label'] }}
                                </span>
                            </td>

                            {{-- Created --}}
                            <td class="px-4 py-3" data-created_at="{{ $transaction->created_at->toIso8601String() }}">
                                <div class="text-sm">{{ $transaction->created_at->format('M d, Y') }}</div>
                                <div class="text-xs text-gray-500">{{ $transaction->created_at->format('h:i A') }}</div>
                            </td>

                            {{-- Due Date --}}
                            <td class="px-4 py-3" data-due_date="{{ $transaction->due_date ? $transaction->due_date->toIso8601String() : '' }}">
                                @if ($transaction->due_date)
                                    <div class="text-sm">{{ $transaction->due_date->format('M d, Y') }}</div>
                                    <div class="text-xs text-gray-500">{{ $transaction->due_date->format('h:i A') }}</div>
                                @else
                                    <span class="text-sm text-gray-500">-</span>
                                @endif
                            </td>

                            {{-- Actions --}}
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-2">
                                    <a href="{{ route('transactions.show', $transaction) }}"
                                       class="inline-flex items-center px-3 py-1 text-xs font-medium text-blue-700 bg-blue-100 rounded-lg hover:bg-blue-200 transition-colors"
                                       title="View Details">
                                        <i data-lucide="eye" class="w-4 h-4 mr-1"></i>
                                        View
                                    </a>

                                    @if (str_starts_with($transaction->current_state, 'returned_to_'))
                                        <form action="{{ route('transactions.creator-resubmit', $transaction) }}" method="POST" class="inline">
                                            @csrf
                                            <button type="submit"
                                                    class="inline-flex items-center px-3 py-1 text-xs font-medium text-white bg-green-600 rounded-lg hover:bg-green-700 transition-colors"
                                                    title="Resubmit Transaction">
                                                <i data-lucide="send" class="w-4 h-4 mr-1"></i>
                                                Resubmit
                                            </button>
                                        </form>
                                    @endif

                                    @if ($tab === 'pending_receipt' && $transaction->transaction_status === 'completed' && $transaction->receiving_status === 'pending')
                                        <button type="button"
                                                onclick="openConfirmReceiveModal({{ $transaction->id }}, '{{ $transaction->transaction_code }}')"
                                                class="inline-flex items-center px-3 py-1 text-xs font-medium text-white bg-green-600 rounded-lg hover:bg-green-700 transition-colors"
                                                title="Confirm Received">
                                            <i data-lucide="package-check" class="w-4 h-4 mr-1"></i>
                                            Confirm Received
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </x-data-table>
            @endif

            {{-- Pagination --}}
            <div class="mt-4">
                {{ $transactions->links() }}
            </div>
        </x-card>
    </x-container>

    {{-- Confirm Receive Modal --}}
    <x-modal id="confirmReceiveModal" title="Confirm Transaction Receipt" size="md">
        <div class="space-y-4">
            <div class="flex items-center gap-3 p-4 bg-green-50 rounded-lg">
                <div class="flex-shrink-0">
                    <i data-lucide="package-check" class="w-10 h-10 text-green-600"></i>
                </div>
                <div>
                    <h4 class="text-sm font-semibold text-green-900">Confirm Receipt</h4>
                    <p class="text-sm text-green-700 mt-1">Are you sure you want to confirm that you have received this transaction?</p>
                </div>
            </div>

            <div class="p-4 bg-gray-50 rounded-lg">
                <div class="text-sm">
                    <span class="font-medium text-gray-700">Transaction Code:</span>
                    <span class="ml-2 font-mono text-gray-900" id="modalTransactionCode">-</span>
                </div>
            </div>

            <div class="bg-blue-50 border-l-4 border-blue-500 p-4 rounded">
                <div class="flex items-start">
                    <i data-lucide="info" class="w-5 h-5 text-blue-600 mt-0.5 mr-3 flex-shrink-0"></i>
                    <p class="text-sm text-blue-700">
                        Once confirmed, this transaction will be marked as received and completed. This action cannot be undone.
                    </p>
                </div>
            </div>
        </div>

        <x-slot name="actions">
            <button type="button"
                    onclick="window['confirmReceiveModal'].close()"
                    class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors">
                Cancel
            </button>
            <form id="confirmReceiveForm" method="POST" class="inline">
                @csrf
                <button type="submit"
                        class="px-4 py-2 text-sm font-medium text-white bg-green-600 rounded-lg hover:bg-green-700 transition-colors inline-flex items-center gap-2">
                    <i data-lucide="check" class="w-4 h-4"></i>
                    Confirm Received
                </button>
            </form>
        </x-slot>
    </x-modal>

    <script>
        function openConfirmReceiveModal(transactionId, transactionCode) {
            // Update modal content
            document.getElementById('modalTransactionCode').textContent = transactionCode;

            // Update form action
            const form = document.getElementById('confirmReceiveForm');
            form.action = `/transactions/${transactionId}/confirm-received`;

            // Show modal
            window['confirmReceiveModal'].showModal();

            // Re-initialize lucide icons in modal
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
        }

        function openCreateModal() {
            window['createUserModal'].showModal();
        }
    </script>
@endsection

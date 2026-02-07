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
                    ['label' => 'Classification'],
                    ['label' => 'Time Method'],
                    ['label' => 'Requester'],
                    ['label' => 'Workflow'],
                    ['label' => 'Status', 'key' => 'status', 'sortable' => true],
                    ['label' => 'Current Step'],
                    ['label' => 'Urgency', 'key' => 'urgency', 'sortable' => true],
                    ['label' => 'Created', 'key' => 'created_at', 'sortable' => true],
                    ['label' => 'Due Date', 'key' => 'due_date', 'sortable' => true],
                    ['label' => 'Process Time'],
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
                                @if($transaction->workflow && $transaction->workflow->allow_step_skipping)
                                    <div class="mt-1">
                                        <span class="inline-flex items-center px-2 py-0.5 text-xs font-semibold rounded-full bg-orange-100 text-orange-800">
                                            <i data-lucide="skip-forward" class="w-3 h-3 mr-1"></i>
                                            Step Skip
                                        </span>
                                    </div>
                                @endif
                            </td>

                            {{-- Classification --}}
                            <td class="px-4 py-3">
                                @if($transaction->workflow && $transaction->workflow->classification)
                                    @php
                                        $classification = $transaction->workflow->classification;
                                        $classColor = match($classification) {
                                            'simple' => 'bg-green-100 text-green-800',
                                            'complex' => 'bg-yellow-100 text-yellow-800',
                                            'highly_technical' => 'bg-red-100 text-red-800',
                                            default => 'bg-gray-100 text-gray-800',
                                        };
                                    @endphp
                                    <span class="inline-flex items-center px-2 py-1 text-xs font-semibold rounded-full {{ $classColor }}">
                                        <i data-lucide="layers" class="w-3 h-3 mr-1"></i>
                                        {{ $classificationLabels[$classification] ?? ucfirst($classification) }}
                                    </span>
                                @else
                                    <span class="text-sm text-gray-400">-</span>
                                @endif
                            </td>

                            {{-- Time Calculation Method --}}
                            <td class="px-4 py-3">
                                @if($transaction->workflow && $transaction->workflow->time_calculation_method)
                                    @php
                                        $timeMethod = $transaction->workflow->time_calculation_method;
                                        $timeColor = match($timeMethod) {
                                            'office_days' => 'bg-blue-100 text-blue-800',
                                            'calendar_days' => 'bg-purple-100 text-purple-800',
                                            'working_hours' => 'bg-indigo-100 text-indigo-800',
                                            default => 'bg-gray-100 text-gray-800',
                                        };
                                        $timeIcon = match($timeMethod) {
                                            'office_days' => 'briefcase',
                                            'calendar_days' => 'calendar',
                                            'working_hours' => 'clock',
                                            default => 'clock',
                                        };
                                    @endphp
                                    <span class="inline-flex items-center px-2 py-1 text-xs font-semibold rounded-full {{ $timeColor }}">
                                        <i data-lucide="{{ $timeIcon }}" class="w-3 h-3 mr-1"></i>
                                        {{ $timeCalculationLabels[$timeMethod] ?? ucwords(str_replace('_', ' ', $timeMethod)) }}
                                    </span>
                                @else
                                    <span class="text-sm text-gray-400">-</span>
                                @endif
                            </td>

                            {{-- Requested By --}}
                            <td class="px-4 py-3">
                                @if ($transaction->requested_by_staff_id && $transaction->requestedByStaff)
                                    <div class="font-medium text-sm">{{ $transaction->requestedByStaff->full_name }}</div>
                                    <div class="text-xs text-gray-500">{{ $transaction->requestedByStaff->position ?? 'Staff' }}</div>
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

                            {{-- Process Time Status --}}
                            <td class="px-4 py-3">
                                @if ($transaction->transaction_status === 'completed')
                                    @php
                                        // Check if completed transaction has been received by origin
                                        $isReceivedByOrigin = $transaction->receiving_status === 'received';
                                    @endphp
                                    @if ($isReceivedByOrigin)
                                        <span class="inline-flex items-center px-2 py-1 text-xs font-semibold rounded-full bg-blue-100 text-blue-800">
                                            <i data-lucide="check-check" class="w-3 h-3 mr-1"></i>
                                            Completed
                                        </span>
                                    @else
                                        <div class="inline-flex flex-col items-start">
                                            <span class="inline-flex items-center px-2 py-1 text-xs font-semibold rounded-full bg-orange-100 text-orange-800">
                                                <i data-lucide="package" class="w-3 h-3 mr-1"></i>
                                                Not Received
                                            </span>
                                            <span class="text-xs text-orange-700 mt-1 ml-1">
                                                By origin dept
                                            </span>
                                        </div>
                                    @endif
                                @elseif ($transaction->transaction_status === 'cancelled')
                                    <span class="inline-flex items-center px-2 py-1 text-xs font-semibold rounded-full bg-gray-100 text-gray-800">
                                        <i data-lucide="x-circle" class="w-3 h-3 mr-1"></i>
                                        Cancelled
                                    </span>
                                @elseif ($transaction->due_date && $transaction->transaction_status === 'in_progress')
                                    @php
                                        // Check if current reviewer has received the transaction
                                        $currentReviewer = $transaction->currentReviewer;
                                        $isReceivedByReviewer = $currentReviewer && $currentReviewer->received_status === 'received';

                                        if (!$isReceivedByReviewer) {
                                            // Not yet received by current reviewer - show this regardless of due date
                                            $statusConfig = [
                                                'bg' => 'bg-purple-100',
                                                'text' => 'text-purple-800',
                                                'icon' => 'inbox',
                                                'label' => 'Not Received',
                                                'detail' => 'By current reviewer'
                                            ];
                                        } else {
                                            // Calculate time status based on due date and time calculation method
                                            $now = now();
                                            $dueDate = $transaction->due_date;
                                            $timeMethod = $transaction->workflow ? $transaction->workflow->time_calculation_method : 'calendar_days';

                                            // Calculate if overdue based on time calculation method
                                            $isOverdue = false;
                                            if ($timeMethod === 'office_days') {
                                                // For office days, check if current time is past due date AND it's an office day
                                                // If due date falls on weekend, it's not overdue until next office day
                                                $isOverdue = $now->greaterThan($dueDate);
                                                if ($isOverdue && $dueDate->isWeekend()) {
                                                    // If due date is weekend, extend to next Monday
                                                    $adjustedDueDate = $dueDate->copy()->nextWeekday();
                                                    $isOverdue = $now->greaterThan($adjustedDueDate);
                                                }
                                            } elseif ($timeMethod === 'working_hours') {
                                                // For working hours (8 AM - 5 PM), only count during business hours
                                                $isOverdue = $now->greaterThan($dueDate);
                                                if ($isOverdue && ($now->hour < 8 || $now->hour >= 17)) {
                                                    // If current time is outside working hours, not yet overdue
                                                    $isOverdue = $now->copy()->setTime(8, 0)->greaterThan($dueDate);
                                                }
                                            } else {
                                                // Calendar days - simple comparison
                                                $isOverdue = $now->greaterThan($dueDate);
                                            }

                                            $hoursRemaining = $now->diffInHours($dueDate, false);
                                            $isApproaching = !$isOverdue && $hoursRemaining <= 24;

                                            if ($isOverdue) {
                                                $statusConfig = [
                                                    'bg' => 'bg-red-100',
                                                    'text' => 'text-red-800',
                                                    'icon' => 'alert-triangle',
                                                    'label' => 'Overdue',
                                                    'detail' => abs($hoursRemaining) < 24
                                                        ? abs(round($hoursRemaining)) . 'h ago'
                                                        : abs(round($hoursRemaining / 24)) . 'd ago'
                                                ];
                                            } elseif ($isApproaching) {
                                                $statusConfig = [
                                                    'bg' => 'bg-yellow-100',
                                                    'text' => 'text-yellow-800',
                                                    'icon' => 'clock',
                                                    'label' => 'Due Soon',
                                                    'detail' => round($hoursRemaining) . 'h left'
                                                ];
                                            } else {
                                                $statusConfig = [
                                                    'bg' => 'bg-green-100',
                                                    'text' => 'text-green-800',
                                                    'icon' => 'check-circle',
                                                    'label' => 'On Time',
                                                    'detail' => $hoursRemaining < 72
                                                        ? round($hoursRemaining) . 'h left'
                                                        : round($hoursRemaining / 24) . 'd left'
                                                ];
                                            }
                                        }
                                    @endphp
                                    <div class="inline-flex flex-col items-start">
                                        <span class="inline-flex items-center px-2 py-1 text-xs font-semibold rounded-full {{ $statusConfig['bg'] }} {{ $statusConfig['text'] }}">
                                            <i data-lucide="{{ $statusConfig['icon'] }}" class="w-3 h-3 mr-1"></i>
                                            {{ $statusConfig['label'] }}
                                        </span>
                                        <span class="text-xs {{ $statusConfig['text'] }} mt-1 ml-1">
                                            {{ $statusConfig['detail'] }}
                                        </span>
                                    </div>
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

                                    @if ($transaction->transaction_status !== 'cancelled')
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
                                                    onclick="openConfirmReceiveModal('{{ $transaction->hashId }}', '{{ $transaction->transaction_code }}')"
                                                    class="inline-flex items-center px-3 py-1 text-xs font-medium text-white bg-green-600 rounded-lg hover:bg-green-700 transition-colors"
                                                    title="Confirm Received">
                                                <i data-lucide="package-check" class="w-4 h-4 mr-1"></i>
                                                Confirm Received
                                            </button>
                                        @endif

                                        @php
                                            // Calculate if truly overdue based on time calculation method
                                            $isBeyondProcessing = false;
                                            if ($transaction->due_date && $transaction->transaction_status === 'in_progress') {
                                                $now = now();
                                                $dueDate = $transaction->due_date;
                                                $timeMethod = $transaction->workflow ? $transaction->workflow->time_calculation_method : 'calendar_days';

                                                if ($timeMethod === 'office_days') {
                                                    // For office days, check if current time is past due date AND it's an office day
                                                    // If due date was on a weekend, it extends to next Monday
                                                    $effectiveDueDate = $dueDate->copy();
                                                    if ($effectiveDueDate->isWeekend()) {
                                                        $effectiveDueDate = $effectiveDueDate->nextWeekday();
                                                    }
                                                    $isBeyondProcessing = $now->greaterThan($effectiveDueDate);
                                                } elseif ($timeMethod === 'working_hours') {
                                                    // For working hours, check if past due date during business hours
                                                    $isBeyondProcessing = $now->greaterThan($dueDate);
                                                } else {
                                                    // Calendar days - simple comparison
                                                    $isBeyondProcessing = $dueDate->isPast();
                                                }
                                            }

                                            $isNotReceivedByOrigin = $transaction->receiving_status === 'pending' && $transaction->transaction_status === 'completed';

                                            // Check if current reviewer hasn't received
                                            $currentReviewer = $transaction->currentReviewer;
                                            $isNotReceivedByReviewer = $currentReviewer &&
                                                                       $currentReviewer->received_status === 'pending' &&
                                                                       $transaction->transaction_status === 'in_progress';

                                            // Check if overdue AND already received by reviewer
                                            $isOverdueAndReceived = $isBeyondProcessing && (!$currentReviewer || $currentReviewer->received_status === 'received');

                                            // Show reminder if: not received by origin, not received by reviewer, or overdue
                                            $showReminder = $isNotReceivedByOrigin || $isNotReceivedByReviewer || $isBeyondProcessing;

                                            // Determine reminder type for frontend - prioritize not-received over overdue
                                            $reminderType = 'false';
                                            $showOverdue = 'false';
                                            if ($isNotReceivedByOrigin) {
                                                $reminderType = "'origin'";
                                            } elseif ($isNotReceivedByReviewer) {
                                                $reminderType = "'reviewer'";
                                            } elseif ($isOverdueAndReceived) {
                                                $reminderType = 'false';
                                                $showOverdue = 'true';
                                            }
                                        @endphp

                                        @if ($showReminder)
                                            <button type="button"
                                                    onclick="openReminderModal('{{ $transaction->hashId }}', '{{ $transaction->transaction_code }}', {{ $showOverdue }}, {{ $reminderType }})"
                                                    class="inline-flex items-center px-3 py-1 text-xs font-medium text-white {{ $showOverdue === 'true' ? 'bg-red-600 hover:bg-red-700' : 'bg-yellow-600 hover:bg-yellow-700' }} rounded-lg transition-colors"
                                                    title="Send Reminder">
                                                <i data-lucide="bell" class="w-4 h-4 mr-1"></i>
                                                Reminder
                                            </button>
                                        @endif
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
                    <h4 class="text-sm font-semibold text-green-900">Confirm Recieved</h4>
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

    {{-- Reminder Modal --}}
    <x-modal id="reminderModal" title="Send Reminder" size="md">
        <div class="space-y-4">
            <div class="flex items-center gap-3 p-4 bg-yellow-50 rounded-lg">
                <div class="flex-shrink-0">
                    <i data-lucide="bell" class="w-10 h-10 text-yellow-600"></i>
                </div>
                <div>
                    <h4 class="text-sm font-semibold text-yellow-900">Send Reminder</h4>
                    <p class="text-sm text-yellow-700 mt-1">Send a reminder notification about this transaction.</p>
                </div>
            </div>

            <div class="p-4 bg-gray-50 rounded-lg">
                <div class="text-sm">
                    <span class="font-medium text-gray-700">Transaction Code:</span>
                    <span class="ml-2 font-mono text-gray-900" id="reminderModalTransactionCode">-</span>
                </div>
            </div>

            <div id="reminderReasons" class="space-y-2">
                <!-- Reasons will be dynamically inserted here -->
            </div>

            <div class="bg-blue-50 border-l-4 border-blue-500 p-4 rounded">
                <div class="flex items-start">
                    <i data-lucide="info" class="w-5 h-5 text-blue-600 mt-0.5 mr-3 flex-shrink-0"></i>
                    <p class="text-sm text-blue-700">
                        A reminder notification will be sent to the relevant parties to follow up on this transaction.
                    </p>
                </div>
            </div>
        </div>

        <x-slot name="actions">
            <button type="button"
                    onclick="window['reminderModal'].close()"
                    class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors">
                Cancel
            </button>
            <form id="reminderForm" method="POST" class="inline">
                @csrf
                <button type="submit"
                        class="px-4 py-2 text-sm font-medium text-white bg-yellow-600 rounded-lg hover:bg-yellow-700 transition-colors inline-flex items-center gap-2">
                    <i data-lucide="send" class="w-4 h-4"></i>
                    Send Reminder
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

        function openReminderModal(transactionId, transactionCode, isOverdueAndReceived, isNotReceived) {
            // Update modal content
            document.getElementById('reminderModalTransactionCode').textContent = transactionCode;

            // Build reasons HTML
            let reasonsHtml = '<div class="space-y-2">';

            // Priority order: origin not received, reviewer not received, then overdue (if received)
            if (isNotReceived === 'reviewer') {
                reasonsHtml += `
                    <div class="flex items-start gap-2 p-3 bg-orange-50 border border-orange-200 rounded-lg">
                        <i data-lucide="inbox" class="w-5 h-5 text-orange-600 mt-0.5 flex-shrink-0"></i>
                        <div>
                            <p class="text-sm font-semibold text-orange-900">Not Received by Reviewer</p>
                            <p class="text-xs text-orange-700 mt-1">Reminder will be sent to the current reviewer to check and confirm if they have received this transaction.</p>
                        </div>
                    </div>
                `;
            }

            if (isNotReceived === 'origin') {
                reasonsHtml += `
                    <div class="flex items-start gap-2 p-3 bg-yellow-50 border border-yellow-200 rounded-lg">
                        <i data-lucide="package-x" class="w-5 h-5 text-yellow-600 mt-0.5 flex-shrink-0"></i>
                        <div>
                            <p class="text-sm font-semibold text-yellow-900">Not Yet Received by Origin</p>
                            <p class="text-xs text-yellow-700 mt-1">The transaction has been completed but not yet confirmed as received by the origin department.</p>
                        </div>
                    </div>
                `;
            }

            // Only show overdue if reviewer has already received it
            if (isOverdueAndReceived) {
                reasonsHtml += `
                    <div class="flex items-start gap-2 p-3 bg-red-50 border border-red-200 rounded-lg">
                        <i data-lucide="alert-triangle" class="w-5 h-5 text-red-600 mt-0.5 flex-shrink-0"></i>
                        <div>
                            <p class="text-sm font-semibold text-red-900">Beyond Processing Time</p>
                            <p class="text-xs text-red-700 mt-1">This transaction has exceeded its due date and requires immediate attention.</p>
                        </div>
                    </div>
                `;
            }

            reasonsHtml += '</div>';
            document.getElementById('reminderReasons').innerHTML = reasonsHtml;

            // Show modal
            window['reminderModal'].showModal();

            // Re-initialize lucide icons in modal
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }

            // Set up the form submission handler
            const form = document.getElementById('reminderForm');
            form.onsubmit = function(e) {
                e.preventDefault();
                sendReminder(transactionId, transactionCode);
            };
        }

        function sendReminder(transactionId, transactionCode) {
            // Get the submit button
            const submitBtn = document.querySelector('#reminderForm button[type="submit"]');
            const originalBtnText = submitBtn.innerHTML;

            // Disable button and show loading state
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i data-lucide="loader-2" class="w-4 h-4 mr-2 animate-spin"></i>Sending...';

            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }

            console.log('Sending reminder for transaction:', transactionId);

            // Send the reminder via AJAX
            fetch(`/transactions/${transactionId}/send-reminder`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(response => {
                console.log('Response status:', response.status);
                if (!response.ok) {
                    console.error('HTTP error! status:', response.status);
                }
                return response.json();
            })
            .then(data => {
                console.log('Response data:', data);

                // Re-enable button
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalBtnText;

                if (typeof lucide !== 'undefined') {
                    lucide.createIcons();
                }

                // Close modal
                window['reminderModal'].close();

                // Show success toast
                if (data.success) {
                    // Enhanced message with recipient info
                    let toastMessage = `Reminder notification has been sent for ${transactionCode}`;
                    if (data.recipients && data.recipients.length > 0) {
                        const recipientNames = data.recipients.map(r => `${r.name} (${r.department})`).join(', ');
                        toastMessage += `\n\nSent to: ${recipientNames}`;
                        console.log('Reminder sent to:', data.recipients);
                        console.log('Reminder type:', data.reminder_type);
                    }

                    showToast('Reminder Sent Successfully', toastMessage, 'success');

                    // Trigger immediate notification refresh for real-time response
                    if (typeof fetchUnreadCount === 'function') {
                        // Immediate first refresh
                        fetchUnreadCount();
                        // Second refresh after 2 seconds to ensure backend processed
                        setTimeout(() => {
                            fetchUnreadCount();
                        }, 2000);
                        // Third refresh after 5 seconds as backup
                        setTimeout(() => {
                            fetchUnreadCount();
                        }, 5000);
                    }
                } else {
                    showToast('Failed to Send Reminder', data.message || 'An error occurred while sending the reminder', 'error');
                }
            })
            .catch(error => {
                console.error('Error sending reminder:', error);
                console.error('Error details:', error.message, error.stack);

                // Re-enable button
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalBtnText;

                if (typeof lucide !== 'undefined') {
                    lucide.createIcons();
                }

                // Close modal
                window['reminderModal'].close();

                // Show error toast
                showToast('Error', 'An error occurred while sending the reminder. Please check the console for details.', 'error');
            });
        }

        function showToast(title, message, type = 'success') {
            const toast = document.createElement('div');
            const bgColor = type === 'success' ? 'bg-green-500' : type === 'error' ? 'bg-red-500' : 'bg-yellow-500';
            const icon = type === 'success' ? 'check-circle' : type === 'error' ? 'x-circle' : 'alert-circle';

            // Convert line breaks to <br> tags for HTML
            const formattedMessage = message.replace(/\n/g, '<br>');

            toast.className = `fixed bottom-4 right-4 z-50 max-w-md w-full ${bgColor} text-white rounded-lg shadow-xl transform transition-all duration-300 translate-y-full`;

            toast.innerHTML = `
                <div class="p-4">
                    <div class="flex items-start gap-3">
                        <div class="flex-shrink-0">
                            <i data-lucide="${icon}" class="w-6 h-6"></i>
                        </div>
                        <div class="flex-1 min-w-0">
                            <h4 class="text-sm font-semibold mb-1">${title}</h4>
                            <p class="text-sm opacity-90" style="white-space: pre-line;">${formattedMessage}</p>
                        </div>
                        <button class="text-white hover:text-gray-200 close-toast">
                            <i data-lucide="x" class="w-5 h-5"></i>
                        </button>
                    </div>
                </div>
            `;

            document.body.appendChild(toast);

            // Initialize Lucide icons
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }

            // Animate in
            setTimeout(() => {
                toast.classList.remove('translate-y-full');
            }, 100);

            // Close button handler
            const closeBtn = toast.querySelector('.close-toast');
            closeBtn?.addEventListener('click', () => {
                removeToast(toast);
            });

            // Auto remove after 5 seconds
            setTimeout(() => {
                removeToast(toast);
            }, 5000);
        }

        function removeToast(toast) {
            toast.classList.add('translate-y-full');
            setTimeout(() => {
                toast.remove();
            }, 300);
        }

        function openCreateModal() {
            window['createUserModal'].showModal();
        }
    </script>
@endsection

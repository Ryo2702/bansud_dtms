@extends('layouts.app')

@section('title', 'Transaction Tracker')

@section('content')
    <x-container>
        {{-- Breadcrumb --}}
        <div class="mb-6">
            <div class="flex items-center gap-2 text-sm text-gray-500 mb-2">
                <a href="{{ route('transactions.list') }}" class="hover:text-primary">My Transactions</a>
                <i data-lucide="chevron-right" class="w-4 h-4"></i>
                <a href="{{ route('transactions.show', $transaction) }}" class="hover:text-primary">{{ $transaction->transaction_code }}</a>
                <i data-lucide="chevron-right" class="w-4 h-4"></i>
                <span>Tracker</span>
            </div>
            <div class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4">
                <div>
                    <h1 class="text-3xl font-bold">Transaction Tracker</h1>
                    <p class="text-gray-600 mt-1">{{ $transaction->transaction_code }} - {{ $transaction->workflow->transaction_name ?? 'Transaction Progress' }}</p>
                </div>
                <div class="flex gap-2">
                    <a href="{{ route('transactions.show', $transaction) }}"
                        class="inline-flex items-center px-4 py-2 border-2 border-blue-600 text-blue-600 font-medium rounded-lg hover:bg-blue-50 transition-colors">
                        <i data-lucide="arrow-left" class="w-4 h-4 mr-2"></i>
                        Back to Details
                    </a>
                </div>
            </div>
        </div>

        {{-- Transaction Overview Card --}}
        <x-card title="Transaction Overview" class="mb-6">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div class="flex items-center gap-3">
                    <div class="w-12 h-12 rounded-full bg-blue-100 flex items-center justify-center">
                        <i data-lucide="file-text" class="w-6 h-6 text-blue-600"></i>
                    </div>
                    <div>
                        <div class="text-sm text-gray-500">Transaction Code</div>
                        <div class="font-bold text-primary">{{ $transaction->transaction_code }}</div>
                    </div>
                </div>
                <div class="flex items-center gap-3">
                    <div class="w-12 h-12 rounded-full bg-green-100 flex items-center justify-center">
                        <i data-lucide="layers" class="w-6 h-6 text-green-600"></i>
                    </div>
                    <div>
                        <div class="text-sm text-gray-500">Progress</div>
                        <div class="font-bold">Step {{ $transaction->current_workflow_step }} of {{ $transaction->total_workflow_steps }}</div>
                    </div>
                </div>
                <div class="flex items-center gap-3">
                    <div class="w-12 h-12 rounded-full bg-purple-100 flex items-center justify-center">
                        <i data-lucide="activity" class="w-6 h-6 text-purple-600"></i>
                    </div>
                    <div>
                        <div class="text-sm text-gray-500">Status</div>
                        <div class="font-bold capitalize">{{ str_replace('_', ' ', $transaction->transaction_status) }}</div>
                    </div>
                </div>
                <div class="flex items-center gap-3">
                    <div class="w-12 h-12 rounded-full bg-orange-100 flex items-center justify-center">
                        <i data-lucide="clock" class="w-6 h-6 text-orange-600"></i>
                    </div>
                    <div>
                        <div class="text-sm text-gray-500">Filed Date</div>
                        <div class="font-bold">{{ $transaction->created_at->format('M d, Y') }}</div>
                    </div>
                </div>
            </div>
        </x-card>

        {{-- Workflow Steps Timeline --}}
        <div class="space-y-6">
            @if (isset($workflowProgress['steps']) && count($workflowProgress['steps']) > 0)
                @foreach ($workflowProgress['steps'] as $index => $step)
                    @php
                        $isCompleted = $step['status'] === 'completed';
                        $isCurrent = $step['status'] === 'current';
                        $isReturned = $step['status'] === 'returned';
                        $isPending = $step['status'] === 'pending';

                        // Get reviewer information for this step
                        $stepReviewer = null;
                        $stepAction = null;
                        $rejectionReason = null;
                        $reviewedAt = null;

                        if (isset($step['department_id'])) {
                            // Get the latest reviewer for this department
                            $stepReviewer = $transaction->reviewers()
                                ->where('department_id', $step['department_id'])
                                ->with(['reviewer', 'department'])
                                ->latest('reviewed_at')
                                ->first();

                            if ($stepReviewer) {
                                $stepAction = $stepReviewer->status;
                                $rejectionReason = $stepReviewer->remarks;
                                $reviewedAt = $stepReviewer->reviewed_at;
                            }
                        }

                        // Determine action type label
                        $actionTypeLabel = 'Review';
                        if (isset($step['action_type'])) {
                            $actionTypes = [
                                'initial_review' => 'Initial Review - First assessment of the transaction',
                                'review' => 'Review - Checks correctness without assuming liability',
                                'approval' => 'Approval - Assumes legal/financial liability for the transaction',
                                'processing' => 'Processing - Performs required actions or tasks',
                                'final_approval' => 'Final Approval - Final authorization before completion',
                            ];
                            $actionTypeLabel = $actionTypes[$step['action_type']] ?? ucfirst(str_replace('_', ' ', $step['action_type']));
                        }

                        // Calculate expected time
                        $expectedTimeLabel = 'N/A';
                        if (isset($step['process_time_value']) && isset($step['process_time_unit'])) {
                            $value = $step['process_time_value'];
                            $unit = $step['process_time_unit'];
                            $expectedTimeLabel = $value . ' ' . $unit;
                        }
                    @endphp

                    <div class="relative">
                        {{-- Timeline connector line --}}
                        @if ($index < count($workflowProgress['steps']) - 1)
                            <div class="absolute left-6 top-16 bottom-0 w-0.5 -mb-6 {{ $isCompleted ? 'bg-green-500' : 'bg-gray-300' }}"></div>
                        @endif

                        <x-card class="relative {{ $isCurrent ? 'ring-2 ring-blue-500 shadow-lg' : '' }} {{ $isReturned ? 'ring-2 ring-red-500' : '' }}">
                            <div class="flex items-start gap-4">
                                {{-- Step Circle Indicator --}}
                                <div class="flex-shrink-0">
                                    <div class="w-12 h-12 rounded-full flex items-center justify-center text-white font-bold text-lg shadow-md
                                        {{ $isCompleted ? 'bg-green-500' : '' }}
                                        {{ $isCurrent ? 'bg-blue-500 ring-4 ring-blue-200 animate-pulse' : '' }}
                                        {{ $isReturned ? 'bg-red-500 ring-4 ring-red-200' : '' }}
                                        {{ $isPending ? 'bg-gray-300' : '' }}">
                                        @if ($isCompleted)
                                            <i data-lucide="check" class="w-6 h-6"></i>
                                        @elseif ($isReturned)
                                            <i data-lucide="arrow-left" class="w-6 h-6"></i>
                                        @elseif ($isCurrent)
                                            <i data-lucide="clock" class="w-6 h-6"></i>
                                        @else
                                            {{ $step['order'] }}
                                        @endif
                                    </div>
                                </div>

                                {{-- Step Content --}}
                                <div class="flex-1">
                                    {{-- Department Header --}}
                                    <div class="flex items-center justify-between mb-3">
                                        <div>
                                            <h3 class="text-xl font-bold text-gray-900">
                                                {{ $step['department_name'] ?? 'Department' }}
                                            </h3>
                                            <p class="text-sm text-gray-500 mt-1">
                                                Step {{ $step['order'] }} of {{ $transaction->total_workflow_steps }}
                                            </p>
                                        </div>
                                        <div>
                                            @if ($isCompleted)
                                                <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-green-100 text-green-800">
                                                    <i data-lucide="check-circle" class="w-4 h-4 mr-1"></i>
                                                    Completed
                                                </span>
                                            @elseif ($isCurrent)
                                                <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-blue-100 text-blue-800">
                                                    <i data-lucide="play-circle" class="w-4 h-4 mr-1"></i>
                                                    In Progress
                                                </span>
                                            @elseif ($isReturned)
                                                <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-red-100 text-red-800">
                                                    <i data-lucide="arrow-left-circle" class="w-4 h-4 mr-1"></i>
                                                    Returned
                                                </span>
                                            @else
                                                <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-gray-100 text-gray-600">
                                                    <i data-lucide="circle" class="w-4 h-4 mr-1"></i>
                                                    Pending
                                                </span>
                                            @endif
                                        </div>
                                    </div>

                                    {{-- Step Details Grid --}}
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                                        <div class="bg-gray-50 rounded-lg p-3">
                                            <div class="text-xs text-gray-500 mb-1">Expected Time</div>
                                            <div class="font-semibold text-gray-900">
                                                <i data-lucide="timer" class="w-4 h-4 inline mr-1 text-blue-500"></i>
                                                {{ $expectedTimeLabel }}
                                            </div>
                                        </div>
                                        <div class="bg-gray-50 rounded-lg p-3">
                                            <div class="text-xs text-gray-500 mb-1">Action Type</div>
                                            <div class="font-semibold text-gray-900 text-sm">
                                                <i data-lucide="clipboard-check" class="w-4 h-4 inline mr-1 text-purple-500"></i>
                                                {{ $actionTypeLabel }}
                                            </div>
                                        </div>
                                    </div>

                                    {{-- Reviewer Information --}}
                                    @if ($stepReviewer)
                                        <div class="border-t border-gray-200 pt-4">
                                            <h4 class="text-sm font-semibold text-gray-700 mb-3">Reviewer Information</h4>
                                            <div class="flex items-center gap-3 mb-3">
                                                <div class="relative">
                                                    @if ($stepReviewer->department && $stepReviewer->department->logo)
                                                        <img src="{{ asset('storage/' . $stepReviewer->department->logo) }}"
                                                            alt="{{ $stepReviewer->department->name }}"
                                                            class="w-10 h-10 rounded-full ring-2 ring-gray-200">
                                                    @else
                                                        <div class="w-10 h-10 rounded-full bg-gradient-to-br from-blue-500 to-blue-600 flex items-center justify-center text-white font-bold ring-2 ring-gray-200">
                                                            {{ substr($stepReviewer->reviewer->full_name ?? 'U', 0, 1) }}
                                                        </div>
                                                    @endif
                                                </div>
                                                <div>
                                                    <div class="font-medium text-gray-900">
                                                        {{ $stepReviewer->reviewer->full_name ?? 'Unknown Reviewer' }}
                                                    </div>
                                                    <div class="text-sm text-gray-500">
                                                        {{ $stepReviewer->reviewer->position ?? $stepReviewer->reviewer->role ?? 'Reviewer' }}
                                                    </div>
                                                </div>
                                            </div>

                                            {{-- Action Taken --}}
                                            <div class="bg-gray-50 rounded-lg p-3">
                                                <div class="text-xs text-gray-500 mb-1">Action Taken</div>
                                                <div class="flex items-center gap-2">
                                                    @if ($stepAction === 'approved')
                                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                                            <i data-lucide="check-circle" class="w-3 h-3 mr-1"></i>
                                                            Approved
                                                        </span>
                                                    @elseif ($stepAction === 'rejected')
                                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium bg-red-100 text-red-800">
                                                            <i data-lucide="x-circle" class="w-3 h-3 mr-1"></i>
                                                            Rejected
                                                        </span>
                                                    @elseif ($stepAction === 're_submit')
                                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium bg-orange-100 text-orange-800">
                                                            <i data-lucide="rotate-ccw" class="w-3 h-3 mr-1"></i>
                                                            Returned for Resubmission
                                                        </span>
                                                    @elseif ($stepAction === 'pending')
                                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800">
                                                            <i data-lucide="clock" class="w-3 h-3 mr-1"></i>
                                                            Pending Review
                                                        </span>
                                                    @else
                                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium bg-gray-100 text-gray-600">
                                                            <i data-lucide="minus-circle" class="w-3 h-3 mr-1"></i>
                                                            {{ ucfirst(str_replace('_', ' ', $stepAction ?? 'No action yet')) }}
                                                        </span>
                                                    @endif

                                                    @if ($reviewedAt)
                                                        <span class="text-xs text-gray-500 ml-2">
                                                            {{ $reviewedAt->format('M d, Y h:i A') }}
                                                        </span>
                                                    @endif
                                                </div>
                                            </div>

                                            {{-- Rejection/Return Reason --}}
                                            @if (($stepAction === 'rejected' || $stepAction === 're_submit') && $rejectionReason)
                                                <div class="mt-3 bg-red-50 border border-red-200 rounded-lg p-3">
                                                    <div class="text-xs font-semibold text-red-700 mb-1 flex items-center gap-1">
                                                        <i data-lucide="alert-circle" class="w-3 h-3"></i>
                                                        {{ $stepAction === 're_submit' ? 'Reason for Return' : 'Reason for Rejection' }}
                                                    </div>
                                                    <div class="text-sm text-red-900">{{ $rejectionReason }}</div>
                                                </div>
                                            @endif

                                            {{-- Due Date for Current Step --}}
                                            @if ($isCurrent && $stepReviewer->due_date)
                                                <div class="mt-3 bg-blue-50 border border-blue-200 rounded-lg p-3">
                                                    <div class="text-xs font-semibold text-blue-700 mb-1 flex items-center gap-1">
                                                        <i data-lucide="calendar-clock" class="w-3 h-3"></i>
                                                        Due Date
                                                    </div>
                                                    <div class="text-sm text-blue-900">
                                                        {{ $stepReviewer->due_date->format('M d, Y h:i A') }}
                                                        <span class="text-xs text-gray-600">
                                                            ({{ $stepReviewer->due_date->diffForHumans() }})
                                                        </span>
                                                    </div>
                                                    @if ($stepReviewer->isOverdue())
                                                        <div class="mt-2 text-xs font-semibold text-red-600">
                                                            <i data-lucide="alert-triangle" class="w-3 h-3 inline"></i>
                                                            OVERDUE
                                                        </div>
                                                    @endif
                                                </div>
                                            @endif
                                        </div>
                                    @elseif ($isCurrent)
                                        <div class="border-t border-gray-200 pt-4">
                                            <div class="bg-blue-50 border border-blue-200 rounded-lg p-3 text-center">
                                                <i data-lucide="hourglass" class="w-6 h-6 text-blue-500 mx-auto mb-2"></i>
                                                <p class="text-sm text-blue-700 font-medium">Waiting for reviewer assignment</p>
                                            </div>
                                        </div>
                                    @elseif ($isPending)
                                        <div class="border-t border-gray-200 pt-4">
                                            <div class="bg-gray-50 border border-gray-200 rounded-lg p-3 text-center">
                                                <i data-lucide="circle-dashed" class="w-6 h-6 text-gray-400 mx-auto mb-2"></i>
                                                <p class="text-sm text-gray-500">This step has not been reached yet</p>
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </x-card>
                    </div>
                @endforeach

                {{-- Final Completion Message --}}
                @if ($transaction->transaction_status === 'completed')
                    <div class="relative">
                        <x-card class="bg-gradient-to-r from-green-50 to-emerald-50 border-2 border-green-500">
                            <div class="flex items-start gap-4">
                                <div class="flex-shrink-0">
                                    <div class="w-12 h-12 rounded-full bg-green-500 flex items-center justify-center text-white shadow-lg">
                                        <i data-lucide="check-check" class="w-6 h-6"></i>
                                    </div>
                                </div>
                                <div class="flex-1">
                                    <h3 class="text-xl font-bold text-green-900 mb-2">Transaction Completed!</h3>
                                    <p class="text-green-700 mb-3">This transaction has been successfully completed and processed through all workflow steps.</p>
                                    @if ($transaction->completed_at)
                                        <div class="text-sm text-green-600">
                                            <i data-lucide="calendar-check" class="w-4 h-4 inline mr-1"></i>
                                            Completed on: {{ $transaction->completed_at->format('M d, Y h:i A') }}
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </x-card>
                    </div>
                @elseif ($transaction->transaction_status === 'cancelled')
                    <div class="relative">
                        <x-card class="bg-gradient-to-r from-red-50 to-rose-50 border-2 border-red-500">
                            <div class="flex items-start gap-4">
                                <div class="flex-shrink-0">
                                    <div class="w-12 h-12 rounded-full bg-red-500 flex items-center justify-center text-white shadow-lg">
                                        <i data-lucide="x-circle" class="w-6 h-6"></i>
                                    </div>
                                </div>
                                <div class="flex-1">
                                    <h3 class="text-xl font-bold text-red-900 mb-2">Transaction Cancelled</h3>
                                    <p class="text-red-700">This transaction has been cancelled and will not proceed further.</p>
                                </div>
                            </div>
                        </x-card>
                    </div>
                @endif
            @else
                <x-card>
                    <div class="text-center py-12">
                        <i data-lucide="file-x" class="w-16 h-16 text-gray-300 mx-auto mb-4"></i>
                        <p class="text-gray-500 text-lg">No workflow steps available for this transaction.</p>
                    </div>
                </x-card>
            @endif
        </div>
    </x-container>
@endsection

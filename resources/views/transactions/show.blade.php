@extends('layouts.app')

@section('title', 'Transaction Details')

@section('content')
    <x-container>
        {{-- Breadcrumb --}}
        <div class="mb-6">
            <div class="flex items-center gap-2 text-sm text-gray-500 mb-2">
                <a href="{{ route('transactions.list') }}" class="hover:text-primary">Transactions list</a>
                <i data-lucide="chevron-right" class="w-4 h-4"></i>
                <span>{{ $transaction->transaction_code }}</span>
            </div>
            <div class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4">
                <div>
                    <h1 class="text-3xl font-bold">{{ $transaction->transaction_code }}</h1>
                    <p class="text-gray-600 mt-1">{{ $transaction->workflow->transaction_name ?? 'Transaction Details' }}</p>
                </div>
                <div class="flex gap-2">
                    <a href="{{ route('transactions.tracker', $transaction) }}"
                        class="inline-flex items-center px-4 py-2 border-2 border-blue-600 text-blue-600 font-medium rounded-lg hover:bg-blue-50 transition-colors">
                        <i data-lucide="map-pin" class="w-4 h-4 mr-2"></i>
                        Track Progress
                    </a>
                    @if ($transaction->transaction_status === 'in_progress' && Auth::check() && Auth::id() === $transaction->created_by)
                        <button onclick="document.getElementById('cancel-modal').classList.remove('hidden')"
                            class="inline-flex items-center px-4 py-2 bg-red-600 text-white font-medium rounded-lg hover:bg-red-700 transition-colors">
                            <i data-lucide="x-circle" class="w-4 h-4 mr-2"></i>
                            Cancel Transaction
                        </button>
                    @endif
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            {{-- Main Content --}}
            <div class="lg:col-span-2 space-y-6">
                {{-- Transaction Info --}}
                <x-card title="Transaction Information">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        {{-- Primary Information --}}
                        <div>
                            <dt class="text-sm text-gray-500">TS# (Workflow ID)</dt>
                            <dd class="font-mono font-bold text-primary text-lg">
                                {{ $transaction->workflow_id ?? 'N/A' }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-sm text-gray-500">Transaction Type</dt>
                            <dd class="font-semibold text-lg text-blue-600">
                                {{ $transaction->workflow->transaction_name ?? ($transaction->transactionType->name ?? 'N/A') }}
                            </dd>
                        </div>
                        <div class="md:col-span-2">
                            <dt class="text-sm text-gray-500">Requested By</dt>
                            <dd class="font-medium text-lg">
                                @if ($transaction->requested_by_staff_id && $transaction->requestedByStaff)
                                    {{ $transaction->requestedByStaff->full_name }}
                                    <span class="text-sm text-gray-500">({{ $transaction->requestedByStaff->position ?? $transaction->requestedByStaff->role }})</span>
                                @elseif ($transaction->requester)
                                    {{ $transaction->requester->name }}
                                    @if ($transaction->requester->email)
                                        <span class="text-sm text-gray-500">({{ $transaction->requester->email }})</span>
                                    @endif
                                @else
                                    {{ $transaction->creator->full_name ?? 'N/A' }}
                                @endif
                                @if ($transaction->creator && (($transaction->requested_by_staff_id && $transaction->creator->id != $transaction->requestedByStaff?->user_id) || ($transaction->requested_by && $transaction->creator->id != $transaction->requested_by)))
                                    <div class="text-xs text-blue-600 mt-1">
                                        <i data-lucide="user-plus" class="w-3 h-3 inline"></i>
                                        Created by: {{ $transaction->creator->name }}
                                    </div>
                                @endif
                            </dd>
                        </div>

                        {{-- Divider --}}
                        <div class="md:col-span-2 border-t border-gray-200 my-2"></div>

                        {{-- Additional Details --}}
                        <div>
                            <dt class="text-sm text-gray-500">Transaction Code</dt>
                            <dd class="font-mono font-bold text-primary">
                                {{ is_array($transaction->transaction_code) ? implode(', ', $transaction->transaction_code) : $transaction->transaction_code }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-sm text-gray-500">Status</dt>
                            <dd>
                                <x-status-badge :status="$transaction->transaction_status" :labels="[
                                    'draft' => 'Draft',
                                    'in_progress' => 'In Progress',
                                    'completed' => 'Completed',
                                    'cancelled' => 'Cancelled',
                                    'overdue' => 'Beyond Time Processing',
                                ]" :variants="[
                                    'draft' => 'badge-ghost',
                                    'in_progress' => 'badge-info',
                                    'completed' => 'badge-success',
                                    'cancelled' => 'badge-error',
                                    'overdue' => 'badge-warning',
                                ]" />
                            </dd>
                        </div>
                        <div>
                            <dt class="text-sm text-gray-500">Level of Urgency</dt>
                            <dd>
                                <x-status-badge :status="$transaction->level_of_urgency" :labels="[
                                    'normal' => 'Normal',
                                    'urgent' => 'Urgent',
                                    'highly_urgent' => 'Highly Urgent',
                                ]" :variants="[
                                    'normal' => 'badge-ghost',
                                    'urgent' => 'badge-warning',
                                    'highly_urgent' => 'badge-error',
                                ]" />
                            </dd>
                        </div>
                        <div>
                            <dt class="text-sm text-gray-500">Current Step</dt>
                            @php
                                $effectiveCurrentStep = $transaction->current_workflow_step;
                                if (isset($workflowProgress['steps']) && is_array($workflowProgress['steps'])) {
                                    foreach ($workflowProgress['steps'] as $s) {
                                        if (
                                            ($s['status'] ?? null) === 'current' ||
                                            ($s['status'] ?? null) === 'returned'
                                        ) {
                                            $effectiveCurrentStep = (int) ($s['order'] ?? $effectiveCurrentStep);
                                            break;
                                        }
                                    }
                                }
                            @endphp
                            <dd class="font-medium">{{ $effectiveCurrentStep }} / {{ $transaction->total_workflow_steps }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-sm text-gray-500">Current State</dt>
                            <dd class="font-medium capitalize">
                                {{ str_replace('_', ' ', $transaction->current_state ?? 'N/A') }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm text-gray-500">Current Department</dt>
                            <dd class="font-medium">{{ $transaction->department->name ?? 'N/A' }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm text-gray-500">Origin Department</dt>
                            <dd class="font-medium">{{ $transaction->originDepartment->name ?? 'N/A' }}</dd>
                        </div>
                        @if ($transaction->assignStaff)
                            <div>
                                <dt class="text-sm text-gray-500">Assigned Staff</dt>
                                <dd class="font-medium">{{ $transaction->assignStaff->full_name }}</dd>
                            </div>
                        @endif
                        <div>
                            <dt class="text-sm text-gray-500">Date Filed</dt>
                            <dd class="font-medium">
                                <i data-lucide="file-text" class="w-4 h-4 inline mr-1 text-gray-400"></i>
                                {{ $transaction->created_at->format('M d, Y h:i A') }}
                            </dd>
                        </div>
                        @if ($transaction->submitted_at)
                            <div>
                                <dt class="text-sm text-gray-500">Submitted At</dt>
                                <dd class="font-medium">{{ $transaction->submitted_at->format('M d, Y h:i A') }}</dd>
                            </div>
                        @endif
                        @if ($transaction->completed_at)
                            <div>
                                <dt class="text-sm text-gray-500">Completed At</dt>
                                <dd class="font-medium">{{ $transaction->completed_at->format('M d, Y h:i A') }}</dd>
                            </div>
                        @endif
                        <div>
                            <dt class="text-sm text-gray-500">Expected Release Date</dt>
                            <dd class="font-medium">
                                @php
                                    $expectedRelease = null;
                                    if ($transaction->workflow && $transaction->created_at) {
                                        $totalProcessingMinutes = 0;
                                        $workflowSteps = $transaction->workflow_snapshot['steps'] ?? $transaction->workflow->getWorkflowSteps();
                                        foreach ($workflowSteps as $step) {
                                            $processTimeValue = $step['process_time_value'] ?? 0;
                                            $processTimeUnit = $step['process_time_unit'] ?? 'days';
                                            switch ($processTimeUnit) {
                                                case 'minutes': $totalProcessingMinutes += $processTimeValue; break;
                                                case 'hours': $totalProcessingMinutes += $processTimeValue * 60; break;
                                                case 'days': $totalProcessingMinutes += $processTimeValue * 1440; break;
                                                case 'weeks': $totalProcessingMinutes += $processTimeValue * 10080; break;
                                            }
                                        }
                                        $expectedRelease = $transaction->created_at->copy()->addMinutes($totalProcessingMinutes);
                                    }
                                @endphp
                                @if ($expectedRelease)
                                    <i data-lucide="calendar-check" class="w-4 h-4 inline mr-1 text-blue-400"></i>
                                    {{ $expectedRelease->format('M d, Y h:i A') }}
                                    <span class="text-xs text-gray-500">({{ $expectedRelease->diffForHumans() }})</span>
                                @else
                                    <span class="text-gray-400">N/A</span>
                                @endif
                            </dd>
                        </div>

                        {{-- Document Attachments --}}
                        @if ($transaction->workflow && $transaction->workflow->documentTags && $transaction->workflow->documentTags->count() > 0)
                            <div class="md:col-span-2 mt-2">
                                <dt class="text-sm text-gray-500 mb-2">Default Document Attachment</dt>
                                <dd class="flex flex-wrap gap-2">
                                    @foreach ($transaction->workflow->documentTags as $tag)
                                        <span
                                            class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-500 text-white">
                                            <i data-lucide="tag" class="w-3 h-3 mr-1"></i>
                                            {{ $tag->name }}
                                        </span>
                                    @endforeach
                                </dd>
                            </div>
                        @endif
                        <div class="md:col-span-2">
                            <dt class="text-sm text-gray-500 mb-2">Additional Document Attachment</dt>
                            <dd class="flex flex-wrap gap-2">
                                @php
                                    $tags = $transaction->custom_document_tags;
                                    if (is_string($tags)) {
                                        $customTags = json_decode($tags, true);
                                    } elseif (is_array($tags)) {
                                        $customTags = $tags;
                                    } else {
                                        $customTags = null;
                                    }
                                @endphp
                                @if (is_array($customTags) && count($customTags) > 0)
                                    @foreach ($customTags as $tag)
                                        <span
                                            class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-500 text-white">
                                            <i data-lucide="tag" class="w-3 h-3 mr-1"></i>
                                            {{ is_array($tag) ? $tag['name'] ?? 'Unknown' : $tag }}
                                        </span>
                                    @endforeach
                                @else
                                    <span class="text-gray-400 text-xs">No Additional Attachment</span>
                                @endif
                            </dd>
                        </div>
                    </div>
                </x-card>

                {{-- Resubmission Information (if transaction is returned) --}}
                @if ($transaction->isReturnedState())
                    @php
                        $lastRejectedReviewer = $transaction
                            ->reviewers()
                            ->where('status', 're_submit')
                            ->latest('reviewed_at')
                            ->with(['reviewer', 'department'])
                            ->first();
                    @endphp

                    @if ($lastRejectedReviewer)
                        <x-card title="Resubmission Information">
                            <div class="p-4 bg-red-50 rounded-lg border border-red-200">
                                <div class="flex items-center gap-2 text-error mb-4">
                                    <i data-lucide="x-circle" class="w-5 h-5"></i>
                                    <span class="font-semibold text-lg">Transaction Returned for Corrections</span>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                                    <div>
                                        <dt class="text-sm text-gray-600 mb-1">Rejected By:</dt>
                                        <dd class="flex items-center gap-2">
                                            <div class="avatar">
                                                <div class="w-8 rounded-full">
                                                    <img src="https://ui-avatars.com/api/?name={{ urlencode($lastRejectedReviewer->reviewer->name ?? 'Unknown') }}&background=random"
                                                        alt="" />
                                                </div>
                                            </div>
                                            <div>
                                                <div class="font-medium text-gray-900">
                                                    {{ $lastRejectedReviewer->reviewer->name ?? 'Unknown' }}</div>
                                                <div class="text-xs text-gray-600">
                                                    {{ $lastRejectedReviewer->department->name ?? 'N/A' }}</div>
                                            </div>
                                        </dd>
                                    </div>

                                    @if ($lastRejectedReviewer->reviewed_at)
                                        <div>
                                            <dt class="text-sm text-gray-600 mb-1">Rejected On:</dt>
                                            <dd class="font-medium text-gray-900">
                                                {{ $lastRejectedReviewer->reviewed_at->format('M d, Y h:i A') }}
                                            </dd>
                                        </div>
                                    @endif
                                </div>

                                @if ($lastRejectedReviewer->rejection_reason)
                                    <div>
                                        @if ($lastRejectedReviewer->rejection_reason_category)
                                            <dt class="text-sm text-gray-600 mb-1 font-semibold">Rejection Category:</dt>
                                            <dd class="mb-3">
                                                <span class="badge badge-error gap-2">
                                                    <i data-lucide="tag" class="w-3 h-3"></i>
                                                    {{ ucwords(str_replace('_', ' ', $lastRejectedReviewer->rejection_reason_category)) }}
                                                </span>
                                            </dd>
                                        @endif
                                        <dt class="text-sm text-gray-600 mb-2 font-semibold">Detailed Reason for Rejection:</dt>
                                        <dd class="bg-white p-3 rounded border border-red-200 text-gray-900">
                                            {{ $lastRejectedReviewer->rejection_reason }}
                                        </dd>
                                    </div>
                                @endif

                                @if ($lastRejectedReviewer->resubmission_deadline)
                                    <div class="mt-3 pt-3 border-t border-red-200">
                                        <dt class="text-sm text-gray-600 mb-1">Resubmission Deadline:</dt>
                                        <dd class="font-medium text-gray-900">
                                            {{ \Carbon\Carbon::parse($lastRejectedReviewer->resubmission_deadline)->format('M d, Y h:i A') }}
                                            <span class="text-xs text-gray-500">
                                                ({{ \Carbon\Carbon::parse($lastRejectedReviewer->resubmission_deadline)->diffForHumans() }})
                                            </span>
                                        </dd>
                                    </div>
                                @endif

                                @if (Auth::check() && Auth::id() === $transaction->created_by)
                                    <div class="mt-4 pt-4 border-t border-red-200">
                                        <form action="{{ route('transactions.creator-resubmit', $transaction) }}"
                                            method="POST"
                                            onsubmit="return confirm('Are you sure you want to resubmit this transaction? Make sure you have made the required corrections.')">
                                            @csrf
                                            <button type="submit" class="btn btn-warning w-full">
                                                <i data-lucide="refresh-cw" class="w-4 h-4 mr-2"></i>
                                                Resubmit Transaction After Corrections
                                            </button>
                                        </form>
                                    </div>
                                @endif
                            </div>
                        </x-card>
                    @endif
                @endif

                {{-- Workflow Progress --}}
                <x-card title="Workflow Progress">
                    @if (isset($workflowProgress['steps']) && count($workflowProgress['steps']) > 0)
                        {{-- Show rejection alert if transaction is returned --}}
                        @if ($transaction->isReturnedState())
                            @php
                                $lastRejectedReviewer = $transaction->reviewers()
                                    ->where('status', 're_submit')
                                    ->latest('reviewed_at')
                                    ->with(['reviewer', 'department'])
                                    ->first();
                            @endphp

                            @if ($lastRejectedReviewer)
                                <div class="mb-6 p-4 bg-red-50 border-l-4 border-red-500 rounded-lg">
                                    <div class="flex items-start gap-3">
                                        <i data-lucide="alert-circle" class="w-6 h-6 text-red-600 flex-shrink-0 mt-0.5"></i>
                                        <div class="flex-1">
                                            @php
                                                // Find the correct step number where rejection occurred
                                                $rejectionStepNumber = $transaction->current_workflow_step;
                                                $workflowSteps = $transaction->workflow_snapshot['steps'] ?? $transaction->workflow->getWorkflowSteps();
                                                foreach ($workflowSteps as $stepIndex => $step) {
                                                    if ($step['department_id'] == $lastRejectedReviewer->department_id) {
                                                        $rejectionStepNumber = $stepIndex + 1;
                                                        break;
                                                    }
                                                }
                                            @endphp
                                            <h4 class="font-semibold text-red-800 mb-2">
                                                Returned from: {{ $lastRejectedReviewer->department->name ?? 'Unknown Department' }}
                                                <span class="text-sm font-normal">(Step {{ $rejectionStepNumber }})</span>
                                            </h4>
                                            @if ($lastRejectedReviewer->rejection_reason)
                                                <div class="bg-white p-3 rounded border border-red-200 text-gray-900 text-sm mb-2">
                                                    <strong class="text-red-700">Reason:</strong> {{ $lastRejectedReviewer->rejection_reason }}
                                                </div>
                                            @endif
                                            <div class="text-xs text-red-700">
                                                <strong>Rejected by:</strong> {{ $lastRejectedReviewer->reviewer->name ?? 'Unknown' }}
                                                @if ($lastRejectedReviewer->reviewed_at)
                                                    • {{ $lastRejectedReviewer->reviewed_at->format('M d, Y h:i A') }}
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endif
                        @endif

                        <div class="flex flex-col lg:flex-row items-start lg:items-center gap-2 lg:gap-0 w-full overflow-x-auto py-4">
                            @foreach ($workflowProgress['steps'] as $index => $step)
                                @php
                                    $isCompleted = $step['status'] === 'completed';
                                    $isCurrent = $step['status'] === 'current';
                                    $isReturned = $step['status'] === 'returned';

                                    // Check if this step has a rejection from current iteration
                                    $stepRejection = null;
                                    if (isset($step['department_id'])) {
                                        $stepRejection = $transaction->reviewers()
                                            ->where('department_id', $step['department_id'])
                                            ->where('status', 're_submit')
                                            ->where('iteration_number', $transaction->revision_number ?: 1)
                                            ->latest('reviewed_at')
                                            ->first();
                                    }
                                @endphp

                                {{-- Step Item --}}
                                <div class="flex items-center {{ $index < count($workflowProgress['steps']) - 1 ? 'flex-1' : '' }}">
                                    <div class="flex flex-col items-center min-w-[140px]">
                                        {{-- Step Circle --}}
                                        <div class="w-10 h-10 rounded-full flex items-center justify-center text-sm font-bold border-2 shadow-sm
                                            {{ $isCompleted ? 'bg-blue-500 border-blue-500 text-white' : '' }}
                                            {{ $isCurrent ? 'bg-blue-600 border-blue-600 text-white ring-4 ring-blue-200 animate-pulse' : '' }}
                                            {{ $isReturned ? 'bg-red-500 border-red-500 text-white ring-4 ring-red-200' : '' }}
                                            {{ !$isCompleted && !$isCurrent && !$isReturned ? 'bg-gray-100 border-gray-300 text-gray-400' : '' }}">
                                            @if ($isCompleted)
                                                <i data-lucide="check" class="w-5 h-5"></i>
                                            @elseif($isReturned)
                                                <i data-lucide="x-circle" class="w-5 h-5"></i>
                                            @else
                                                {{ $step['order'] ?? $index + 1 }}
                                            @endif
                                        </div>

                                        {{-- Step Label with Border for Returned Steps --}}
                                        <div class="mt-2 px-3 py-1.5 rounded-lg text-center max-w-[140px]
                                            {{ $isCompleted ? 'bg-blue-50 border border-blue-200' : '' }}
                                            {{ $isCurrent ? 'bg-blue-100 border-2 border-blue-400 shadow-md' : '' }}
                                            {{ $isReturned ? 'bg-red-50 border-2 border-red-500 shadow-md' : '' }}
                                            {{ !$isCompleted && !$isCurrent && !$isReturned ? 'bg-gray-50 border border-gray-200' : '' }}">
                                            <div class="font-medium text-xs leading-tight
                                                {{ $isCompleted ? 'text-blue-700' : '' }}
                                                {{ $isCurrent ? 'text-blue-800' : '' }}
                                                {{ $isReturned ? 'text-red-700' : '' }}
                                                {{ !$isCompleted && !$isCurrent && !$isReturned ? 'text-gray-400' : '' }}">
                                                {{ $step['department_name'] ?? 'Unknown' }}
                                            </div>

                                            @if ($isCurrent)
                                                <span class="inline-block px-2 py-0.5 bg-blue-600 text-white text-xs font-medium rounded-full mt-1">Current</span>
                                                @if (isset($step['received_by']) && $step['received_by'])
                                                    <div class="text-[10px] text-blue-600 mt-1">
                                                        Received by: {{ is_array($step['received_by']) ? $step['received_by']['name'] ?? 'Unknown' : $step['received_by'] }}
                                                    </div>
                                                @endif
                                            @elseif($isReturned)
                                                <span class="inline-block px-2 py-0.5 bg-red-600 text-white text-xs font-medium rounded-full mt-1">
                                                    <i data-lucide="rotate-ccw" class="w-3 h-3 inline mr-0.5"></i>
                                                    Needs Resubmission
                                                </span>
                                                @if ($stepRejection)
                                                    @if ($stepRejection->rejection_reason_category)
                                                        <div class="mt-1 px-1.5 py-0.5 bg-red-600 text-white text-[9px] font-semibold rounded inline-block">
                                                            {{ ucwords(str_replace('_', ' ', $stepRejection->rejection_reason_category)) }}
                                                        </div>
                                                    @endif
                                                    @if ($stepRejection->rejection_reason)
                                                        <div class="text-[9px] text-red-700 mt-1 line-clamp-2" title="{{ $stepRejection->rejection_reason }}">
                                                            {{ Str::limit($stepRejection->rejection_reason, 40) }}
                                                        </div>
                                                    @endif
                                                @endif
                                            @elseif($isCompleted)
                                                <span class="text-[10px] text-blue-500 mt-0.5">✓ Done</span>
                                                @if (isset($step['received_by']) && $step['received_by'])
                                                    <div class="text-[10px] text-blue-600 mt-1">
                                                        Received by: {{ is_array($step['received_by']) ? $step['received_by']['name'] ?? 'Unknown' : $step['received_by'] }}
                                                    </div>
                                                @endif
                                            @endif
                                        </div>
                                    </div>

                                    {{-- Arrow Connector --}}
                                    @if ($index < count($workflowProgress['steps']) - 1)
                                        <div class="hidden lg:flex flex-1 items-center justify-center px-2">
                                            <div class="h-0.5 flex-1 {{ $isCompleted ? 'bg-blue-400' : 'bg-gray-200' }}"></div>
                                            <i data-lucide="chevron-right" class="w-5 h-5 mx-1 {{ $isCompleted ? 'text-blue-400' : 'text-gray-300' }}"></i>
                                            <div class="h-0.5 flex-1 {{ $isCompleted ? 'bg-blue-400' : 'bg-gray-200' }}"></div>
                                        </div>
                                        {{-- Mobile Arrow --}}
                                        <div class="lg:hidden flex justify-center w-full py-1">
                                            <i data-lucide="chevron-down" class="w-5 h-5 {{ $isCompleted ? 'text-blue-400' : 'text-gray-300' }}"></i>
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="text-gray-500 text-center py-4">No workflow steps available.</p>
                    @endif
                </x-card>
            </div>

            {{-- Sidebar --}}
            <div class="space-y-6">
                {{-- Current Reviewer --}}
                @if ($transaction->currentReviewer)
                    <x-card title="Current Reviewer">
                        <div class="space-y-3">
                            <div class="flex items-center gap-3">
                                <div class="relative">
                                    @if ($transaction->currentReviewer->department->logo)
                                        <div class="w-12 h-12 rounded-full ring-2 ring-blue-600 ring-offset-2">
                                            <img src="{{ asset('storage/' . $transaction->currentReviewer->department->logo) }}"
                                                alt="{{ $transaction->currentReviewer->department->name ?? 'Department' }} Logo"
                                                class="rounded-full object-cover w-full h-full" />
                                        </div>
                                    @else
                                        <div
                                            class="w-12 h-12 rounded-full bg-blue-600 text-white flex items-center justify-center">
                                            <span
                                                class="text-xl font-semibold">{{ substr($transaction->currentReviewer->department->name ?? 'D', 0, 1) }}</span>
                                        </div>
                                    @endif
                                </div>
                                <div>
                                    <div class="font-medium">
                                        {{ $transaction->currentReviewer->reviewer->full_name ?? 'Unknown' }}</div>
                                    <div class="text-sm text-gray-500">
                                        {{ $transaction->currentReviewer->department->name ?? '' }}</div>
                                </div>
                            </div>
                            @if ($transaction->currentReviewer->due_date)
                                <div class="space-y-2">
                                    <div
                                        class="flex items-center gap-2 text-sm {{ $transaction->currentReviewer->isOverdue() ? 'text-error' : 'text-gray-500' }}">
                                        <i data-lucide="clock" class="w-4 h-4"></i>
                                        <span>Due:
                                            {{ $transaction->currentReviewer->due_date->format('M d, Y h:i A') }}</span>
                                        @if ($transaction->currentReviewer->isOverdue())
                                            <span
                                                class="inline-block px-2 py-1 bg-red-600 text-white text-xs font-medium rounded">Beyond Time Processing</span>
                                        @endif
                                    </div>
                                    <div class="bg-gray-100 rounded-lg p-3">
                                        <div class="text-xs text-gray-500 mb-1">Time Remaining</div>
                                        <div id="countdown-timer"
                                            data-due-date="{{ $transaction->currentReviewer->due_date->toIso8601String() }}"
                                            class="font-mono font-semibold {{ $transaction->currentReviewer->isOverdue() ? 'text-red-600' : 'text-blue-600' }}">
                                            <svg class="animate-spin h-4 w-4 inline-block"
                                                xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                                <circle class="opacity-25" cx="12" cy="12" r="10"
                                                    stroke="currentColor" stroke-width="4"></circle>
                                                <path class="opacity-75" fill="currentColor"
                                                    d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
                                                </path>
                                            </svg> Calculating...
                                        </div>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </x-card>
                @endif

                {{-- Revision Info --}}
                @if ($transaction->revision_number > 0)
                    <x-card title="Revision Info">
                        <div class="text-center">
                            <div class="text-3xl font-bold text-primary">{{ $transaction->revision_number }}</div>
                            <div class="text-sm text-gray-500">Revisions Made</div>
                        </div>
                    </x-card>
                @endif

                {{-- Approval History --}}
                @php
                    $approvalHistory = $transaction->reviewers()
                        ->where('status', 'approved')
                        ->with(['reviewer', 'department'])
                        ->orderBy('reviewed_at', 'desc')
                        ->get();
                @endphp
                @if ($approvalHistory->isNotEmpty())
                    <x-card title="Approval History">
                        <div class="space-y-4">
                            @foreach ($approvalHistory as $approval)
                                <div class="p-4 bg-green-50 rounded-lg border border-green-200 space-y-3">
                                    <div class="flex items-center gap-2 text-green-700">
                                        <i data-lucide="check-circle" class="w-5 h-5"></i>
                                        <span class="font-semibold">Approved - Iteration #{{ $approval->iteration_number ?? '1' }}</span>
                                    </div>

                                    {{-- Approved By --}}
                                    <div class="space-y-2">
                                        <div class="text-xs text-gray-500 font-semibold">APPROVED BY</div>
                                        <div class="flex items-center gap-3 p-3 bg-white rounded-lg border border-green-100">
                                            <div class="relative">
                                                @if ($approval->department->logo ?? null)
                                                    <div class="w-10 h-10 rounded-full ring-2 ring-green-500 ring-offset-2">
                                                        <img src="{{ asset('storage/' . $approval->department->logo) }}"
                                                            alt="{{ $approval->department->name ?? 'Department' }} Logo"
                                                            class="rounded-full object-cover w-full h-full" />
                                                    </div>
                                                @else
                                                    <div class="w-10 h-10 rounded-full bg-green-500 text-white flex items-center justify-center">
                                                        <span class="text-lg font-semibold">{{ substr($approval->department->name ?? 'D', 0, 1) }}</span>
                                                    </div>
                                                @endif
                                            </div>
                                            <div class="flex-1">
                                                <div class="text-sm font-semibold text-gray-900">
                                                    {{ $approval->reviewer->full_name ?? $approval->reviewer->name ?? 'Unknown Reviewer' }}
                                                </div>
                                                <div class="text-xs text-gray-600">
                                                    {{ $approval->department->name ?? 'Unknown Department' }}
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    {{-- Approval Timestamp --}}
                                    @if ($approval->reviewed_at)
                                        <div class="space-y-2">
                                            <div class="text-xs text-gray-500 font-semibold">APPROVAL DATE & TIME</div>
                                            <div class="p-3 bg-white rounded-lg border border-green-100 flex items-center gap-2">
                                                <i data-lucide="calendar" class="w-4 h-4 text-green-600"></i>
                                                <span class="text-sm text-gray-900">{{ $approval->reviewed_at->format('M d, Y \\a\\t h:i A') }}</span>
                                            </div>
                                        </div>
                                    @endif

                                    {{-- Action Type --}}
                                    @if ($approval->action_type)
                                        <div class="space-y-2">
                                            <div class="text-xs text-gray-500 font-semibold">ACTION TYPE</div>
                                            <div class="p-3 bg-white rounded-lg border border-green-100">
                                                <span class="badge badge-success gap-2">
                                                    <i data-lucide="check" class="w-3 h-3"></i>
                                                    {{ ucwords(str_replace('_', ' ', $approval->action_type)) }}
                                                </span>
                                            </div>
                                        </div>
                                    @endif

                                    {{-- Remarks --}}
                                    @if ($approval->remarks)
                                        <div class="space-y-2">
                                            <div class="text-xs text-gray-500 font-semibold">REMARKS</div>
                                            <div class="p-3 bg-white rounded-lg border border-green-100">
                                                <p class="text-sm text-gray-900 leading-relaxed whitespace-pre-wrap">
                                                    {{ $approval->remarks }}
                                                </p>
                                            </div>
                                        </div>
                                    @endif

                                    {{-- Custom Documents Attached --}}
                                    @if ($approval->custom_document_attach && is_array($approval->custom_document_attach) && count($approval->custom_document_attach) > 0)
                                        <div class="space-y-2">
                                            <div class="text-xs text-gray-500 font-semibold">DOCUMENTS ATTACHED</div>
                                            <div class="p-3 bg-white rounded-lg border border-green-100">
                                                <div class="flex flex-wrap gap-2">
                                                    @foreach ($approval->custom_document_attach as $doc)
                                                        <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-medium bg-green-100 text-green-800 border border-green-300">
                                                            <i data-lucide="file-text" class="w-3 h-3 mr-1"></i>
                                                            {{ $doc }}
                                                        </span>
                                                    @endforeach
                                                </div>
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </x-card>
                @endif

                {{-- Rejection History --}}
                @php
                    $rejectionHistory = $transaction->reviewers()
                        ->where('status', 're_submit')
                        ->with(['reviewer', 'department'])
                        ->orderBy('reviewed_at', 'desc')
                        ->get();
                @endphp
                @if ($rejectionHistory->isNotEmpty())
                    <x-card title="Rejection History">
                        <div class="space-y-4">
                            @foreach ($rejectionHistory as $rejection)
                                <div class="p-4 bg-red-50 rounded-lg border border-red-200 space-y-3">
                                    <div class="flex items-center gap-2 text-error">
                                        <i data-lucide="x-circle" class="w-5 h-5"></i>
                                        <span class="font-semibold">Returned - Iteration #{{ $rejection->iteration_number ?? 'N/A' }}</span>
                                    </div>

                                    {{-- Rejected By --}}
                                    <div class="space-y-2">
                                        <div class="text-xs text-gray-500 font-semibold">REJECTED BY</div>
                                        <div class="flex items-center gap-3 p-3 bg-white rounded-lg border border-red-100">
                                            <div class="relative">
                                                @if ($rejection->department->logo)
                                                    <div class="w-10 h-10 rounded-full ring-2 ring-red-500 ring-offset-2">
                                                        <img src="{{ asset('storage/' . $rejection->department->logo) }}"
                                                            alt="{{ $rejection->department->name ?? 'Department' }} Logo"
                                                            class="rounded-full object-cover w-full h-full" />
                                                    </div>
                                                @else
                                                    <div class="w-10 h-10 rounded-full bg-red-500 text-white flex items-center justify-center">
                                                        <span class="text-lg font-semibold">{{ substr($rejection->department->name ?? 'D', 0, 1) }}</span>
                                                    </div>
                                                @endif
                                            </div>
                                            <div class="flex-1">
                                                <div class="text-sm font-semibold text-gray-900">
                                                    {{ $rejection->reviewer->name ?? 'Unknown Reviewer' }}
                                                </div>
                                                <div class="text-xs text-gray-600">
                                                    {{ $rejection->department->name ?? 'Unknown Department' }}
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    {{-- Rejection Timestamp --}}
                                    @if ($rejection->reviewed_at)
                                        <div class="space-y-2">
                                            <div class="text-xs text-gray-500 font-semibold">REJECTION DATE & TIME</div>
                                            <div class="p-3 bg-white rounded-lg border border-red-100 flex items-center gap-2">
                                                <i data-lucide="calendar" class="w-4 h-4 text-error"></i>
                                                <span class="text-sm text-gray-900">{{ $rejection->reviewed_at->format('M d, Y \\a\\t h:i A') }}</span>
                                            </div>
                                        </div>
                                    @endif

                                    {{-- Rejection Reason --}}
                                    @if ($rejection->rejection_reason)
                                        <div class="space-y-2">
                                            @if ($rejection->rejection_reason_category)
                                                <div class="text-xs text-gray-500 font-semibold">REJECTION CATEGORY</div>
                                                <div class="p-3 bg-white rounded-lg border border-red-100 mb-3">
                                                    <span class="badge badge-error gap-2">
                                                        <i data-lucide="tag" class="w-3 h-3"></i>
                                                        {{ ucwords(str_replace('_', ' ', $rejection->rejection_reason_category)) }}
                                                    </span>
                                                </div>
                                            @endif
                                            <div class="text-xs text-gray-500 font-semibold">DETAILED REASON FOR REJECTION</div>
                                            <div class="p-3 bg-white rounded-lg border border-red-100">
                                                <p class="text-sm text-gray-900 leading-relaxed">
                                                    {{ $rejection->rejection_reason }}
                                                </p>
                                            </div>
                                        </div>
                                    @endif

                                    {{-- Resubmission Deadline --}}
                                    @if ($rejection->resubmission_deadline)
                                        <div class="space-y-2">
                                            <div class="text-xs text-gray-500 font-semibold">RESUBMISSION DEADLINE</div>
                                            <div class="p-3 bg-yellow-50 rounded-lg border border-yellow-200 flex items-center gap-2">
                                                <i data-lucide="alert-circle" class="w-4 h-4 text-yellow-600"></i>
                                                <span class="text-sm text-yellow-900">
                                                    {{ \Carbon\Carbon::parse($rejection->resubmission_deadline)->format('M d, Y \\a\\t h:i A') }}
                                                    <span class="text-xs text-yellow-700">({{ \Carbon\Carbon::parse($rejection->resubmission_deadline)->diffForHumans() }})</span>
                                                </span>
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </x-card>
                @endif
            </div>
        </div>

        {{-- Cancel Transaction Modal --}}
        @if ($transaction->transaction_status === 'in_progress' && Auth::check() && Auth::id() === $transaction->created_by)
            <div id="cancel-modal"
                class="hidden fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center p-4">
                <div class="bg-white rounded-lg shadow-xl max-w-md w-full p-6">
                    <h3 class="font-bold text-lg text-red-600 mb-4">Cancel Transaction</h3>
                    <p class="mb-2">Are you sure you want to cancel this transaction?</p>
                    <p class="text-sm text-gray-500 mb-4">Transaction:
                        <strong>{{ $transaction->transaction_code }}</strong></p>

                    <form action="{{ route('transactions.cancel', $transaction) }}" method="POST">
                        @csrf
                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Reason for Cancellation <span class="text-red-600">*</span>
                            </label>
                            <textarea name="reason"
                                class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-600 focus:border-transparent"
                                rows="3" placeholder="Explain why you are cancelling this transaction..." required></textarea>
                        </div>

                        <div class="flex justify-end gap-3 mt-6">
                            <button type="button"
                                class="px-4 py-2 text-gray-700 font-medium rounded-lg hover:bg-gray-100 transition-colors"
                                onclick="document.getElementById('cancel-modal').classList.add('hidden')">
                                Cancel
                            </button>
                            <button type="submit"
                                class="inline-flex items-center px-4 py-2 bg-red-600 text-white font-medium rounded-lg hover:bg-red-700 transition-colors">
                                <i data-lucide="x-circle" class="w-4 h-4 mr-2"></i>
                                Confirm Cancellation
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    </x-container>

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                const countdownElement = document.getElementById('countdown-timer');

                if (!countdownElement) return;

                const dueDate = new Date(countdownElement.dataset.dueDate);

                function updateCountdown() {
                    const now = new Date();
                    const diff = dueDate - now;

                    if (diff <= 0) {
                        countdownElement.innerHTML = '<span class="text-red-600 font-bold">⏰ BEYOND TIME PROCESSING</span>';
                        countdownElement.classList.remove('text-blue-600');
                        countdownElement.classList.add('text-red-600');
                        return;
                    }

                    const days = Math.floor(diff / (1000 * 60 * 60 * 24));
                    const hours = Math.floor((diff % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
                    const minutes = Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60));
                    const seconds = Math.floor((diff % (1000 * 60)) / 1000);

                    let timeString = '';

                    if (days > 0) {
                        timeString += `<span class="text-lg">${days}</span><span class="text-xs ml-0.5">d</span> `;
                    }
                    if (days > 0 || hours > 0) {
                        timeString += `<span class="text-lg">${hours}</span><span class="text-xs ml-0.5">h</span> `;
                    }
                    if (days === 0) {
                        timeString += `<span class="text-lg">${minutes}</span><span class="text-xs ml-0.5">m</span> `;
                        timeString += `<span class="text-lg">${seconds}</span><span class="text-xs ml-0.5">s</span>`;
                    }

                    countdownElement.innerHTML = timeString || '0s';

                    // Change color based on urgency
                    if (days === 0 && hours < 6) {
                        countdownElement.classList.remove('text-blue-600');
                        countdownElement.classList.add('text-red-600');
                    } else if (days === 0 && hours < 24) {
                        countdownElement.classList.remove('text-blue-600');
                        countdownElement.classList.add('text-yellow-600');
                    } else {
                        countdownElement.classList.remove('text-red-600', 'text-yellow-600');
                        countdownElement.classList.add('text-blue-600');
                    }
                }

                // Update immediately
                updateCountdown();

                // Update every second
                setInterval(updateCountdown, 1000);
            });
        </script>
    @endpush
@endsection

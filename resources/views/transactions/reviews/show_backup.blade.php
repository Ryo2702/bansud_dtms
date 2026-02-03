@extends('layouts.app')

@section('title', 'Review Details')

@section('content')
    <x-container>
        {{-- Breadcrumb --}}
        <div class="mb-6">
            <div class="flex items-center gap-2 text-sm text-gray-500 mb-2">
                <a href="{{ route('transactions.reviews.index') }}" class="hover:text-primary">My Reviews</a>
                <i data-lucide="chevron-right" class="w-4 h-4"></i>
                <span>Review Details</span>
            </div>
            <div class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4">
                <div>
                    <h1 class="text-3xl font-bold">Review Details</h1>
                    <p class="text-gray-600 mt-1">Transaction: {{ $reviewer->transaction->transaction_code }}</p>
                </div>
                <div class="flex gap-2">
                    <a href="{{ route('transactions.reviews.index') }}" class="btn btn-outline">
                        <i data-lucide="arrow-left" class="w-4 h-4 mr-2"></i>
                        Back to Reviews
                    </a>
                </div>
            </div>
        </div>


        {{-- Document Tracking --}}
        <x-card title="Document Tracking">
            @include('transactions.reviews.partials._document_tracking', [
                'reviewer' => $reviewer,
                'workflowProgress' => $workflowProgress
            ])
        </x-card>
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            {{-- Main Content --}}
            <div class="lg:col-span-2 space-y-6">
                {{-- Review Information --}}
                <x-card title="Review Information">
                    @include('transactions.reviews.partials._review_info', ['reviewer' => $reviewer])
                </x-card>

                {{-- Skip Information (if skipped) --}}
                @if ($reviewer->isSkipped())
                    <x-card>
                        <div class="p-4 bg-warning/10 border-l-4 border-warning">
                            <h3 class="font-bold text-lg mb-4 flex items-center gap-2">
                                <i data-lucide="fast-forward" class="w-5 h-5 text-warning"></i>
                                Step Skipped
                            </h3>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    ->where('department_id', $step['department_id'])
                                    ->where('status', 're_submit')
                                    ->where('iteration_number', $reviewer->transaction->revision_number ?: 1)
                                    ->latest('reviewed_at')
                                    ->first();
                            }

                            // Calculate time status for color coding
                            $timeStatus = 'pending';
                            $processingMinutes = $step['processing_time'] ?? 0;

                            if (!$isOrigin) {
                                if ($isCompleted && isset($step['completed_at']) && isset($step['started_at'])) {
                                    $stepStart = \Carbon\Carbon::parse($step['started_at']);
                                    $stepEnd = $stepStart->copy()->addMinutes($processingMinutes);
                                    $completedAt = \Carbon\Carbon::parse($step['completed_at']);

                                    if ($completedAt <= $stepEnd) {
                                        $timeStatus = 'on-time';
                                    } else {
                                        $hoursOverdue = $completedAt->diffInHours($stepEnd);
                                        $timeStatus = $hoursOverdue <= 24 ? 'beyond-process' : 'overdue';
                                    }
                                } elseif ($isCurrent && isset($step['started_at'])) {
                                    $stepStart = \Carbon\Carbon::parse($step['started_at']);
                                    $stepEnd = $stepStart->copy()->addMinutes($processingMinutes);
                                    $now = now();

                                    if ($now <= $stepEnd) {
                                        $timeStatus = 'on-time';
                                    } else {
                                        $hoursOverdue = $now->diffInHours($stepEnd);
                                        $timeStatus = $hoursOverdue <= 24 ? 'beyond-process' : 'overdue';
                                    }
                                } elseif ($isCurrent && !isset($step['started_at'])) {
                                    $timeStatus = 'pending';
                                }
                            }

                            // Border color based on time status
                            $borderColor = match ($timeStatus) {
                                'on-time' => 'border-green-500',
                                'beyond-process' => 'border-orange-500',
                                'overdue' => 'border-red-500',
                                default => 'border-gray-300',
                            };

                            // Status flag color
                            $flagColor = match ($timeStatus) {
                                'on-time' => 'bg-green-500',
                                'beyond-process' => 'bg-orange-500',
                                'overdue' => 'bg-red-500',
                                default => 'bg-gray-300',
                            };

                            $stepNumber = $index + 1;
                            $modalId = 'step-modal-' . $stepNumber;
                        @endphp

                        {{-- Step Item --}}
                        <div class="flex items-center {{ $index < count($allSteps) - 1 ? 'flex-1' : '' }}">
                            <div class="flex flex-col items-center min-w-[180px] cursor-pointer group"
                                onclick="window['{{ $modalId }}'].showModal()">
                                {{-- Status Flag --}}
                                @if ($isOrigin)
                                    <div class="w-3 h-3 bg-purple-500 rounded-full mb-1 shadow-sm"></div>
                                @elseif($isCompleted || $isCurrent)
                                    <div
                                        class="w-3 h-3 {{ $flagColor }} rounded-full mb-1 shadow-sm {{ $isCurrent ? 'animate-pulse' : '' }}">
                                    </div>
                                @else
                                    <div class="w-3 h-3 bg-gray-400 rounded-full mb-1 shadow-sm opacity-50"></div>
                                @endif

                                {{-- Step Circle with Border --}}
                                <div
                                    class="w-14 h-14 rounded-full flex items-center justify-center text-sm font-bold border-4 shadow-lg transition-all group-hover:scale-110 group-hover:shadow-xl
                                            {{ $isOrigin ? 'bg-gradient-to-br from-purple-500 to-purple-600 text-white border-purple-300' : '' }}
                                            {{ $isCompleted && !$isOrigin ? 'bg-gradient-to-br from-green-500 to-green-600 text-white ' . $borderColor : '' }}
                                            {{ $isCurrent ? 'bg-gradient-to-br from-blue-500 to-blue-600 text-white animate-pulse ' . $borderColor : '' }}
                                            {{ $isReturned ? 'bg-gradient-to-br from-red-500 to-red-600 text-white border-red-300' : '' }}
                                            {{ !$isCompleted && !$isCurrent && !$isReturned && !$isOrigin ? 'bg-gray-200 text-gray-500 border-gray-300' : '' }}
                                        ">
                                    @if ($isOrigin)
                                        <i data-lucide="home" class="w-6 h-6"></i>
                                    @elseif($isCompleted)
                                        <i data-lucide="check" class="w-6 h-6"></i>
                                    @elseif($isReturned)
                                        <i data-lucide="x" class="w-6 h-6"></i>
                                    @else
                                        {{ $stepNumber }}
                                    @endif
                                </div>

                                {{-- Step Label --}}
                                <div
                                    class="mt-3 px-4 py-2 rounded-xl text-center max-w-[180px] border-2 {{ $isOrigin ? 'border-purple-400 bg-gradient-to-br from-purple-50 to-purple-100' : $borderColor . ' bg-white' }} shadow-md transition-all group-hover:shadow-lg">
                                    <div
                                        class="text-xs font-bold {{ $isOrigin ? 'text-purple-600' : 'text-gray-600' }} mb-1">
                                        STEP {{ $stepNumber }}
                                    </div>
                                    <div class="text-sm font-bold text-gray-900 break-words leading-tight">
                                        {{ $step['department_name'] ?? 'Unknown' }}
                                    </div>
                                    @if ($isOrigin)
                                        <span
                                            class="inline-block mt-1 px-2 py-0.5 bg-purple-500 text-white text-xs font-medium rounded-full">Origin</span>
                                    @elseif($isCompleted)
                                        <span
                                            class="inline-block mt-1 px-2 py-0.5 bg-green-500 text-white text-xs font-medium rounded-full">✓
                                            Completed</span>
                                    @elseif($isCurrent)
                                        <span
                                            class="inline-block mt-1 px-2 py-0.5 bg-blue-600 text-white text-xs font-medium rounded-full animate-pulse">●
                                            Current</span>
                                    @elseif($isReturned)
                                        <span
                                            class="inline-block mt-1 px-2 py-0.5 bg-red-500 text-white text-xs font-medium rounded-full">✗
                                            Returned</span>
                                    @else
                                        <span
                                            class="inline-block mt-1 px-2 py-0.5 bg-gray-400 text-white text-xs font-medium rounded-full">Pending</span>
                                    @endif
                                </div>
                            </div>

                            {{-- Arrow Connector --}}
                            @if ($index < count($allSteps) - 1)
                                <div class="hidden lg:flex flex-1 items-center justify-center px-3">
                                    <div
                                        class="flex-1 h-1 rounded {{ $isCompleted ? 'bg-gradient-to-r from-green-500 to-green-400' : 'bg-gray-300' }}">
                                    </div>
                                    <i data-lucide="chevron-right"
                                        class="w-6 h-6 {{ $isCompleted ? 'text-green-500' : 'text-gray-300' }} mx-1"></i>
                                </div>
                                {{-- Mobile Arrow --}}
                                <div class="lg:hidden flex justify-center w-full py-2">
                                    <i data-lucide="chevron-down"
                                        class="w-6 h-6 {{ $isCompleted ? 'text-green-500' : 'text-gray-300' }}"></i>
                                </div>
                            @endif
                        </div>

                        {{-- Step Detail Modal --}}
                        <x-modal :id="$modalId" :title="($isOrigin ? 'Origin Department: ' : 'Step ' . $stepNumber . ': ') .
                            ($step['department_name'] ?? 'Unknown')" size="lg">
                            <div class="space-y-4">
                                {{-- Status Badge --}}
                                <div class="flex items-center justify-between pb-3 border-b">
                                    <div>
                                        @if ($isOrigin)
                                            <span
                                                class="inline-flex items-center px-3 py-1.5 rounded-lg text-sm font-semibold bg-purple-100 text-purple-800 border-2 border-purple-300">
                                                <i data-lucide="home" class="w-4 h-4 mr-2"></i>
                                                Origin Department
                                            </span>
                                        @elseif($isCompleted)
                                            <span
                                                class="inline-flex items-center px-3 py-1.5 rounded-lg text-sm font-semibold bg-green-100 text-green-800 border-2 border-green-300">
                                                <i data-lucide="check-circle" class="w-4 h-4 mr-2"></i>
                                                Completed
                                            </span>
                                        @elseif($isCurrent)
                                            <span
                                                class="inline-flex items-center px-3 py-1.5 rounded-lg text-sm font-semibold bg-blue-100 text-blue-800 border-2 border-blue-300 animate-pulse">
                                                <i data-lucide="clock" class="w-4 h-4 mr-2"></i>
                                                In Progress
                                            </span>
                                        @elseif($isReturned)
                                            <span
                                                class="inline-flex items-center px-3 py-1.5 rounded-lg text-sm font-semibold bg-red-100 text-red-800 border-2 border-red-300">
                                                <i data-lucide="x-circle" class="w-4 h-4 mr-2"></i>
                                                Returned
                                            </span>
                                        @else
                                            <span
                                                class="inline-flex items-center px-3 py-1.5 rounded-lg text-sm font-semibold bg-gray-100 text-gray-800 border-2 border-gray-300">
                                                <i data-lucide="circle" class="w-4 h-4 mr-2"></i>
                                                Pending
                                            </span>
                                        @endif
                                    </div>

                                    {{-- Time Status Flag --}}
                                    @if (!$isOrigin && ($isCurrent || $isCompleted))
                                        <div>
                                            @if ($timeStatus === 'on-time')
                                                <span
                                                    class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-bold bg-green-100 text-green-800 border border-green-300">
                                                    <i data-lucide="check" class="w-3 h-3 mr-1"></i>
                                                    On Time
                                                </span>
                                            @elseif($timeStatus === 'beyond-process')
                                                <span
                                                    class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-bold bg-orange-100 text-orange-800 border border-orange-300">
                                                    <i data-lucide="clock" class="w-3 h-3 mr-1"></i>
                                                    Beyond Time
                                                </span>
                                            @elseif($timeStatus === 'overdue')
                                                <span
                                                    class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-bold bg-red-100 text-red-800 border border-red-300">
                                                    <i data-lucide="alert-circle" class="w-3 h-3 mr-1"></i>
                                                    Overdue
                                                </span>
                                            @endif
                                        </div>
                                    @endif
                                </div>

                                {{-- Department Info --}}
                                <div
                                    class="bg-gradient-to-r {{ $isOrigin ? 'from-purple-50 to-purple-100' : 'from-gray-50 to-gray-100' }} p-4 rounded-lg border-2 {{ $isOrigin ? 'border-purple-200' : $borderColor }}">
                                    <h4 class="font-semibold text-gray-900 mb-3">Department Information</h4>
                                    <dl class="grid grid-cols-2 gap-3 text-sm">
                                        <div>
                                            <dt class="text-gray-600 text-xs">Department</dt>
                                            <dd class="font-semibold text-gray-900">
                                                {{ $step['department_name'] ?? 'Unknown' }}</dd>
                                        </div>
                                        @if (!$isOrigin && isset($step['action']))
                                            <div>
                                                <dt class="text-gray-600 text-xs">Action Required</dt>
                                                <dd class="font-medium text-gray-800">{{ $step['action'] }}</dd>
                                            </div>
                                        @endif
                                        @if (!$isOrigin && isset($step['process_time_value']) && isset($step['process_time_unit']))
                                            <div>
                                                <dt class="text-gray-600 text-xs">Expected Processing Time</dt>
                                                <dd class="font-semibold text-blue-600">{{ $step['process_time_value'] }}
                                                    {{ $step['process_time_unit'] }}</dd>
                                            </div>
                                        @endif
                                        @if (isset($step['started_at']))
                                            <div>
                                                <dt class="text-gray-600 text-xs">Started At</dt>
                                                <dd class="font-medium text-gray-800">
                                                    {{ \Carbon\Carbon::parse($step['started_at'])->format('M d, Y h:i A') }}
                                                </dd>
                                            </div>
                                        @endif
                                        @if (isset($step['completed_at']))
                                            <div>
                                                <dt class="text-gray-600 text-xs">Completed At</dt>
                                                <dd class="font-medium text-gray-800">
                                                    {{ \Carbon\Carbon::parse($step['completed_at'])->format('M d, Y h:i A') }}
                                                </dd>
                                            </div>
                                        @endif
                                        @if (isset($step['received_by']))
                                            <div class="col-span-2">
                                                <dt class="text-gray-600 text-xs">Received By</dt>
                                                <dd class="font-medium text-gray-800">
                                                    {{ is_array($step['received_by']) ? $step['received_by']['name'] ?? 'Unknown' : $step['received_by'] }}
                                                </dd>
                                            </div>
                                        @endif
                                    </dl>
                                </div>

                                @if (!$isOrigin)
                                    {{-- Processing Time Details --}}
                                    @if ($isCompleted || $isCurrent)
                                        <div
                                            class="bg-gradient-to-r {{ $timeStatus === 'on-time' ? 'from-green-50 to-green-100 border-green-200' : ($timeStatus === 'beyond-process' ? 'from-orange-50 to-orange-100 border-orange-200' : 'from-red-50 to-red-100 border-red-200') }} p-4 rounded-lg border-2">
                                            <h4 class="font-semibold text-gray-900 mb-3 flex items-center gap-2">
                                                <i data-lucide="timer" class="w-4 h-4"></i>
                                                Processing Time Tracking
                                            </h4>
                                            @if (isset($step['started_at']))
                                                @php
                                                    $stepStartTime = \Carbon\Carbon::parse($step['started_at']);
                                                    $expectedEndTime = $stepStartTime
                                                        ->copy()
                                                        ->addMinutes($processingMinutes);
                                                    $actualEndTime = isset($step['completed_at'])
                                                        ? \Carbon\Carbon::parse($step['completed_at'])
                                                        : now();
                                                    $actualDuration = $stepStartTime->diffInMinutes($actualEndTime);
                                                @endphp
                                                <div class="grid grid-cols-2 gap-3 text-sm">
                                                    <div>
                                                        <dt class="text-gray-600 text-xs">Expected Duration</dt>
                                                        <dd class="font-bold text-gray-900">{{ $processingMinutes }}
                                                            minutes</dd>
                                                    </div>
                                                    <div>
                                                        <dt class="text-gray-600 text-xs">Actual Duration</dt>
                                                        <dd
                                                            class="font-bold {{ $timeStatus === 'on-time' ? 'text-green-600' : ($timeStatus === 'beyond-process' ? 'text-orange-600' : 'text-red-600') }}">
                                                            {{ $actualDuration }} minutes
                                                        </dd>
                                                    </div>
                                                    <div>
                                                        <dt class="text-gray-600 text-xs">Expected Completion</dt>
                                                        <dd class="font-medium text-gray-800">
                                                            {{ $expectedEndTime->format('M d, Y h:i A') }}</dd>
                                                    </div>
                                                    @if (isset($step['completed_at']))
                                                        <div>
                                                            <dt class="text-gray-600 text-xs">Actual Completion</dt>
                                                            <dd class="font-medium text-gray-800">
                                                                {{ $actualEndTime->format('M d, Y h:i A') }}</dd>
                                                        </div>
                                                    @else
                                                        <div>
                                                            <dt class="text-gray-600 text-xs">Time Remaining</dt>
                                                            <dd
                                                                class="font-medium {{ now() > $expectedEndTime ? 'text-red-600' : 'text-blue-600' }}">
                                                                {{ now() > $expectedEndTime ? 'Overdue by ' . $expectedEndTime->diffForHumans(now(), true) : $expectedEndTime->diffForHumans(now()) }}
                                                            </dd>
                                                        </div>
                                                    @endif
                                                </div>
                                            @endif
                                        </div>
                                    @endif
                                @endif

                                {{-- Staff & Requester Info --}}
                                <div
                                    class="bg-gradient-to-r from-purple-50 to-pink-50 p-4 rounded-lg border border-purple-200">
                                    <h4 class="font-semibold text-gray-900 mb-3 flex items-center gap-2">
                                        <i data-lucide="users" class="w-4 h-4"></i>
                                        Transaction Details
                                    </h4>
                                    <dl class="grid grid-cols-1 gap-3 text-sm">
                                        <div>
                                            <dt class="text-gray-600 text-xs">Requested By</dt>
                                            <dd class="font-medium text-gray-900">
                                                @if ($reviewer->transaction->requested_by_staff_id && $reviewer->transaction->requestedByStaff)
                                                    {{ $reviewer->transaction->requestedByStaff->full_name }}
                                                    <span
                                                        class="text-xs text-gray-500">({{ $reviewer->transaction->requestedByStaff->position ?? $reviewer->transaction->requestedByStaff->role }})</span>
                                                @elseif ($reviewer->transaction->requester)
                                                    {{ $reviewer->transaction->requester->name }}
                                                @else
                                                    {{ $reviewer->transaction->creator->full_name ?? 'N/A' }}
                                                @endif
                                            </dd>
                                        </div>
                                        @if (
                                            $reviewer->transaction->creator &&
                                                (($reviewer->transaction->requested_by_staff_id &&
                                                    $reviewer->transaction->creator->id != $reviewer->transaction->requestedByStaff?->user_id) ||
                                                    ($reviewer->transaction->requested_by &&
                                                        $reviewer->transaction->creator->id != $reviewer->transaction->requested_by)))
                                            <div>
                                                <dt class="text-gray-600 text-xs">Created By</dt>
                                                <dd class="font-medium text-blue-600">
                                                    <i data-lucide="user-plus" class="w-3 h-3 inline"></i>
                                                    {{ $reviewer->transaction->creator->name }}
                                                </dd>
                                            </div>
                                        @endif
                                        <div>
                                            <dt class="text-gray-600 text-xs">Transaction Code</dt>
                                            <dd class="font-mono font-semibold text-primary">
                                                {{ $reviewer->transaction->transaction_code }}</dd>
                                        </div>
                                        <div>
                                            <dt class="text-gray-600 text-xs">TS# (Workflow ID)</dt>
                                            <dd class="font-mono font-semibold text-gray-900">
                                                {{ $reviewer->transaction->workflow_id ?? 'N/A' }}</dd>
                                        </div>
                                    </dl>
                                </div>

                                {{-- Additional Details --}}
                                @if (!$isOrigin && (isset($step['remarks']) || $stepRejection))
                                    <div class="bg-yellow-50 p-4 rounded-lg border border-yellow-200">
                                        <h4 class="font-semibold text-gray-900 mb-2">Additional Information</h4>
                                        @if (isset($step['remarks']))
                                            <p class="text-sm text-gray-700 mb-2"><strong>Remarks:</strong>
                                                {{ $step['remarks'] }}</p>
                                        @endif
                                        @if ($stepRejection)
                                            <div class="mt-2 p-3 bg-red-100 border border-red-300 rounded">
                                                <p class="text-sm text-red-800 font-semibold mb-1">Rejection Details:</p>
                                                <p class="text-sm text-red-700">
                                                    {{ $stepRejection->rejection_reason ?? 'No reason provided' }}</p>
                                                <p class="text-xs text-red-600 mt-1">
                                                    Rejected on
                                                    {{ $stepRejection->reviewed_at ? $stepRejection->reviewed_at->format('M d, Y h:i A') : 'N/A' }}
                                                </p>
                                            </div>
                                        @endif
                                    </div>
                                @endif
                            </div>

                            <x-slot name="actions">
                                <button type="button" class="btn btn-outline"
                                    onclick="window['{{ $modalId }}'].close()">
                                    Close
                                </button>
                            </x-slot>
                        </x-modal>
                    @endforeach
                </div>
            @else
                <p class="text-gray-500 text-center py-8">No workflow steps available.</p>
            @endif
        </x-card>
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            {{-- Main Content --}}
            <div class="lg:col-span-2 space-y-6">
                {{-- Review Information --}}
                <x-card title="Review Information">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        {{-- Primary Information --}}
                        <div>
                            <dt class="text-sm text-gray-500">TS# (Workflow ID)</dt>
                            <dd class="font-mono font-bold text-primary text-lg">
                                {{ $reviewer->transaction->workflow_id ?? 'N/A' }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-sm text-gray-500">Transaction Type</dt>
                            <dd class="font-semibold text-lg text-blue-600">
                                {{ $reviewer->transaction->workflow->transaction_name ?? ($reviewer->transaction->transactionType->name ?? 'N/A') }}
                            </dd>
                        </div>
                        <div class="md:col-span-2">
                            <dt class="text-sm text-gray-500">Requested By</dt>
                            <dd class="font-medium text-lg">
                                @if ($reviewer->transaction->requested_by_staff_id && $reviewer->transaction->requestedByStaff)
                                    {{ $reviewer->transaction->requestedByStaff->full_name }}
                                    <span
                                        class="text-sm text-gray-500">({{ $reviewer->transaction->requestedByStaff->position ?? $reviewer->transaction->requestedByStaff->role }})</span>
                                @elseif ($reviewer->transaction->requester)
                                    {{ $reviewer->transaction->requester->name }}
                                    @if ($reviewer->transaction->requester->email)
                                        <span
                                            class="text-sm text-gray-500">({{ $reviewer->transaction->requester->email }})</span>
                                    @endif
                                @else
                                    {{ $reviewer->transaction->creator->full_name ?? 'N/A' }}
                                @endif
                                @if (
                                    $reviewer->transaction->creator &&
                                        (($reviewer->transaction->requested_by_staff_id &&
                                            $reviewer->transaction->creator->id != $reviewer->transaction->requestedByStaff?->user_id) ||
                                            ($reviewer->transaction->requested_by &&
                                                $reviewer->transaction->creator->id != $reviewer->transaction->requested_by)))
                                    <div class="text-xs text-blue-600 mt-1">
                                        <i data-lucide="user-plus" class="w-3 h-3 inline"></i>
                                        Created by: {{ $reviewer->transaction->creator->name }}
                                    </div>
                                @endif
                            </dd>
                        </div>

                        {{-- Divider --}}
                        <div class="md:col-span-2 border-t border-gray-200 my-2"></div>

                        {{-- Additional Details --}}
                        <div>
                            <dt class="text-sm text-gray-500">Transaction Code</dt>
                            <dd>
                                <a href="{{ route('transactions.show', $reviewer->transaction) }}"
                                    class="font-mono font-bold text-primary hover:underline">
                                    {{ $reviewer->transaction->transaction_code }}
                                </a>
                            </dd>
                        </div>
                        <div>
                            <dt class="text-sm text-gray-500">Origin Department</dt>
                            <dd>
                                <span class="badge badge-outline">
                                    <i data-lucide="building-2" class="w-3 h-3 mr-1"></i>
                                    {{ $reviewer->transaction->originDepartment->name ?? 'N/A' }}
                                </span>
                            </dd>
                        </div>
                        <div>
                            <dt class="text-sm text-gray-500">Review Status</dt>
                            <dd>
                                <x-status-badge :status="$reviewer->status" :labels="['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected']" :variants="[
                                    'pending' => 'badge-warning',
                                    'approved' => 'badge-success',
                                    'rejected' => 'badge-error',
                                ]" />
                                @if ($reviewer->isOverdue())
                                    <span class="badge badge-error ml-1">Beyond Time Processing</span>
                                @endif
                            </dd>
                        </div>
                        <div>
                            <dt class="text-sm text-gray-500">Reviewer Department</dt>
                            <dd class="font-medium">{{ $reviewer->department->name ?? 'N/A' }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm text-gray-500">Due Date</dt>
                            <dd class="{{ $reviewer->isOverdue() ? 'text-error font-bold' : '' }}">
                                @if ($reviewer->due_date)
                                    <i data-lucide="calendar" class="w-4 h-4 inline mr-1"></i>
                                    {{ $reviewer->due_date->format('M d, Y h:i A') }}
                                    @if ($reviewer->isOverdue())
                                        <span class="text-sm ml-2">({{ $reviewer->due_date->diffForHumans() }})</span>
                                    @endif
                                @else
                                    <span class="text-gray-400">No deadline set</span>
                                @endif
                            </dd>
                        </div>

                        {{-- Receiving Status --}}
                        <div>
                            <dt class="text-sm text-gray-500">Receiving Status</dt>
                            <dd>
                                @if ($reviewer->received_status === 'received')
                                    <span class="badge badge-success">
                                        <i data-lucide="package-check" class="w-3 h-3 mr-1"></i>
                                        Received
                                    </span>
                                    @if ($reviewer->receivedBy)
                                        <div class="text-xs text-gray-500 mt-1">
                                            by {{ $reviewer->receivedBy->name }} at
                                            {{ $reviewer->received_at->format('M d, Y h:i A') }}
                                        </div>
                                    @endif
                                @elseif($reviewer->received_status === 'not_received')
                                    <span class="badge badge-error">
                                        <i data-lucide="package-x" class="w-3 h-3 mr-1"></i>
                                        Not Received
                                    </span>
                                @else
                                    <span class="badge badge-warning">
                                        <i data-lucide="package" class="w-3 h-3 mr-1"></i>
                                        Pending Receipt
                                    </span>
                                @endif
                            </dd>
                        </div>

                        {{-- Time Remaining (Only if received) --}}
                        @if ($reviewer->received_status === 'received' && $reviewer->due_date && !$reviewer->reviewed_at)
                            <div class="col-span-full">
                                <dt class="text-sm text-gray-500 mb-2">Time Remaining</dt>
                                <dd>
                                    <div id="countdown-timer"
                                        class="p-4 bg-gradient-to-r from-blue-50 to-indigo-50 rounded-lg border-2 border-blue-200">
                                        <div class="flex items-center justify-between mb-2">
                                            <span class="text-sm font-semibold text-blue-900">Review Deadline
                                                Countdown</span>
                                            <i data-lucide="timer" class="w-5 h-5 text-blue-600"></i>
                                        </div>
                                        <div id="countdown-display" class="grid grid-cols-4 gap-2 text-center">
                                            <div class="bg-white rounded-lg p-3 shadow">
                                                <div id="days" class="text-2xl font-bold text-blue-600">--</div>
                                                <div class="text-xs text-gray-600 uppercase">Days</div>
                                            </div>
                                            <div class="bg-white rounded-lg p-3 shadow">
                                                <div id="hours" class="text-2xl font-bold text-blue-600">--</div>
                                                <div class="text-xs text-gray-600 uppercase">Hours</div>
                                            </div>
                                            <div class="bg-white rounded-lg p-3 shadow">
                                                <div id="minutes" class="text-2xl font-bold text-blue-600">--</div>
                                                <div class="text-xs text-gray-600 uppercase">Minutes</div>
                                            </div>
                                            <div class="bg-white rounded-lg p-3 shadow">
                                                <div id="seconds" class="text-2xl font-bold text-blue-600">--</div>
                                                <div class="text-xs text-gray-600 uppercase">Seconds</div>
                                            </div>
                                        </div>
                                        <div id="countdown-message" class="mt-3 text-center text-sm"></div>
                                    </div>
                                </dd>
                            </div>
                        @endif

                        <div>
                            <dt class="text-sm text-gray-500">Date Filed</dt>
                            <dd class="font-medium">
                                <i data-lucide="file-text" class="w-4 h-4 inline mr-1 text-gray-400"></i>
                                {{ $reviewer->transaction->created_at->format('M d, Y h:i A') }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-sm text-gray-500">Expected Release Date</dt>
                            <dd class="font-medium">
                                @php
                                    $expectedRelease = null;
                                    if ($reviewer->transaction->workflow && $reviewer->transaction->created_at) {
                                        $totalProcessingMinutes = 0;
                                        $workflowSteps =
                                            $reviewer->transaction->workflow_snapshot['steps'] ??
                                            $reviewer->transaction->workflow->getWorkflowSteps();
                                        foreach ($workflowSteps as $step) {
                                            $processTimeValue = $step['process_time_value'] ?? 0;
                                            $processTimeUnit = $step['process_time_unit'] ?? 'days';
                                            switch ($processTimeUnit) {
                                                case 'minutes':
                                                    $totalProcessingMinutes += $processTimeValue;
                                                    break;
                                                case 'hours':
                                                    $totalProcessingMinutes += $processTimeValue * 60;
                                                    break;
                                                case 'days':
                                                    $totalProcessingMinutes += $processTimeValue * 1440;
                                                    break;
                                                case 'weeks':
                                                    $totalProcessingMinutes += $processTimeValue * 10080;
                                                    break;
                                            }
                                        }
                                        $expectedRelease = $reviewer->transaction->created_at
                                            ->copy()
                                            ->addMinutes($totalProcessingMinutes);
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
                        <div>
                            <dt class="text-sm text-gray-500">Iteration</dt>
                            <dd class="font-medium">{{ $reviewer->iteration_number ?? 1 }}</dd>
                        </div>
                        @if ($reviewer->reviewed_at)
                            <div>
                                <dt class="text-sm text-gray-500">Reviewed At</dt>
                                <dd class="font-medium">{{ $reviewer->reviewed_at->format('M d, Y h:i A') }}</dd>
                            </div>
                        @endif

                        {{-- Processing Time Information --}}
                        @if ($reviewer->started_processing_at)
                            <div class="md:col-span-2 border-t border-gray-200 my-2"></div>
                            <div class="md:col-span-2">
                                <dt class="text-sm text-gray-500 mb-2">Processing Time Tracking</dt>
                                <dd>
                                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 p-4 bg-gray-50 rounded-lg">
                                        <div>
                                            <div class="text-xs text-gray-500">Started Processing</div>
                                            <div class="font-medium">
                                                {{ $reviewer->started_processing_at->format('M d, Y h:i A') }}</div>
                                        </div>
                                        @if ($reviewer->action_taken_at)
                                            <div>
                                                <div class="text-xs text-gray-500">Action Taken</div>
                                                <div class="font-medium">
                                                    {{ $reviewer->action_taken_at->format('M d, Y h:i A') }}</div>
                                            </div>
                                        @endif
                                        <div>
                                            <div class="text-xs text-gray-500">Processing Time</div>
                                            <div class="flex items-center gap-2">
                                                <span
                                                    class="font-bold {{ $reviewer->processing_time_status === 'on_time' ? 'text-green-600' : ($reviewer->processing_time_status === 'beyond_processing' ? 'text-orange-600' : 'text-red-600') }}">
                                                    {{ $reviewer->getFormattedProcessingTime() }}
                                                </span>
                                                <span
                                                    class="badge {{ $reviewer->getProcessingTimeBadgeClass() }} text-xs">
                                                    {{ $reviewer->getProcessingTimeLabel() }}
                                                </span>
                                            </div>
                                            <div class="text-xs text-gray-500 mt-1">
                                                Expected: {{ $reviewer->expected_processing_minutes ?? 30 }} mins
                                            </div>
                                        </div>
                                    </div>
                                </dd>
                            </div>
                        @elseif($reviewer->received_status === 'received' && $reviewer->status === 'pending')
                            <div class="md:col-span-2 border-t border-gray-200 my-2"></div>
                            <div class="md:col-span-2">
                                <dt class="text-sm text-gray-500 mb-2">Processing Time Status</dt>
                                <dd>
                                    <div class="p-4 bg-yellow-50 border border-yellow-200 rounded-lg">
                                        <div class="flex items-center gap-2 text-yellow-800">
                                            <i data-lucide="clock" class="w-4 h-4"></i>
                                            <span class="font-medium">Timer will start when you begin processing this
                                                review</span>
                                        </div>
                                    </div>
                                </dd>
                            </div>
                        @endif

                        <div>
                            <dt class="text-sm text-gray-500">Created At</dt>
                            <dd class="text-sm">{{ $reviewer->created_at->format('M d, Y h:i A') }}</dd>
                        </div>
                    </div>
                </x-card>

                {{-- Skip Information (if skipped) --}}
                @if ($reviewer->isSkipped())
                    <x-card>
                        <div class="p-4 bg-warning/10 border-l-4 border-warning">
                            <h3 class="font-bold text-lg mb-4 flex items-center gap-2">
                                <i data-lucide="fast-forward" class="w-5 h-5 text-warning"></i>
                                Step Skipped
                            </h3>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <dt class="text-sm text-gray-600">Skip Category</dt>
                                    <dd>
                                        <span class="badge {{ $reviewer->getSkipCategoryBadgeClass() }} gap-2">
                                            <i data-lucide="tag" class="w-3 h-3"></i>
                                            {{ $reviewer->getSkipCategoryLabel() }}
                                        </span>
                                    </dd>
                                </div>
                                <div>
                                    <dt class="text-sm text-gray-600">Skipped By</dt>
                                    <dd class="font-medium">
                                        @if ($reviewer->skippedBy)
                                            {{ $reviewer->skippedBy->name }}
                                            <span class="text-sm text-gray-500">({{ $reviewer->skippedBy->email }})</span>
                                        @else
                                            N/A
                                        @endif
                                    </dd>
                                </div>
                                <div>
                                    <dt class="text-sm text-gray-600">Skipped At</dt>
                                    <dd class="font-medium">
                                        @if ($reviewer->skipped_at)
                                            {{ $reviewer->skipped_at->format('M d, Y h:i A') }}
                                            <span
                                                class="text-sm text-gray-500">({{ $reviewer->skipped_at->diffForHumans() }})</span>
                                        @else
                                            N/A
                                        @endif
                                    </dd>
                                </div>
                                @if ($reviewer->wasReturnedAfterSkip())
                                    <div>
                                        <dt class="text-sm text-gray-600">Returned At</dt>
                                        <dd class="font-medium">
                                            @if ($reviewer->returned_at)
                                                {{ $reviewer->returned_at->format('M d, Y h:i A') }}
                                                <span class="badge badge-info ml-2">Returned</span>
                                            @else
                                                N/A
                                            @endif
                                        </dd>
                                    </div>
                                @endif
                                <div class="md:col-span-2">
                                    <dt class="text-sm text-gray-600 mb-2">Skip Reason</dt>
                                    <dd class="bg-white p-3 rounded border border-gray-200">
                                        <p class="text-gray-700">{{ $reviewer->skip_reason ?? 'No reason provided' }}</p>
                                    </dd>
                                </div>
                            </div>
                        </div>
                    </x-card>
                @endif

                {{-- Rejection Reason (if rejected) --}}
                @if ($reviewer->rejection_reason)
                    <x-card title="Rejection Reason">
                        @if ($reviewer->rejection_reason_category)
                            <div class="mb-3">
                                <span class="text-sm text-gray-600 block mb-1">Category:</span>
                                <span class="badge badge-error gap-2">
                                    <i data-lucide="tag" class="w-3 h-3"></i>
                                    {{ ucwords(str_replace('_', ' ', $reviewer->rejection_reason_category)) }}
                                </span>
                            </div>
                        @endif
                        <div class="p-4 bg-red-50 rounded-lg border border-red-200">
                            <p class="text-error">{{ $reviewer->rejection_reason }}</p>
                        </div>
                        @if ($reviewer->resubmission_deadline)
                            <div class="mt-3 flex items-center gap-2 text-sm text-gray-600">
                                <i data-lucide="clock" class="w-4 h-4"></i>
                                <span>Resubmission deadline:
                                    {{ $reviewer->resubmission_deadline->format('M d, Y') }}</span>
                            </div>
                        @endif
                    </x-card>
                @endif


                {{-- Document Attachments --}}
                <x-card title="Document Attachments">
                    @include('transactions.reviews.partials._document_attachments', ['reviewer' => $reviewer])
                </x-card>

                {{-- Previous Reviewer Info (if reassigned) --}}
                @if ($reviewer->previousReviewer)
                    <x-card title="Previous Reviewer">
                        <div class="flex items-center gap-3 p-3 bg-gray-50 rounded-lg">
                            <div class="avatar placeholder">
                                <div class="bg-gray-200 text-gray-600 rounded-full w-10">
                                    <span>{{ substr($reviewer->previousReviewer->full_name ?? 'U', 0, 1) }}</span>
                                </div>
                            </div>
                            <div>
                                <div class="font-medium">{{ $reviewer->previousReviewer->full_name }}</div>
                                <div class="text-sm text-gray-500">{{ $reviewer->previousReviewer->email ?? '' }}</div>
                            </div>
                        </div>
                        <p class="mt-2 text-sm text-gray-500">This review was reassigned from the previous reviewer.</p>
                    </x-card>
                @endif
            </div>

            {{-- Sidebar --}}
            <div class="space-y-6">



            </div>
        </div>
    </x-container>

    @if ($reviewer->received_status === 'received' && $reviewer->due_date && !$reviewer->reviewed_at)
                                <i data-lucide="paperclip" class="w-4 h-4 text-green-600"></i>
                                Required Attachment Documents
                            </h4>
                            <div class="flex flex-wrap gap-2">
                                @foreach ($reviewer->transaction->workflow->documentTags as $tag)
                                    <span
                                        class="inline-flex items-center px-3 py-1.5 rounded-lg text-sm font-medium bg-green-100 text-green-800 border border-green-300">
                                        <i data-lucide="file-check" class="w-4 h-4 mr-1.5"></i>
                                        {{ $tag->name }}
                                        @if ($tag->pivot && $tag->pivot->is_required)
                                            <span
                                                class="ml-1.5 text-xs bg-green-600 text-white px-1.5 py-0.5 rounded">Required</span>
                                        @endif
                                    </span>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    {{-- Additional Attachments by All Reviewers --}}
                    <div>
                        <h4 class="text-sm font-semibold text-gray-700 mb-3 flex items-center gap-2">
                            <i data-lucide="plus-circle" class="w-4 h-4 text-blue-600"></i>
                            Additional Attachments (by Reviewers)
                        </h4>
                        @php
                            // Get all reviewers' attachments including current reviewer
$allReviewerAttachments = collect();
$allReviewers = $reviewer->transaction->reviewers->where('status', 'approved');

foreach ($allReviewers as $rev) {
    if ($rev->custom_document_attach && is_array($rev->custom_document_attach)) {
        foreach ($rev->custom_document_attach as $doc) {
            $allReviewerAttachments->push([
                'name' => $doc,
                'reviewer' => $rev->reviewer->name ?? 'Unknown',
                'department' => $rev->department->name ?? 'N/A',
                'reviewed_at' => $rev->reviewed_at
                    ? $rev->reviewed_at->format('M d, Y h:i A')
                    : 'N/A',
                                        ]);
                                    }
                                }
                            }
                        @endphp
                        @if ($allReviewerAttachments->count() > 0)
                            <div class="space-y-2">
                                @foreach ($allReviewerAttachments as $attachment)
                                    <div class="p-3 bg-blue-50 rounded-lg border border-blue-200">
                                        <div class="flex items-start gap-3">
                                            <i data-lucide="file-plus"
                                                class="w-5 h-5 text-blue-600 flex-shrink-0 mt-0.5"></i>
                                            <div class="flex-1">
                                                <div class="font-medium text-gray-900">{{ $attachment['name'] }}</div>
                                                <div class="text-xs text-gray-600 mt-1">
                                                    <span class="font-medium">Added by:</span>
                                                    {{ $attachment['reviewer'] }} ({{ $attachment['department'] }})
                                                    <span class="mx-1">•</span>
                                                    <span>{{ $attachment['reviewed_at'] }}</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="p-4 bg-gray-50 rounded-lg border border-gray-200 text-center">
                                <i data-lucide="inbox" class="w-8 h-8 text-gray-400 mx-auto mb-2"></i>
                                <p class="text-gray-500 text-sm">No attachment</p>
                            </div>
                        @endif
                    </div>
                </x-card>

                {{-- Previous Reviewer Info (if reassigned) --}}
                @if ($reviewer->previousReviewer)
                    <x-card title="Previous Reviewer">
                        <div class="flex items-center gap-3 p-3 bg-gray-50 rounded-lg">
                            <div class="avatar placeholder">
                                <div class="bg-gray-200 text-gray-600 rounded-full w-10">
                                    <span>{{ substr($reviewer->previousReviewer->full_name ?? 'U', 0, 1) }}</span>
                                </div>
                            </div>
                            <div>
                                <div class="font-medium">{{ $reviewer->previousReviewer->full_name }}</div>
                                <div class="text-sm text-gray-500">{{ $reviewer->previousReviewer->email ?? '' }}</div>
                            </div>
                        </div>
                        <p class="mt-2 text-sm text-gray-500">This review was reassigned from the previous reviewer.</p>
                    </x-card>
                @endif
            </div>

            {{-- Sidebar --}}
            <div class="space-y-6">



            </div>
        </div>
    </x-container>

    @if ($reviewer->received_status === 'received' && $reviewer->due_date && !$reviewer->reviewed_at)
        @push('scripts')
            <script>
                // Countdown Timer - Only starts if transaction is received
                (function() {
                    const dueDate = new Date('{{ $reviewer->due_date->toIso8601String() }}').getTime();

                    function updateCountdown() {
                        const now = new Date().getTime();
                        const distance = dueDate - now;

                        if (distance < 0) {
                            // Timer expired
                            document.getElementById('countdown-timer').classList.remove('from-blue-50', 'to-indigo-50',
                                'border-blue-200');
                            document.getElementById('countdown-timer').classList.add('from-red-50', 'to-red-100',
                                'border-red-300');

                            document.getElementById('days').textContent = '00';
                            document.getElementById('hours').textContent = '00';
                            document.getElementById('minutes').textContent = '00';
                            document.getElementById('seconds').textContent = '00';

                            document.querySelectorAll('#countdown-display .text-blue-600').forEach(el => {
                                el.classList.remove('text-blue-600');
                                el.classList.add('text-red-600');
                            });

                            document.getElementById('countdown-message').innerHTML =
                                '<span class="text-red-600 font-bold"><i data-lucide="alert-circle" class="w-4 h-4 inline mr-1"></i>DEADLINE EXCEEDED!</span>';

                            // Re-render lucide icons
                            if (typeof lucide !== 'undefined') {
                                lucide.createIcons();
                            }

                            clearInterval(countdownInterval);
                            return;
                        }

                        // Calculate time units
                        const days = Math.floor(distance / (1000 * 60 * 60 * 24));
                        const hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
                        const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
                        const seconds = Math.floor((distance % (1000 * 60)) / 1000);

                        // Update display
                        document.getElementById('days').textContent = String(days).padStart(2, '0');
                        document.getElementById('hours').textContent = String(hours).padStart(2, '0');
                        document.getElementById('minutes').textContent = String(minutes).padStart(2, '0');
                        document.getElementById('seconds').textContent = String(seconds).padStart(2, '0');

                        // Update message based on time remaining
                        let message = '';
                        let colorClass = 'text-blue-600';

                        if (days === 0 && hours < 1) {
                            message =
                                '<span class="text-red-600 font-semibold animate-pulse">⚠️ URGENT: Less than 1 hour remaining!</span>';
                            document.getElementById('countdown-timer').classList.remove('from-blue-50', 'to-indigo-50',
                                'border-blue-200');
                            document.getElementById('countdown-timer').classList.add('from-red-50', 'to-red-100',
                                'border-red-300');

                            document.querySelectorAll('#countdown-display .text-blue-600').forEach(el => {
                                el.classList.remove('text-blue-600');
                                el.classList.add('text-red-600');
                            });
                        } else if (days === 0 && hours < 6) {
                            message = '<span class="text-orange-600 font-semibold">⏰ Less than 6 hours remaining</span>';
                            document.getElementById('countdown-timer').classList.remove('from-blue-50', 'to-indigo-50',
                                'border-blue-200');
                            document.getElementById('countdown-timer').classList.add('from-orange-50', 'to-yellow-50',
                                'border-orange-200');

                            document.querySelectorAll('#countdown-display .text-blue-600').forEach(el => {
                                el.classList.remove('text-blue-600');
                                el.classList.add('text-orange-600');
                            });
                        } else if (days === 0) {
                            message = '<span class="text-yellow-600 font-semibold">📅 Due today</span>';
                        } else if (days === 1) {
                            message = '<span class="text-blue-600">📅 Due tomorrow</span>';
                        } else {
                            message =
                                `<span class="${colorClass}">Timer started since receipt on {{ $reviewer->received_at->format('M d, Y h:i A') }}</span>`;
                        }

                        document.getElementById('countdown-message').innerHTML = message;
                    }

                    // Update immediately
                    updateCountdown();

                    // Update every second
                    const countdownInterval = setInterval(updateCountdown, 1000);
                })();
            </script>
        @endpush
    @endif
@endsection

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

        @php
            // Prepare all steps including origin department
            $allSteps = [];

            // Step 1: Origin Department (Always first)
            $originDept = $transaction->originDepartment;
            $allSteps[] = [
                'department_name' => $originDept->name ?? 'Unknown',
                'department_id' => $originDept->id ?? null,
                'status' => 'completed', // Origin is always completed
                'processing_time' => 0,
                'started_at' => $transaction->created_at,
                'completed_at' => $transaction->submitted_at ?? $transaction->created_at,
                'is_origin' => true,
            ];

            // Add workflow steps (starting from step 2)
            if (isset($workflowProgress['steps']) && count($workflowProgress['steps']) > 0) {
                foreach ($workflowProgress['steps'] as $step) {
                    $allSteps[] = array_merge($step, ['is_origin' => false]);
                }
            }
        @endphp

         {{-- Document Tracking --}}
        <x-card>
            <x-slot name="title">
                <div class="flex items-center justify-between">
                    <span>Document Tracking</span>
                    <button type="button"
                            onclick="window['overallProcessTimeModal'].showModal()"
                            class="inline-flex items-center px-3 py-1.5 border-2 border-green-600 text-green-600 text-sm font-medium rounded-lg hover:bg-green-50 transition-colors">
                        <i data-lucide="flag" class="w-4 h-4 mr-1.5"></i>
                    </button>
                </div>
            </x-slot>
            @include('transactions._document_tracking', ['transaction' => $transaction, 'workflowProgress' => $workflowProgress, 'allSteps' => $allSteps])
        </x-card>

        {{-- Overall Process Time Modal --}}
        <x-modal id="overallProcessTimeModal" title="Overall Process Time" size="lg">
            <div class="space-y-4">
                {{-- Overall Summary --}}
                <div class="bg-gradient-to-r from-blue-50 to-indigo-50 p-4 rounded-lg border-2 border-blue-200">
                    <h3 class="text-lg font-bold text-blue-900 mb-4 flex items-center gap-2">
                        <i data-lucide="flag" class="w-5 h-5"></i>
                        Transaction Processing Summary
                    </h3>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        @php
                            $overallStartTime = $transaction->created_at;
                            $overallEndTime = $transaction->completed_at ?? now();
                            $totalActualMinutes = $overallStartTime->diffInMinutes($overallEndTime);
                            $totalActualDays = (int) floor($totalActualMinutes / (24 * 60));
                            $totalActualHours = (int) floor(($totalActualMinutes % (24 * 60)) / 60);
                            $totalActualMins = (int) ($totalActualMinutes % 60);

                            // Calculate expected total time
                            $totalExpectedMinutes = 0;
                            foreach ($allSteps as $step) {
                                if (!($step['is_origin'] ?? false)) {
                                    $totalExpectedMinutes += $step['processing_time'] ?? 0;
                                }
                            }
                            $totalExpectedDays = (int) floor($totalExpectedMinutes / (24 * 60));
                            $totalExpectedHours = (int) floor(($totalExpectedMinutes % (24 * 60)) / 60);
                            $totalExpectedMins = (int) ($totalExpectedMinutes % 60);

                            // Determine status
                            $isOnTime = $totalActualMinutes <= $totalExpectedMinutes;
                            $statusColor = $isOnTime ? 'green' : 'red';
                        @endphp

                        <div class="bg-white p-3 rounded-lg border border-blue-200">
                            <div class="text-xs font-semibold text-gray-500 mb-1">EXPECTED TIME</div>
                            <div class="text-lg font-bold text-blue-600">
                                @if($totalExpectedDays > 0)
                                    {{ $totalExpectedDays }}d {{ $totalExpectedHours }}h {{ $totalExpectedMins }}m
                                @elseif($totalExpectedHours > 0)
                                    {{ $totalExpectedHours }}h {{ $totalExpectedMins }}m
                                @else
                                    {{ $totalExpectedMins }}m
                                @endif
                            </div>
                        </div>

                        <div class="bg-white p-3 rounded-lg border border-{{ $statusColor }}-200">
                            <div class="text-xs font-semibold text-gray-500 mb-1">ACTUAL TIME</div>
                            <div class="text-lg font-bold text-{{ $statusColor }}-600">
                                @if($totalActualDays > 0)
                                    {{ $totalActualDays }}d {{ $totalActualHours }}h {{ $totalActualMins }}m
                                @elseif($totalActualHours > 0)
                                    {{ $totalActualHours }}h {{ $totalActualMins }}m
                                @else
                                    {{ $totalActualMins }}m
                                @endif
                            </div>
                        </div>

                        <div class="bg-white p-3 rounded-lg border border-{{ $statusColor }}-200">
                            <div class="text-xs font-semibold text-gray-500 mb-1">STATUS</div>
                            <div class="flex items-center gap-2">
                                @if($isOnTime)
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-bold bg-green-100 text-green-800">
                                        <i data-lucide="check-circle" class="w-4 h-4 mr-1"></i>
                                        On Time
                                    </span>
                                @else
                                    @php
                                        $delayMinutes = $totalActualMinutes - $totalExpectedMinutes;
                                        $delayDays = (int) floor($delayMinutes / (24 * 60));
                                        $delayHours = (int) floor(($delayMinutes % (24 * 60)) / 60);
                                        $delayMins = (int) ($delayMinutes % 60);
                                    @endphp
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-bold bg-red-100 text-red-800">
                                        <i data-lucide="alert-circle" class="w-4 h-4 mr-1"></i>
                                        Delayed
                                    </span>
                                    <span class="text-xs text-red-600 font-medium">
                                        +
                                        @if($delayDays > 0)
                                            {{ $delayDays }}d {{ $delayHours }}h
                                        @elseif($delayHours > 0)
                                            {{ $delayHours }}h {{ $delayMins }}m
                                        @else
                                            {{ $delayMins }}m
                                        @endif
                                    </span>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="mt-3 pt-3 border-t border-blue-200 grid grid-cols-2 gap-3 text-xs">
                        <div>
                            <span class="text-gray-600">Started:</span>
                            <span class="font-semibold text-gray-900">{{ $overallStartTime->format('M d, Y h:i A') }}</span>
                        </div>
                        <div>
                            <span class="text-gray-600">{{ $transaction->completed_at ? 'Completed:' : 'Current Time:' }}</span>
                            <span class="font-semibold text-gray-900">{{ $overallEndTime->format('M d, Y h:i A') }}</span>
                        </div>
                    </div>
                </div>

                {{-- Department Processing Times --}}
                <div>
                    <h3 class="text-base font-bold text-gray-900 mb-3 flex items-center gap-2">
                        <i data-lucide="layers" class="w-4 h-4"></i>
                        Department Processing Details
                    </h3>

                    <div class="space-y-3">
                        @foreach($allSteps as $index => $step)
                            @php
                                $stepNumber = $index + 1;
                                $isOrigin = $step['is_origin'] ?? false;
                                $isCompleted = $step['status'] === 'completed';
                                $isCurrent = $step['status'] === 'current';

                                if ($isOrigin) {
                                    continue; // Skip origin department in this list
                                }

                                $expectedMinutes = $step['processing_time'] ?? 0;
                                $expectedDays = (int) floor($expectedMinutes / (24 * 60));
                                $expectedHours = (int) floor(($expectedMinutes % (24 * 60)) / 60);
                                $expectedMins = (int) ($expectedMinutes % 60);

                                // Calculate actual time
                                $actualMinutes = 0;
                                $actualDisplay = 'Not Started';
                                $stepStatusColor = 'gray';

                                if (isset($step['started_at'])) {
                                    $stepStart = \Carbon\Carbon::parse($step['started_at']);
                                    $stepEnd = isset($step['completed_at'])
                                        ? \Carbon\Carbon::parse($step['completed_at'])
                                        : now();

                                    $actualMinutes = $stepStart->diffInMinutes($stepEnd);
                                    $actualDays = (int) floor($actualMinutes / (24 * 60));
                                    $actualHours = (int) floor(($actualMinutes % (24 * 60)) / 60);
                                    $actualMins = (int) ($actualMinutes % 60);

                                    if ($actualDays > 0) {
                                        $actualDisplay = "{$actualDays}d {$actualHours}h {$actualMins}m";
                                    } elseif ($actualHours > 0) {
                                        $actualDisplay = "{$actualHours}h {$actualMins}m";
                                    } else {
                                        $actualDisplay = "{$actualMins}m";
                                    }

                                    // Determine color
                                    if ($isCompleted) {
                                        $stepStatusColor = $actualMinutes <= $expectedMinutes ? 'green' : 'red';
                                    } else {
                                        $stepStatusColor = $actualMinutes <= $expectedMinutes ? 'blue' : 'orange';
                                    }
                                }
                            @endphp

                            <div class="bg-gray-50 p-3 rounded-lg border-2 border-{{ $stepStatusColor }}-200 hover:shadow-md transition-shadow">
                                <div class="flex items-start justify-between mb-2">
                                    <div class="flex items-center gap-3">
                                        <div class="w-10 h-10 rounded-full bg-{{ $stepStatusColor }}-100 border-2 border-{{ $stepStatusColor }}-300 flex items-center justify-center font-bold text-{{ $stepStatusColor }}-700">
                                            {{ $stepNumber }}
                                        </div>
                                        <div>
                                            <div class="font-bold text-gray-900">{{ $step['department_name'] ?? 'Unknown' }}</div>
                                            <div class="text-xs text-gray-500">
                                                @if($isCompleted)
                                                    <span class="text-green-600">✓ Completed</span>
                                                @elseif($isCurrent)
                                                    <span class="text-blue-600">● In Progress</span>
                                                @else
                                                    <span class="text-gray-400">○ Pending</span>
                                                @endif
                                            </div>
                                        </div>
                                    </div>

                                    @if(isset($step['started_at']) && $actualMinutes > $expectedMinutes)
                                        @php
                                            $stepDelayMinutes = $actualMinutes - $expectedMinutes;
                                            $stepDelayDays = (int) floor($stepDelayMinutes / (24 * 60));
                                            $stepDelayHours = (int) floor(($stepDelayMinutes % (24 * 60)) / 60);
                                            $stepDelayMins = (int) ($stepDelayMinutes % 60);
                                        @endphp
                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-bold bg-red-100 text-red-700">
                                            <i data-lucide="alert-triangle" class="w-3 h-3 mr-1"></i>
                                            +
                                            @if($stepDelayDays > 0)
                                                {{ $stepDelayDays }}d {{ $stepDelayHours }}h
                                            @elseif($stepDelayHours > 0)
                                                {{ $stepDelayHours }}h {{ $stepDelayMins }}m
                                            @else
                                                {{ $stepDelayMins }}m
                                            @endif
                                        </span>
                                    @endif
                                </div>

                                <div class="grid grid-cols-2 gap-3 text-sm">
                                    <div class="bg-white p-2 rounded border border-gray-200">
                                        <div class="text-xs text-gray-500 mb-1">Process Time</div>
                                        <div class="font-bold text-blue-600">
                                            @if($expectedDays > 0)
                                                {{ $expectedDays }}d {{ $expectedHours }}h {{ $expectedMins }}m
                                            @elseif($expectedHours > 0)
                                                {{ $expectedHours }}h {{ $expectedMins }}m
                                            @else
                                                {{ $expectedMins }}m
                                            @endif
                                        </div>
                                    </div>

                                    <div class="bg-white p-2 rounded border border-{{ $stepStatusColor }}-200">
                                        <div class="text-xs text-gray-500 mb-1">Actual Duration</div>
                                        <div class="font-bold text-{{ $stepStatusColor }}-600">
                                            {{ $actualDisplay }}
                                        </div>
                                    </div>
                                </div>

                                @if(isset($step['started_at']))
                                    <div class="mt-3 pt-3 border-t border-gray-200 grid grid-cols-2 gap-2 text-xs text-gray-600">
                                        <div>
                                            <i data-lucide="play-circle" class="w-3 h-3 inline mr-1"></i>
                                            Started: {{ \Carbon\Carbon::parse($step['started_at'])->format('M d, h:i A') }}
                                        </div>
                                        @if(isset($step['completed_at']))
                                            <div>
                                                <i data-lucide="check-circle" class="w-3 h-3 inline mr-1"></i>
                                                Completed: {{ \Carbon\Carbon::parse($step['completed_at'])->format('M d, h:i A') }}
                                            </div>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <x-slot name="actions">
                <button type="button"
                        onclick="window['overallProcessTimeModal'].close()"
                        class="px-5 py-2.5 bg-gray-600 text-white rounded-lg hover:bg-gray-700 transition-colors font-medium">
                    Close
                </button>
            </x-slot>
        </x-modal>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            {{-- Main Content --}}
            <div class="lg:col-span-2 space-y-6">
                {{-- Transaction Info --}}
                <x-card title="Transaction Information">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        {{-- Primary Information --}}
                        <div>
                            <dt class="text-sm text-gray-500">Transaction Code</dt>
                            <dd class="font-mono font-bold text-primary">
                                {{ is_array($transaction->transaction_code) ? implode(', ', $transaction->transaction_code) : $transaction->transaction_code }}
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
                         <div class="md:col-span-2">
                            <dt class="text-sm text-gray-500">TS# (Workflow ID)</dt>
                            <dd class="font-mono font-bold text-primary text-lg">
                                {{ $transaction->workflow_id ?? 'N/A' }}
                            </dd>
                        </div>

                        {{-- Classification --}}
                        <div>
                            <dt class="text-sm text-gray-500">Classification</dt>
                            <dd>
                                @if($transaction->workflow && $transaction->workflow->classification)
                                    @php
                                        $classification = $transaction->workflow->classification;
                                        $classColor = match($classification) {
                                            'simple' => 'bg-green-100 text-green-800 border-green-300',
                                            'complex' => 'bg-yellow-100 text-yellow-800 border-yellow-300',
                                            'highly_technical' => 'bg-red-100 text-red-800 border-red-300',
                                            default => 'bg-gray-100 text-gray-800 border-gray-300',
                                        };
                                    @endphp
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold border-2 {{ $classColor }}">
                                        <i data-lucide="layers" class="w-3 h-3 mr-1"></i>
                                        {{ $classificationLabels[$classification] ?? ucfirst($classification) }}
                                    </span>
                                @else
                                    <span class="text-gray-400">N/A</span>
                                @endif
                            </dd>
                        </div>

                        {{-- Time Calculation Method --}}
                        <div>
                            <dt class="text-sm text-gray-500">Time Calculation Method</dt>
                            <dd>
                                @if($transaction->workflow && $transaction->workflow->time_calculation_method)
                                    @php
                                        $timeMethod = $transaction->workflow->time_calculation_method;
                                        $timeColor = match($timeMethod) {
                                            'business_days' => 'bg-blue-100 text-blue-800 border-blue-300',
                                            'calendar_days' => 'bg-purple-100 text-purple-800 border-purple-300',
                                            'working_hours' => 'bg-indigo-100 text-indigo-800 border-indigo-300',
                                            default => 'bg-gray-100 text-gray-800 border-gray-300',
                                        };
                                    @endphp
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold border-2 {{ $timeColor }}">
                                        <i data-lucide="clock" class="w-3 h-3 mr-1"></i>
                                        {{ $timeCalculationLabels[$timeMethod] ?? ucwords(str_replace('_', ' ', $timeMethod)) }}
                                    </span>
                                @else
                                    <span class="text-gray-400">N/A</span>
                                @endif
                            </dd>
                        </div>

                        {{-- Step Skipping --}}
                        @if($transaction->workflow && $transaction->workflow->allow_step_skipping)
                            <div class="md:col-span-2">
                                <dt class="text-sm text-gray-500">Step Skipping</dt>
                                <dd>
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-orange-100 text-orange-800 border-2 border-orange-300">
                                        <i data-lucide="skip-forward" class="w-3 h-3 mr-1"></i>
                                        Step Skipping Allowed
                                    </span>
                                    @if($transaction->workflow->skip_reason)
                                        <span class="text-xs text-gray-600 ml-2">
                                            ({{ $transaction->workflow->skip_reason }})
                                        </span>
                                    @endif
                                </dd>
                            </div>
                        @endif

                        {{-- Divider --}}
                        <div class="md:col-span-2 border-t border-gray-200 my-2"></div>


                        <div>
                            <dt class="text-sm text-gray-500">Status</dt>
                            <dd>
                                <x-status-badge :status="$transaction->transaction_status" :labels="[
                                    'draft' => 'Draft',
                                    'in_progress' => 'In Progress',
                                    'completed' => 'Approved',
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
                            <dt class="text-sm text-gray-500">Overall Processing Status</dt>
                            <dd>
                                @if($transaction->overall_processing_status)
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold {{ $transaction->getProcessingStatusBadgeClass() }}">
                                        <i data-lucide="{{ $transaction->isOnTime() ? 'check-circle' : 'alert-triangle' }}" class="w-3 h-3 mr-1"></i>
                                        {{ $transaction->getProcessingStatusLabel() }}
                                    </span>
                                    @if($transaction->total_processing_minutes > 0)
                                        <div class="text-xs text-gray-500 mt-1">
                                            Total: {{ $transaction->getFormattedProcessingTime() }}
                                            @if($transaction->steps_overdue > 0)
                                                <span class="text-red-600 font-medium">({{ $transaction->steps_overdue }} {{ Str::plural('step', $transaction->steps_overdue) }} overdue)</span>
                                            @endif
                                        </div>
                                    @endif
                                @else
                                    <span class="text-gray-400">Not started</span>
                                @endif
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

                        @php
                            // Prepare current step info for processing status timer
                            $currentStepInfo = null;
                            if ($transaction->transaction_status === 'in_progress' && isset($workflowProgress['steps'])) {
                                foreach ($workflowProgress['steps'] as $step) {
                                    // Find current step (regardless if started or not)
                                    if ($step['status'] === 'current') {
                                        $processingMinutes = $step['processing_time'] ?? 0;

                                        // Only set step_start if processing has actually started
                                        $stepStart = isset($step['started_at']) && $step['started_at']
                                            ? \Carbon\Carbon::parse($step['started_at'])
                                            : null;
                                        $stepEnd = $stepStart ? $stepStart->copy()->addMinutes($processingMinutes) : null;

                                        $currentStepInfo = [
                                            'department' => $step['department_name'] ?? 'Current Department',
                                            'step_start' => $stepStart,
                                            'step_end' => $stepEnd,
                                            'processing_minutes' => $processingMinutes,
                                            'status' => 'on_time',
                                            'has_started' => isset($step['started_at']) && $step['started_at'],
                                            'received_status' => $step['received_status'] ?? 'pending'
                                        ];
                                        break;
                                    }
                                }
                            }
                        @endphp

                        @if($currentStepInfo)
                            <div class="md:col-span-2 mt-2">
                                <dt class="text-sm text-gray-500 mb-2">Current Step Processing Time</dt>
                                <dd>
                                    @include('transactions.partials._processing_status', [
                                        'transaction' => $transaction,
                                        'currentStepInfo' => $currentStepInfo
                                    ])
                                </dd>
                            </div>
                        @endif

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
            </div>

            {{-- Sidebar --}}
            <div class="space-y-6">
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

                    {{-- Processing Time Information --}}
                    @if ($approval->actual_processing_minutes)
                        <div class="space-y-2">
                            <div class="text-xs text-gray-500 font-semibold">PROCESSING TIME</div>
                            <div class="p-3 bg-white rounded-lg border border-green-100">
                                <div class="flex items-center justify-between mb-2">
                                    <span class="text-xs text-gray-600">Time Taken:</span>
                                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-bold {{ $approval->getProcessingTimeBadgeClass() }}">
                                        <i data-lucide="{{ $approval->processing_time_status === 'on_time' ? 'check-circle' : 'alert-triangle' }}" class="w-3 h-3 mr-1"></i>
                                        {{ $approval->getFormattedProcessingTime() }}
                                    </span>
                                </div>
                                @if ($approval->expected_processing_minutes)
                                    <div class="text-xs text-gray-500 mb-1">
                                        Expected: {{ floor($approval->expected_processing_minutes / 60) }}h {{ $approval->expected_processing_minutes % 60 }}m
                                    </div>
                                @endif
                                @if ($approval->total_paused_minutes > 0)
                                    <div class="text-xs text-yellow-600 flex items-center gap-1 mt-2 pt-2 border-t border-green-100">
                                        <i data-lucide="pause-circle" class="w-3 h-3"></i>
                                        <span>Paused: {{ floor($approval->total_paused_minutes / 60) }}h {{ $approval->total_paused_minutes % 60 }}m</span>
                                        <span class="text-gray-500">({{ $approval->pause_count }} {{ Str::plural('time', $approval->pause_count) }})</span>
                                    </div>
                                    @if ($approval->getEffectiveProcessingMinutes())
                                        <div class="text-xs text-gray-500 mt-1">
                                            Effective time: {{ floor($approval->getEffectiveProcessingMinutes() / 60) }}h {{ $approval->getEffectiveProcessingMinutes() % 60 }}m
                                        </div>
                                    @endif
                                @endif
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

                    {{-- Processing Time Information --}}
                    @if ($rejection->actual_processing_minutes)
                        <div class="space-y-2">
                            <div class="text-xs text-gray-500 font-semibold">PROCESSING TIME</div>
                            <div class="p-3 bg-white rounded-lg border border-red-100">
                                <div class="flex items-center justify-between mb-2">
                                    <span class="text-xs text-gray-600">Time Taken:</span>
                                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-bold {{ $rejection->getProcessingTimeBadgeClass() }}">
                                        <i data-lucide="{{ $rejection->processing_time_status === 'on_time' ? 'check-circle' : 'alert-triangle' }}" class="w-3 h-3 mr-1"></i>
                                        {{ $rejection->getFormattedProcessingTime() }}
                                    </span>
                                </div>
                                @if ($rejection->expected_processing_minutes)
                                    <div class="text-xs text-gray-500">
                                        Expected: {{ floor($rejection->expected_processing_minutes / 60) }}h {{ $rejection->expected_processing_minutes % 60 }}m
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endif

                                    {{-- Rejection Reason --}}
                                    @if ($rejection->rejection_reason)
                                        <div class="space-y-2">
                                            @if ($rejection->rejection_reason_category)
                                                <div class="text-xs text-gray-500 font-semibold">REJECTION CATEGORY</div>
                                                <div class="mb-2">
                                                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-bold bg-red-100 text-red-800">
                                                        <i data-lucide="tag" class="w-3 h-3 mr-1"></i>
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
@endsection


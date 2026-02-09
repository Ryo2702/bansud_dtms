{{-- Step Detail Modal Partial --}}
<x-modal :id="$modalId" :title="($isOrigin ? 'Origin Department: ' : 'Step ' . $stepNumber . ': ') . ($step['department_name'] ?? 'Unknown')" size="lg">
    <div class="space-y-4">
        {{-- Status Badge --}}
        <div class="flex items-center justify-between pb-3 border-b">
            <div>
                @if ($isOrigin)
                    <span class="inline-flex items-center px-3 py-1.5 rounded-lg text-sm font-semibold bg-purple-100 text-purple-800 border-2 border-purple-300">
                        <i data-lucide="home" class="w-4 h-4 mr-2"></i>
                        Origin Department
                    </span>
                @elseif($isSkipped ?? false)
                    <span class="inline-flex items-center px-3 py-1.5 rounded-lg text-sm font-semibold bg-yellow-100 text-yellow-800 border-2 border-yellow-300">
                        <i data-lucide="fast-forward" class="w-4 h-4 mr-2"></i>
                        Skipped
                    </span>
                @elseif($isCompleted)
                    <span class="inline-flex items-center px-3 py-1.5 rounded-lg text-sm font-semibold bg-green-100 text-green-800 border-2 border-green-300">
                        <i data-lucide="check-circle" class="w-4 h-4 mr-2"></i>
                        Completed
                    </span>
                @elseif($isCurrent)
                    <span class="inline-flex items-center px-3 py-1.5 rounded-lg text-sm font-semibold bg-blue-100 text-blue-800 border-2 border-blue-300 animate-pulse">
                        <i data-lucide="clock" class="w-4 h-4 mr-2"></i>
                        In Progress
                    </span>
                @elseif($isReturned)
                    <span class="inline-flex items-center px-3 py-1.5 rounded-lg text-sm font-semibold bg-red-100 text-red-800 border-2 border-red-300">
                        <i data-lucide="x-circle" class="w-4 h-4 mr-2"></i>
                        Returned
                    </span>
                @else
                    <span class="inline-flex items-center px-3 py-1.5 rounded-lg text-sm font-semibold bg-gray-100 text-gray-800 border-2 border-gray-300">
                        <i data-lucide="circle" class="w-4 h-4 mr-2"></i>
                        Pending
                    </span>
                @endif
            </div>

            {{-- Time Status Flag --}}
            @if (!$isOrigin && ($isCurrent || $isCompleted))
                <div>
                    @if ($timeStatus === 'on-time')
                        <span class="inline-flex items-center px-2 py-1 rounded text-xs font-semibold bg-green-100 text-green-800">
                            <i data-lucide="check-circle" class="w-3 h-3 mr-1"></i>
                            On Time
                        </span>
                    @elseif($timeStatus === 'beyond-process')
                        <span class="inline-flex items-center px-2 py-1 rounded text-xs font-semibold bg-orange-100 text-orange-800">
                            <i data-lucide="clock" class="w-3 h-3 mr-1"></i>
                            Beyond Process Time
                        </span>
                    @elseif($timeStatus === 'overdue')
                        <span class="inline-flex items-center px-2 py-1 rounded text-xs font-semibold bg-red-100 text-red-800">
                            <i data-lucide="alert-circle" class="w-3 h-3 mr-1"></i>
                            Overdue
                        </span>
                    @endif
                </div>
            @endif
        </div>

        {{-- Department Info --}}
        <div class="bg-gradient-to-r {{ $isOrigin ? 'from-purple-50 to-purple-100' : 'from-gray-50 to-gray-100' }} p-4 rounded-lg border-2 {{ $isOrigin ? 'border-purple-200' : $borderColor }}">
            <h4 class="font-semibold text-gray-900 mb-3">Department Information</h4>
            <dl class="grid grid-cols-2 gap-3 text-sm">
                <div>
                    <dt class="text-gray-600 text-xs">Department</dt>
                    <dd class="font-semibold text-gray-900">{{ $step['department_name'] ?? 'Unknown' }}</dd>
                </div>
                @if (!$isOrigin && isset($step['action']))
                    <div>
                        <dt class="text-gray-600 text-xs">Action Required</dt>
                        <dd class="font-medium text-gray-800">{{ $step['action'] }}</dd>
                    </div>
                @endif
                @if (!$isOrigin && isset($step['expected_processing_minutes']))
                    <div>
                        <dt class="text-gray-600 text-xs">Expected Processing Time</dt>
                        <dd class="font-semibold text-blue-600">{{ \App\Services\TimeCalculationService::formatMinutes($step['expected_processing_minutes']) }}</dd>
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
                            {{ $step['received_by'] }}
                        </dd>
                    </div>
                @endif
            </dl>
        </div>

        @if (!$isOrigin)
            {{-- Processing Time Details --}}
            @if ($isCompleted || $isCurrent)
                <div class="bg-gradient-to-r {{ $timeStatus === 'on-time' ? 'from-green-50 to-green-100 border-green-200' : ($timeStatus === 'beyond-process' ? 'from-orange-50 to-orange-100 border-orange-200' : 'from-red-50 to-red-100 border-red-200') }} p-4 rounded-lg border-2">
                    <h4 class="font-semibold text-gray-900 mb-3 flex items-center gap-2">
                        <i data-lucide="timer" class="w-4 h-4"></i>
                        Processing Time Tracking
                    </h4>
                    @if (isset($step['started_at']))
                        @php
                            $stepStartTime = \Carbon\Carbon::parse($step['started_at']);
                            $processingMinutes = $step['expected_processing_time'] ?? 0;
                            $expectedEndTime = $stepStartTime->copy()->addMinutes($processingMinutes);
                            $actualEndTime = $isCompleted && isset($step['completed_at'])
                                ? \Carbon\Carbon::parse($step['completed_at'])
                                : now();
                            $actualDuration = (int) $stepStartTime->diffInMinutes($actualEndTime);
                        @endphp
                        <div class="grid grid-cols-2 gap-3 text-sm">
                            <div>
                                <dt class="text-gray-600 text-xs">Process Time</dt>
                                <dd class="font-semibold text-gray-900">{{ $processingMinutes }} minutes</dd>
                            </div>
                            <div>
                                <dt class="text-gray-600 text-xs">Actual Duration</dt>
                                <dd class="font-semibold {{ $actualDuration > $processingMinutes ? 'text-red-600' : 'text-green-600' }}">
                                    {{ $actualDuration }} minutes
                                </dd>
                            </div>
                            <div>
                                <dt class="text-gray-600 text-xs">Expected Completion</dt>
                                <dd class="font-medium text-gray-800">{{ $expectedEndTime->format('M d, Y h:i A') }}</dd>
                            </div>
                            <div>
                                <dt class="text-gray-600 text-xs">{{ $isCompleted ? 'Actual Completion' : 'Current Time' }}</dt>
                                <dd class="font-medium text-gray-800">{{ $actualEndTime->format('M d, Y h:i A') }}</dd>
                            </div>
                            @if ($actualDuration > $processingMinutes)
                                <div class="col-span-2">
                                    <dt class="text-gray-600 text-xs">Time Overrun</dt>
                                    <dd class="font-semibold text-red-600">
                                        {{ $actualDuration - $processingMinutes }} minutes over expected time
                                    </dd>
                                </div>
                            @endif
                        </div>
                    @endif
                </div>
            @endif
        @endif

        {{-- Staff & Requester Info --}}
        <div class="bg-gradient-to-r from-purple-50 to-pink-50 p-4 rounded-lg border border-purple-200">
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
                        @elseif ($reviewer->transaction->requester)
                            {{ $reviewer->transaction->requester->name }}
                        @else
                            {{ $reviewer->transaction->creator->full_name ?? 'N/A' }}
                        @endif
                    </dd>
                </div>
                @if ($reviewer->transaction->creator && (($reviewer->transaction->requested_by_staff_id && $reviewer->transaction->creator->id != $reviewer->transaction->requestedByStaff?->user_id) || ($reviewer->transaction->requested_by && $reviewer->transaction->creator->id != $reviewer->transaction->requested_by)))
                    <div>
                        <dt class="text-gray-600 text-xs">Created By</dt>
                        <dd class="font-medium text-blue-600">
                            {{ $reviewer->transaction->creator->name }}
                        </dd>
                    </div>
                @endif
                <div>
                    <dt class="text-gray-600 text-xs">Document Tracking Number</dt>
                    <dd class="font-mono font-semibold text-primary">{{ $reviewer->transaction->transaction_code }}</dd>
                </div>
                <div>
                    <dt class="text-gray-600 text-xs">TS# (Workflow ID)</dt>
                    <dd class="font-mono font-semibold text-gray-900">{{ $reviewer->transaction->workflow_id ?? 'N/A' }}</dd>
                </div>
            </dl>
        </div>

        {{-- Additional Details --}}
        @if (!$isOrigin && ($isReturned || isset($step['remarks']) || $stepRejection))
            <div class="bg-yellow-50 p-4 rounded-lg border border-yellow-200">
                <h4 class="font-semibold text-gray-900 mb-2">Additional Information</h4>

                {{-- Return Details for Return to Previous Step --}}
                @if ($isReturned && isset($step['return_type']) && $step['return_type'] === 'return_to_previous')
                    <div class="mb-3 p-3 bg-red-100 border border-red-300 rounded">
                        <p class="text-sm text-red-800 font-semibold mb-1 flex items-center gap-2">
                            <i data-lucide="arrow-left-circle" class="w-4 h-4"></i>
                            Returned to Previous Step
                        </p>
                        @if (isset($step['remarks']))
                            <p class="text-sm text-red-700 mb-2"><strong>Reason:</strong> {{ $step['remarks'] }}</p>
                        @endif
                        @if (isset($step['return_category']))
                            <p class="text-xs text-red-600"><strong>Category:</strong> {{ $step['return_category'] }}</p>
                        @endif
                        @if (isset($step['reviewer_name']) && isset($step['completed_at']))
                            <p class="text-xs text-red-600 mt-1">
                                Returned by {{ $step['reviewer_name'] }} on {{ \Carbon\Carbon::parse($step['completed_at'])->format('M d, Y h:i A') }}
                            </p>
                        @endif
                    </div>
                @endif

                @if (isset($step['remarks']) && !$isReturned)
                    <p class="text-sm text-gray-700 mb-2"><strong>Remarks:</strong> {{ $step['remarks'] }}</p>
                @endif

                @if ($stepRejection)
                    <div class="mt-2 p-3 bg-red-100 border border-red-300 rounded">
                        <p class="text-sm text-red-800 font-semibold mb-1">Rejection Details:</p>
                        <p class="text-sm text-red-700">{{ $stepRejection->rejection_reason ?? 'No reason provided' }}</p>
                        <p class="text-xs text-red-600 mt-1">
                            Rejected by {{ $stepRejection->reviewer->name ?? 'N/A' }} on {{ $stepRejection->reviewed_at ? $stepRejection->reviewed_at->format('M d, Y h:i A') : 'N/A' }}
                        </p>
                    </div>
                @endif
            </div>
        @endif
    </div>

    <x-slot name="actions">
        <button type="button" class="btn btn-outline" onclick="window['{{ $modalId }}'].close()">
            Close
        </button>
    </x-slot>
</x-modal>

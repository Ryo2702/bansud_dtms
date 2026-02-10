{{-- Document Tracking Partial --}}
@if (count($allSteps) > 0)
    {{-- Show cancellation alert if transaction is cancelled --}}
    @if ($transaction->transaction_status === 'cancelled')
        @php
            $cancellationLog = \App\Models\TransactionLog::where('transaction_id', $transaction->id)
                ->where('action', 'cancel')
                ->with('actionBy')
                ->latest('created_at')
                ->first();
        @endphp

        @if ($cancellationLog)
            <div class="mb-6 p-4 bg-gray-50 border-l-4 border-gray-500 rounded-lg shadow-sm">
                <div class="flex items-start gap-3">
                    <i data-lucide="x-circle" class="w-6 h-6 text-gray-600 flex-shrink-0 mt-0.5"></i>
                    <div class="flex-1">
                        <h4 class="font-semibold text-gray-800 mb-2 flex items-center gap-2">
                            <span>Transaction Cancelled</span>
                            <span class="inline-flex items-center px-2 py-1 text-xs font-semibold text-gray-800 bg-gray-200 rounded-full">
                                Inactive
                            </span>
                        </h4>
                        @if ($cancellationLog->remarks)
                            <div class="bg-white p-3 rounded border border-gray-300 text-gray-900 text-sm mb-2">
                                <strong class="text-gray-700">Reason:</strong> {{ $cancellationLog->remarks }}
                            </div>
                        @endif
                        <div class="text-xs text-gray-600">
                            <strong>Cancelled by:</strong> {{ $cancellationLog->actionBy->name ?? 'Unknown' }}
                            ({{ $cancellationLog->actionBy->department->name ?? 'Unknown Department' }})
                            @if ($cancellationLog->created_at)
                                • {{ $cancellationLog->created_at->format('M d, Y h:i A') }}
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        @endif
    @endif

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
            <div class="mb-6 p-4 bg-red-50 border-l-4 border-red-500 rounded-lg shadow-sm">
                <div class="flex items-start gap-3">
                    <i data-lucide="alert-circle" class="w-6 h-6 text-red-600 flex-shrink-0 mt-0.5"></i>
                    <div class="flex-1">
                        @php
                            $rejectionStepNumber = 1; // Default to origin
                            foreach ($allSteps as $stepIdx => $s) {
                                if (isset($s['department_id']) && $s['department_id'] == $lastRejectedReviewer->department_id) {
                                    $rejectionStepNumber = $stepIdx + 1;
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

    <div class="overflow-x-auto w-full py-6">
        <div class="flex flex-row items-center gap-0 min-w-max lg:min-w-0">
        @foreach ($allSteps as $index => $step)
            @php
                $isOrigin = $step['is_origin'] ?? false;
                $isCompleted = $step['status'] === 'completed';
                $isCurrent = $step['status'] === 'current';
                $isReturned = $step['status'] === 'returned';
                $isSkipped = $step['status'] === 'skipped';

                // Check if this step has a rejection from current iteration
                $stepRejection = null;
                if (isset($step['department_id']) && !$isOrigin) {
                    $stepRejection = $transaction->reviewers()
                        ->where('department_id', $step['department_id'])
                        ->where('status', 're_submit')
                        ->where('iteration_number', $transaction->revision_number ?: 1)
                        ->latest('reviewed_at')
                        ->first();
                }

                // Calculate time status for color coding
                // Green: On-time (before or at deadline)
                // Red: Overdue (past deadline / beyond process time)
                // Gray: Pending (not started yet)
                $timeStatus = 'pending'; // gray - default for pending steps
                $processingMinutes = $step['expected_processing_time'] ?? 0;
                $actualProcessingMinutes = 0;
                $totalProcessTime = 0;

                if (!$isOrigin && $processingMinutes > 0) {
                    if ($isCompleted && isset($step['completed_at']) && isset($step['started_at'])) {
                        // Step is completed/approved - calculate actual time taken
                        $stepStart = \Carbon\Carbon::parse($step['started_at']);
                        $stepDeadline = $stepStart->copy()->addMinutes($processingMinutes);
                        $completedAt = \Carbon\Carbon::parse($step['completed_at']);

                        // Calculate actual processing time (in minutes)
                        $actualProcessingMinutes = $stepStart->diffInMinutes($completedAt);
                        $totalProcessTime = $processingMinutes; // Expected processing time

                        // Red if beyond process time, Green if on time
                        if ($completedAt->lte($stepDeadline)) {
                            $timeStatus = 'on-time'; // green - completed before/on deadline
                        } else {
                            $timeStatus = 'overdue'; // red - beyond process time
                        }
                    } elseif ($isCurrent && isset($step['started_at'])) {
                        // Step is still in progress (not approved yet)
                        $stepStart = \Carbon\Carbon::parse($step['started_at']);
                        $stepDeadline = $stepStart->copy()->addMinutes($processingMinutes);
                        $now = now();

                        // Calculate actual time elapsed so far
                        $actualProcessingMinutes = $stepStart->diffInMinutes($now);
                        $totalProcessTime = $processingMinutes; // Expected processing time

                        // Red if beyond process time, Green if still on time
                        if ($now->lte($stepDeadline)) {
                            $timeStatus = 'on-time'; // green - still before/on deadline
                        } else {
                            $timeStatus = 'overdue'; // red - beyond process time
                        }
                    } elseif ($isCurrent && !isset($step['started_at'])) {
                        // Current but not started yet (not received)
                        $timeStatus = 'pending';
                    }
                }

                // Border color based on time status (Red if beyond process time, Green if on time)
                $borderColor = match($timeStatus) {
                    'on-time' => 'border-green-600',
                    'overdue' => 'border-red-600',
                    default => 'border-gray-300'
                };

                // Status flag color (Red if beyond process time, Green if on time)
                $flagColor = match($timeStatus) {
                    'on-time' => 'bg-green-600',
                    'overdue' => 'bg-red-600',
                    default => 'bg-gray-400'
                };

                $stepNumber = $index + 1;
                $modalId = 'step-modal-' . $stepNumber;
            @endphp

            {{-- Step Item --}}
            <div class="flex items-center {{ $index < count($allSteps) - 1 ? 'flex-1' : '' }}">
                <div class="flex flex-col items-center min-w-[180px] cursor-pointer group" onclick="window['{{ $modalId }}'].showModal()">
                    {{-- Status Flag --}}
                    @if($isOrigin)
                        <div class="w-3 h-3 bg-purple-500 rounded-full mb-1 shadow-sm"></div>
                    @elseif($isCompleted || $isCurrent)
                        <div class="w-3 h-3 {{ $flagColor }} rounded-full mb-1 shadow-sm {{ $isCurrent ? 'animate-pulse' : '' }}"></div>
                    @else
                        {{-- Pending step - show gray flag --}}
                        <div class="w-3 h-3 bg-gray-400 rounded-full mb-1 shadow-sm opacity-50"></div>
                    @endif

                    {{-- Step Circle with Border --}}
                    <div class="w-14 h-14 rounded-full flex items-center justify-center text-sm font-bold border-4 shadow-lg transition-all group-hover:scale-110 group-hover:shadow-xl
                        {{ $isOrigin ? 'bg-gradient-to-br from-purple-500 to-purple-600 text-white border-purple-300' : '' }}
                        {{ $isCompleted && !$isOrigin ? 'bg-gradient-to-br from-green-500 to-green-600 text-white ' . $borderColor : '' }}
                        {{ $isCurrent ? 'bg-gradient-to-br from-blue-500 to-blue-600 text-white animate-pulse ' . $borderColor : '' }}
                        {{ $isReturned ? 'bg-gradient-to-br from-red-500 to-red-600 text-white border-red-300' : '' }}
                        {{ $isSkipped ? 'bg-gradient-to-br from-yellow-500 to-yellow-600 text-white border-yellow-300' : '' }}
                        {{ !$isCompleted && !$isCurrent && !$isReturned && !$isSkipped && !$isOrigin ? 'bg-gray-200 text-gray-500 border-gray-300' : '' }}
                    ">
                        @if($isOrigin)
                            <i data-lucide="home" class="w-6 h-6"></i>
                        @elseif($isCompleted)
                            <i data-lucide="check" class="w-6 h-6"></i>
                        @elseif($isReturned)
                            <i data-lucide="x" class="w-6 h-6"></i>
                        @elseif($isSkipped)
                            <i data-lucide="fast-forward" class="w-6 h-6"></i>
                        @else
                            {{ $stepNumber }}
                        @endif
                    </div>

                    {{-- Step Label --}}
                    <div class="mt-3 px-4 py-2 rounded-xl text-center max-w-[180px] border-2 {{ $isOrigin ? 'border-purple-400 bg-gradient-to-br from-purple-50 to-purple-100' : $borderColor . ' bg-white' }} shadow-md transition-all group-hover:shadow-lg">
                        <div class="text-xs font-bold {{ $isOrigin ? 'text-purple-600' : 'text-gray-600' }} mb-1">
                            {{ $isOrigin ? 'ORIGIN' : 'STEP ' . $stepNumber }}
                        </div>
                        <div class="text-sm font-bold text-gray-900 break-words leading-tight">
                            {{ $step['department_name'] ?? 'Unknown' }}
                        </div>
                        @if($isOrigin)
                            <div class="text-xs text-purple-600 mt-1 font-medium flex items-center justify-center gap-1">
                                <i data-lucide="building-2" class="w-3 h-3"></i>
                                Originating Dept
                            </div>
                        @elseif($isSkipped)
                            <div class="text-xs text-yellow-600 mt-1 font-medium flex items-center justify-center gap-1">
                                <i data-lucide="fast-forward" class="w-3 h-3"></i>
                                Skipped
                            </div>
                            {{-- Show resubmission iteration if exists --}}
                            @if(!$isOrigin && isset($step['iteration_number']) && $step['iteration_number'] > 1)
                                <div class="text-xs text-cyan-600 mt-1 font-semibold flex items-center justify-center gap-1">
                                    <i data-lucide="repeat" class="w-3 h-3"></i>
                                    Resubmission #{{ $step['iteration_number'] - 1 }}
                                </div>
                            @endif
                        @elseif($isCompleted)
                            <div class="text-xs text-green-600 mt-1 font-medium flex items-center justify-center gap-1">
                                <i data-lucide="check-circle-2" class="w-3 h-3"></i>
                                Approved
                            </div>
                            {{-- Show resubmission iteration if exists --}}
                            @if(!$isOrigin && isset($step['iteration_number']) && $step['iteration_number'] > 1)
                                <div class="text-xs text-cyan-600 mt-1 font-semibold flex items-center justify-center gap-1">
                                    <i data-lucide="refresh-cw" class="w-3 h-3"></i>
                                    Resubmission #{{ $step['iteration_number'] }}
                                </div>
                            @endif
                        @elseif($isCurrent)
                            <div class="text-xs text-blue-600 mt-1 font-medium flex items-center justify-center gap-1">
                                <i data-lucide="clock" class="w-3 h-3"></i>
                                In Progress
                            </div>
                            {{-- Show resubmission iteration if exists --}}
                            @if(!$isOrigin && isset($step['iteration_number']) && $step['iteration_number'] > 1)
                                <div class="text-xs text-cyan-600 mt-1 font-semibold flex items-center justify-center gap-1">
                                    <i data-lucide="refresh-cw" class="w-3 h-3"></i>
                                    Resubmission #{{ $step['iteration_number'] }}
                                </div>
                            @endif
                        @elseif($isReturned)
                            <div class="text-xs text-red-600 mt-1 font-medium flex items-center justify-center gap-1">
                                <i data-lucide="corner-down-left" class="w-3 h-3"></i>
                                Returned
                            </div>
                            {{-- Show resubmission iteration if exists --}}
                            @if(!$isOrigin && isset($step['iteration_number']) && $step['iteration_number'] > 1)
                                <div class="text-xs text-cyan-600 mt-1 font-semibold flex items-center justify-center gap-1">
                                    <i data-lucide="repeat" class="w-3 h-3"></i>
                                    Resubmission #{{ $step['iteration_number'] - 1 }}
                                </div>
                            @endif
                        @else
                            <div class="text-xs text-gray-500 mt-1 flex items-center justify-center gap-1">
                                <i data-lucide="circle-dashed" class="w-3 h-3"></i>
                                Pending
                            </div>
                            {{-- Show resubmission iteration if exists --}}
                            @if(!$isOrigin && isset($step['iteration_number']) && $step['iteration_number'] > 1)
                                <div class="text-xs text-cyan-600 mt-1 font-semibold flex items-center justify-center gap-1">
                                    <i data-lucide="repeat" class="w-3 h-3"></i>
                                    Resubmission #{{ $step['iteration_number'] - 1 }}
                                </div>
                            @endif
                        @endif
                    </div>
                </div>

                {{-- Arrow Connector --}}
                @if ($index < count($allSteps) - 1)
                    <div class="flex flex-1 items-center justify-center px-3">
                        <div class="flex-1 h-1 rounded {{ $isCompleted || $isSkipped ? 'bg-gradient-to-r from-green-500 to-green-400' : 'bg-gray-300' }}"></div>
                        <i data-lucide="chevron-right" class="w-6 h-6 {{ $isCompleted || $isSkipped ? 'text-green-500' : 'text-gray-300' }} mx-1"></i>
                    </div>

                @endif
            </div>

            {{-- Step Detail Modal --}}
            <x-modal :id="$modalId" :title="($isOrigin ? 'Origin Department: ' : 'Step ' . $stepNumber . ': ') . ($step['department_name'] ?? 'Unknown')" size="lg">
                <div class="space-y-4">
                    {{-- Status Badge --}}
                    <div class="flex items-center justify-between pb-3 border-b">
                        <div>
                            @if($isOrigin)
                                <span class="inline-flex items-center px-4 py-2 rounded-full text-sm font-medium bg-purple-100 text-purple-800 border-2 border-purple-300">
                                    <i data-lucide="home" class="w-4 h-4 mr-2"></i>
                                    Origin Department
                                </span>
                            @elseif($isSkipped)
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-yellow-100 text-yellow-800">
                                    <i data-lucide="fast-forward" class="w-4 h-4 mr-1"></i>
                                    Skipped
                                </span>
                            @elseif($isCompleted)
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-green-100 text-green-800">
                                    <i data-lucide="check-circle" class="w-4 h-4 mr-1"></i>
                                    Approved
                                </span>
                            @elseif($isCurrent)
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-blue-100 text-blue-800">
                                    <i data-lucide="clock" class="w-4 h-4 mr-1"></i>
                                    In Progress
                                </span>
                            @elseif($isReturned)
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-red-100 text-red-800">
                                    <i data-lucide="alert-circle" class="w-4 h-4 mr-1"></i>
                                    Returned
                                </span>
                            @else
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-gray-100 text-gray-800">
                                    <i data-lucide="circle" class="w-4 h-4 mr-1"></i>
                                    Pending
                                </span>
                            @endif
                        </div>

                        {{-- Time Status Flag --}}
                        @if(!$isOrigin && ($isCurrent || $isCompleted) && $processingMinutes > 0)
                            <div class="flex items-center gap-2">
                                <span class="text-sm font-medium text-gray-600">Time Status:</span>
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold
                                    {{ $timeStatus === 'on-time' ? 'bg-green-100 text-green-800' : '' }}
                                    {{ $timeStatus === 'overdue' ? 'bg-red-100 text-red-800' : '' }}
                                ">
                                    <span class="w-2 h-2 {{ $flagColor }} rounded-full mr-1.5"></span>
                                    {{ ucfirst(str_replace('-', ' ', $timeStatus)) }}
                                </span>
                            </div>
                        @endif
                    </div>

                    {{-- Department Info --}}
                    <div class="bg-gradient-to-r {{ $isOrigin ? 'from-purple-50 to-purple-100' : 'from-gray-50 to-gray-100' }} p-4 rounded-lg border-2 {{ $isOrigin ? 'border-purple-200' : $borderColor }}">
                        <h4 class="text-sm font-semibold {{ $isOrigin ? 'text-purple-700' : 'text-gray-700' }} mb-3 flex items-center gap-2">
                            <i data-lucide="building-2" class="w-4 h-4"></i>
                            Department Information
                        </h4>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <dt class="text-xs text-gray-500 mb-1">Department</dt>
                                <dd class="text-sm font-medium text-gray-900">{{ $step['department_name'] ?? 'Unknown' }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-gray-500 mb-1">Step Number</dt>
                                <dd class="text-sm font-medium text-gray-900">
                                    {{ $stepNumber }} of {{ count($allSteps) }}
                                    @if($isOrigin)
                                        <span class="text-xs text-purple-600">(Origin)</span>
                                    @endif
                                </dd>
                            </div>
                        </div>
                    </div>

                    @if(!$isOrigin)
                        {{-- Processing Time --}}
                        <div class="bg-blue-50 p-4 rounded-lg border border-blue-200">
                            <h4 class="text-sm font-semibold text-gray-700 mb-3 flex items-center gap-2">
                                <i data-lucide="timer" class="w-4 h-4 text-blue-600"></i>
                                Processing Time Metrics
                            </h4>
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <dt class="text-xs text-gray-500 mb-1">Expected Process Time</dt>
                                    <dd class="text-sm font-medium text-gray-900">
                                        @php
                                            $days = (int) floor($processingMinutes / (24 * 60));
                                            $hours = (int) floor(($processingMinutes % (24 * 60)) / 60);
                                            $mins = (int) ($processingMinutes % 60);
                                        @endphp
                                        @if($processingMinutes > 0)
                                            @if($days > 0)
                                                {{ $days }}d {{ $hours }}h {{ $mins }}m
                                            @elseif($hours > 0)
                                                {{ $hours }}h {{ $mins }}m
                                            @else
                                                {{ $mins }}m
                                            @endif
                                        @else
                                            Not set
                                        @endif
                                    </dd>
                                </div>
                                @if($actualProcessingMinutes > 0)
                                <div>
                                    <dt class="text-xs text-gray-500 mb-1">Actual Transaction Time</dt>
                                    <dd class="text-sm font-bold {{ $timeStatus === 'overdue' ? 'text-red-600' : 'text-green-600' }}">
                                        @php
                                            $actualDays = (int) floor($actualProcessingMinutes / (24 * 60));
                                            $actualHours = (int) floor(($actualProcessingMinutes % (24 * 60)) / 60);
                                            $actualMins = (int) ($actualProcessingMinutes % 60);
                                        @endphp
                                        @if($actualDays > 0)
                                            {{ $actualDays }}d {{ $actualHours }}h {{ $actualMins }}m
                                        @elseif($actualHours > 0)
                                            {{ $actualHours }}h {{ $actualMins }}m
                                        @else
                                            {{ $actualMins }}m
                                        @endif
                                        @if($isCompleted)
                                            <span class="text-xs ml-1">
                                                ({{ $timeStatus === 'overdue' ? 'Beyond Process Time' : 'On Time' }})
                                            </span>
                                        @endif
                                    </dd>
                                </div>
                                @endif
                                @if($isCurrent && isset($step['started_at']) && $processingMinutes > 0)
                                    <div>
                                        <dt class="text-xs text-gray-500 mb-1">Time Remaining</dt>
                                        <dd class="text-sm font-bold text-blue-900"
                                            id="step-timer-{{ $stepNumber }}"
                                            data-step-start="{{ \Carbon\Carbon::parse($step['started_at'])->toIso8601String() }}"
                                            data-processing-minutes="{{ $processingMinutes }}">
                                            Calculating...
                                        </dd>
                                    </div>
                                    <script>
                                        (function() {
                                            const timerElement = document.getElementById('step-timer-{{ $stepNumber }}');
                                            if (!timerElement) return;

                                            const stepStart = new Date(timerElement.dataset.stepStart);
                                            const processingMinutes = parseInt(timerElement.dataset.processingMinutes);
                                            const stepDeadline = new Date(stepStart.getTime() + (processingMinutes * 60 * 1000));
                                            const twentyFourHours = 24 * 60 * 60 * 1000;

                                            function updateTimer() {
                                                const now = new Date();
                                                const remaining = stepDeadline - now;

                                                if (remaining > 0) {
                                                    // On Time - Green
                                                    const totalMinutes = Math.floor(remaining / (1000 * 60));
                                                    const hours = Math.floor(totalMinutes / 60);
                                                    const minutes = totalMinutes % 60;
                                                    const seconds = Math.floor((remaining % (1000 * 60)) / 1000);

                                                    let timeString = '';
                                                    if (hours > 0) {
                                                        timeString = hours + 'h ' + minutes + 'm ' + seconds + 's';
                                                    } else if (minutes > 0) {
                                                        timeString = minutes + 'm ' + seconds + 's';
                                                    } else {
                                                        timeString = seconds + 's';
                                                    }
                                                    timerElement.className = 'text-sm font-bold text-green-600';
                                                    timerElement.textContent = timeString;

                                                } else {
                                                    // Overdue - Red (past deadline)
                                                    const overdueTime = Math.abs(remaining);
                                                    const days = Math.floor(overdueTime / (1000 * 60 * 60 * 24));
                                                    const hours = Math.floor((overdueTime % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
                                                    const minutes = Math.floor((overdueTime % (1000 * 60 * 60)) / (1000 * 60));

                                                    let overdueString = 'Overdue: ';
                                                    if (days > 0) {
                                                        overdueString += days + 'd ' + hours + 'h';
                                                    } else if (hours > 0) {
                                                        overdueString += hours + 'h ' + minutes + 'm';
                                                    } else {
                                                        overdueString += minutes + 'm';
                                                    }

                                                    timerElement.innerHTML = '<span class="font-bold">' + overdueString + '</span>';
                                                    timerElement.className = 'text-sm font-bold text-red-600';
                                                }
                                            }

                                            updateTimer();
                                            setInterval(updateTimer, 1000);
                                        })();
                                    </script>
                                @endif
                                @if(isset($step['started_at']))
                                    <div>
                                        <dt class="text-xs text-gray-500 mb-1">Started At</dt>
                                        <dd class="text-sm font-medium text-gray-900">
                                            {{ \Carbon\Carbon::parse($step['started_at'])->format('M d, Y h:i A') }}
                                        </dd>
                                    </div>
                                @endif
                                @if(isset($step['completed_at']))
                                    <div>
                                        <dt class="text-xs text-gray-500 mb-1">Completed At</dt>
                                        <dd class="text-sm font-medium text-gray-900">
                                            {{ \Carbon\Carbon::parse($step['completed_at'])->format('M d, Y h:i A') }}
                                        </dd>
                                    </div>
                                    <div>
                                        <dt class="text-xs text-gray-500 mb-1">Actual Duration</dt>
                                        <dd class="text-sm font-medium text-gray-900">
                                            @php
                                                $actualMinutes = (int) \Carbon\Carbon::parse($step['started_at'])->diffInMinutes(\Carbon\Carbon::parse($step['completed_at']));
                                                $actualHours = (int) floor($actualMinutes / 60);
                                                $actualMins = (int) ($actualMinutes % 60);
                                            @endphp
                                            @if($actualHours > 0)
                                                {{ $actualHours }}h {{ $actualMins }}m
                                            @else
                                                {{ $actualMins }}m
                                            @endif
                                        </dd>
                                    </div>
                                    @if($processingMinutes > 0)
                                        <div>
                                            <dt class="text-xs text-gray-500 mb-1">Deadline</dt>
                                            <dd class="text-sm font-medium text-gray-900">
                                                @php
                                                    $deadline = \Carbon\Carbon::parse($step['started_at'])->addMinutes($processingMinutes);
                                                @endphp
                                                {{ $deadline->format('M d, Y h:i A') }}
                                            </dd>
                                        </div>
                                    @endif
                                @endif
                            </div>
                        </div>
                    @endif

                    {{-- Staff & Requester Info --}}
                    <div class="bg-gradient-to-r from-purple-50 to-pink-50 p-4 rounded-lg border border-purple-200">
                        <h4 class="text-sm font-semibold text-gray-700 mb-3 flex items-center gap-2">
                            <i data-lucide="users" class="w-4 h-4 text-purple-600"></i>
                            Personnel Information
                        </h4>
                        <div class="space-y-3">
                            @if(!$isOrigin && isset($step['reviewer_name']))
                                <div>
                                    <dt class="text-xs text-gray-500 mb-1">Reviewer (This Step)</dt>
                                    <dd class="text-sm font-medium text-gray-900">
                                        <i data-lucide="user-check" class="w-4 h-4 inline mr-1 text-blue-600"></i>
                                        {{ $step['reviewer_name'] }}
                                    </dd>
                                </div>
                            @endif

                            @if(!$isOrigin && isset($step['received_by']) && $step['received_by'])
                                <div>
                                    <dt class="text-xs text-gray-500 mb-1">Received By</dt>
                                    <dd class="text-sm font-medium text-gray-900">
                                        <i data-lucide="inbox" class="w-4 h-4 inline mr-1 text-green-600"></i>
                                        {{ is_array($step['received_by']) ? ($step['received_by']['name'] ?? 'Unknown') : $step['received_by'] }}
                                    </dd>
                                </div>
                            @endif

                            @if(isset($step['assigned_staff']))
                                <div>
                                    <dt class="text-xs text-gray-500 mb-1">{{ $isOrigin ? 'Filed By' : 'Assigned Staff (Origin)' }}</dt>
                                    <dd class="text-sm font-medium text-gray-900">
                                        <i data-lucide="user" class="w-4 h-4 inline mr-1 text-purple-600"></i>
                                        {{ is_array($step['assigned_staff']) ? ($step['assigned_staff']['name'] ?? 'Unknown') : $step['assigned_staff'] }}
                                    </dd>
                                </div>
                            @endif

                            <div>
                                <dt class="text-xs text-gray-500 mb-1">{{ $isOrigin ? 'Transaction Filed By' : 'Requester' }}</dt>
                                <dd class="text-sm font-medium text-gray-900">
                                    <i data-lucide="user-plus" class="w-4 h-4 inline mr-1 text-purple-600"></i>
                                    @if ($transaction->requested_by_staff_id && $transaction->requestedByStaff)
                                        {{ $transaction->requestedByStaff->full_name }}
                                        <span class="text-xs text-gray-500">({{ $transaction->requestedByStaff->position ?? $transaction->requestedByStaff->role }})</span>
                                    @elseif ($transaction->requester)
                                        {{ $transaction->requester->name }}
                                    @else
                                        {{ $transaction->creator->full_name ?? 'N/A' }}
                                    @endif
                                </dd>
                            </div>

                            @if($isOrigin)
                                <div>
                                    <dt class="text-xs text-gray-500 mb-1">Filed Date</dt>
                                    <dd class="text-sm font-medium text-gray-900">
                                        <i data-lucide="calendar" class="w-4 h-4 inline mr-1 text-purple-600"></i>
                                        {{ $transaction->created_at->format('M d, Y h:i A') }}
                                    </dd>
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- Additional Details --}}
                    @if(!$isOrigin && ($isReturned || $isSkipped || isset($step['remarks']) || $stepRejection))
                        <div class="p-4 rounded-lg border-l-4 {{ $isReturned ? 'bg-red-50 border-red-400' : ($isSkipped ? 'bg-yellow-50 border-yellow-400' : 'bg-yellow-50 border-yellow-400') }}">
                            <h4 class="text-sm font-semibold text-gray-700 mb-2 flex items-center gap-2">
                                @if($isReturned)
                                    <i data-lucide="arrow-left-circle" class="w-4 h-4 text-red-600"></i>
                                    Return Information
                                @elseif($isSkipped)
                                    <i data-lucide="fast-forward" class="w-4 h-4 text-yellow-600"></i>
                                    Skip Information
                                @else
                                    <i data-lucide="message-square" class="w-4 h-4 text-yellow-600"></i>
                                    Notes
                                @endif
                            </h4>

                            @if($isReturned && isset($step['return_type']) && $step['return_type'] === 'return_to_previous')
                                @if(isset($step['return_category']))
                                    <div class="mb-2">
                                        <span class="text-xs font-semibold text-gray-600">Category:</span>
                                        <span class="inline-flex items-center px-2 py-1 rounded text-xs font-medium bg-red-200 text-red-900 ml-2">
                                            {{ ucfirst(str_replace('_', ' ', $step['return_category'])) }}
                                        </span>
                                    </div>
                                @endif
                                @if(isset($step['remarks']))
                                    <p class="text-sm text-red-700 mb-2">
                                        <strong class="text-red-800">Return Reason:</strong> {{ $step['remarks'] }}
                                    </p>
                                @endif
                                @if(isset($step['reviewer_name']) && isset($step['completed_at']))
                                    <p class="text-xs text-red-600 mt-1">
                                        Returned by {{ $step['reviewer_name'] }} on {{ \Carbon\Carbon::parse($step['completed_at'])->format('M d, Y h:i A') }}
                                    </p>
                                @endif
                            @elseif($isSkipped)
                                    </div>
                                @endif
                                @if(isset($step['remarks']))
                                    <p class="text-sm text-gray-700">
                                        <strong class="text-yellow-800">Reason:</strong> {{ $step['remarks'] }}
                                    </p>
                                @endif
                            @else
                                @if($stepRejection)
                                    <p class="text-sm text-red-700 mb-2">
                                        <strong>Rejection Reason:</strong> {{ $stepRejection->rejection_reason }}
                                    </p>
                                @endif
                                @if(isset($step['remarks']))
                                    <p class="text-sm text-gray-700">{{ $step['remarks'] }}</p>
                                @endif
                            @endif
                        </div>
                    @endif
                </div>

                <x-slot name="actions">
                    <button type="button"
                            onclick="window['{{ $modalId }}'].close()"
                            class="px-5 py-2.5 bg-gray-600 text-white rounded-lg hover:bg-gray-700 transition-colors font-medium">
                        Close
                    </button>
                </x-slot>
            </x-modal>
        @endforeach
        </div>
    </div>
@else
    <p class="text-gray-500 text-center py-8">No workflow steps available.</p>
@endif

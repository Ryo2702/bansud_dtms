{{-- Step Item Partial --}}
@php
    $transaction = $transaction ?? (isset($reviewer) ? $reviewer->transaction : null);

    $isOrigin = $step['is_origin'] ?? false;
    $stepStatus = $step['status'] ?? 'pending'; // Default to pending if status not set
    
    // If returned to origin, show origin as in_progress
    if ($isOrigin && $transaction && $transaction->isReturnedState()) {
        $stepStatus = 'current';
    }
    
    $isCompleted = $stepStatus === 'completed';
    $isCurrent = $stepStatus === 'current';
    $isReturned = $stepStatus === 'returned';

    // Check if this step has a rejection from current iteration
    $stepRejection = null;
    if (isset($step['department_id']) && !$isOrigin) {
        $stepRejection = $transaction
            ->reviewers()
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
<div class="flex items-center {{ $index < $totalSteps - 1 ? 'flex-1' : '' }}">
    <div class="flex flex-col items-center min-w-[180px] cursor-pointer group"
        onclick="window['{{ $modalId }}'].showModal()">
        {{-- Status Flag --}}
        @if ($isOrigin)
            <div class="w-3 h-3 bg-purple-500 rounded-full mb-1 shadow-sm"></div>
        @elseif($isCompleted || $isCurrent)
            <div class="w-3 h-3 {{ $flagColor }} rounded-full mb-1 shadow-sm {{ $isCurrent ? 'animate-pulse' : '' }}"></div>
        @elseif($isReturned)
            <div class="w-3 h-3 bg-red-600 rounded-full mb-1 shadow-sm"></div>
        @else
            {{-- Pending step - show gray flag --}}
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
            <div class="text-xs font-bold {{ $isOrigin ? 'text-purple-600' : 'text-gray-600' }} mb-1">
                {{ $isOrigin ? 'ORIGIN' : 'STEP ' . $stepNumber }}
            </div>
            <div class="text-sm font-bold text-gray-900 break-words leading-tight">
                {{ $step['department_name'] ?? 'Unknown' }}
            </div>
            @if ($isOrigin)
                <div class="text-xs text-purple-600 mt-1 font-medium flex items-center justify-center gap-1">
                    <i data-lucide="building-2" class="w-3 h-3"></i>
                    Originating Dept
                </div>
            @elseif($isCompleted)
                <div class="text-xs text-green-600 mt-1 font-medium flex items-center justify-center gap-1">
                    <i data-lucide="check-circle-2" class="w-3 h-3"></i>
                    Approved
                </div>
                {{-- Show resubmission iteration if exists --}}
                @if(!$isOrigin && isset($step['iteration_number']) && $step['iteration_number'] > 1)
                    <div class="text-xs text-cyan-600 mt-1 font-semibold flex items-center justify-center gap-1">
                        <i data-lucide="refresh-cw" class="w-3 h-3"></i>
                        Resubmission #{{ max($transaction->revision_number, $step['iteration_number']) }}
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
                        Resubmission #{{ max($transaction->revision_number, $step['iteration_number']) }}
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
                        Resubmission #{{ max($transaction->revision_number, $step['iteration_number']) - 1 }}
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
                        Resubmission #{{ max($transaction->revision_number, $step['iteration_number']) - 1 }}
                    </div>
                @endif
            @endif
        </div>
    </div>

    {{-- Arrow Connector --}}
    @if ($index < $totalSteps - 1)
        <div class="flex flex-1 items-center justify-center px-3">
            <div class="flex-1 h-1 rounded {{ $isCompleted ? 'bg-gradient-to-r from-green-500 to-green-400' : 'bg-gray-300' }}"></div>
            <i data-lucide="chevron-right" class="w-6 h-6 {{ $isCompleted ? 'text-green-500' : 'text-gray-300' }} mx-1"></i>
        </div>
    @endif
</div>

{{-- Step Detail Modal --}}
@include('transactions.reviews.partials._step_modal', [
    'modalId' => $modalId,
    'step' => $step,
    'stepNumber' => $stepNumber,
    'isOrigin' => $isOrigin,
    'isCompleted' => $isCompleted,
    'isCurrent' => $isCurrent,
    'isReturned' => $isReturned,
    'timeStatus' => $timeStatus,
    'processingMinutes' => $processingMinutes,
    'actualProcessingMinutes' => $actualProcessingMinutes,
    'borderColor' => $borderColor,
    'flagColor' => $flagColor,
    'stepRejection' => $stepRejection,
    'transaction' => $transaction,
    'allSteps' => $allSteps ?? [],
])

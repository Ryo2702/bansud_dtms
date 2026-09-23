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
    $isCancelled = $stepStatus === 'cancelled';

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
        if (($isCompleted || $isReturned) && isset($step['completed_at']) && isset($step['started_at'])) {
            // Step is completed/approved/returned - calculate actual time taken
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

    // Border color based on time status.
    $borderColor = match(true) {
        $isCancelled => 'border-gray-400',
        $timeStatus === 'on-time' => 'border-dtms-success',
        $timeStatus === 'overdue' => 'border-dtms-error',
        $isReturned => 'border-dtms-error',
        default => 'border-gray-300'
    };

    // Status flag color.
    $flagColor = match($timeStatus) {
        'on-time' => 'bg-dtms-success',
        'overdue' => 'bg-dtms-error',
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
            <div class="w-3 h-3 bg-dtms-accent rounded-full mb-1 shadow-sm"></div>
        @elseif($isCancelled)
            <div class="w-3 h-3 bg-gray-500 rounded-full mb-1 shadow-sm"></div>
        @elseif($isCompleted || $isCurrent)
            <div class="w-3 h-3 {{ $flagColor }} rounded-full mb-1 shadow-sm {{ $isCurrent ? 'animate-pulse' : '' }}"></div>
        @elseif($isReturned)
            <div class="w-3 h-3 bg-dtms-error rounded-full mb-1 shadow-sm"></div>
        @else
            {{-- Pending step - show gray flag --}}
            <div class="w-3 h-3 bg-gray-400 rounded-full mb-1 shadow-sm opacity-50"></div>
        @endif

        {{-- Step Circle with Border --}}
        <div
            class="flex h-14 w-14 items-center justify-center rounded-full border-4 text-sm font-bold shadow-sm transition-shadow group-hover:shadow-md
                    {{ $isOrigin ? 'bg-dtms-accent text-dtms-secondary border-dtms-accent' : '' }}
                    {{ $isCompleted && !$isOrigin ? 'bg-dtms-success text-dtms-secondary ' . $borderColor : '' }}
                    {{ $isCurrent ? 'bg-dtms-primary text-white animate-pulse ' . $borderColor : '' }}
                    {{ $isReturned ? 'bg-dtms-error text-dtms-secondary border-dtms-error' : '' }}
                    {{ $isCancelled ? 'bg-gray-400 text-white border-gray-500' : '' }}
                    {{ !$isCompleted && !$isCurrent && !$isReturned && !$isOrigin && !$isCancelled ? 'bg-gray-100 text-gray-500 border-gray-300' : '' }}
                ">
            @if ($isOrigin)
                <i data-lucide="home" class="w-6 h-6"></i>
            @elseif($isCompleted)
                <i data-lucide="check" class="w-6 h-6"></i>
            @elseif($isReturned)
                <i data-lucide="x" class="w-6 h-6"></i>
            @elseif($isCancelled)
                <i data-lucide="ban" class="w-6 h-6"></i>
            @else
                {{ $stepNumber }}
            @endif
        </div>

        {{-- Step Label --}}
        <div
            class="mt-3 max-w-[180px] rounded-lg border-2 px-4 py-2 text-center {{ $isOrigin ? 'border-dtms-accent bg-dtms-accent/10' : ($isCancelled ? 'border-gray-500 bg-gray-50' : $borderColor . ' bg-white') }} shadow-sm transition-shadow group-hover:shadow-md">
            <div class="mb-1 text-xs font-bold {{ $isOrigin ? 'text-dtms-primary' : 'text-gray-600' }}">
                {{ $isOrigin ? 'ORIGIN' : 'STEP ' . $stepNumber }}
            </div>
            <div class="text-sm font-bold text-gray-900 break-words leading-tight">
                {{ $step['department_name'] ?? 'Unknown' }}
            </div>
            @if ($isOrigin)
                <div class="mt-1 flex items-center justify-center gap-1 text-xs font-medium text-dtms-primary">
                    <i data-lucide="building-2" class="w-3 h-3"></i>
                    Originating Dept
                </div>
            @elseif($isCompleted)
                <div class="mt-1 flex items-center justify-center gap-1 text-xs font-medium text-dtms-success">
                    <i data-lucide="check-circle-2" class="w-3 h-3"></i>
                    Approved
                </div>
                @include('transactions.reviews.partials._resubmission_badge', compact('step', 'isOrigin'))
            @elseif($isCurrent)
                <div class="mt-1 flex items-center justify-center gap-1 text-xs font-medium text-dtms-primary">
                    <i data-lucide="clock" class="w-3 h-3"></i>
                    In Progress
                </div>
                @include('transactions.reviews.partials._resubmission_badge', compact('step', 'isOrigin'))
            @elseif($isReturned)
                <div class="mt-1 flex items-center justify-center gap-1 text-xs font-medium text-dtms-error">
                    <i data-lucide="corner-down-left" class="w-3 h-3"></i>
                    Returned
                </div>
                @include('transactions.reviews.partials._resubmission_badge', compact('step', 'isOrigin'))
            @elseif($isCancelled)
                <div class="text-xs text-gray-500 mt-1 font-medium flex items-center justify-center gap-1">
                    <i data-lucide="ban" class="w-3 h-3"></i>
                    Cancelled
                </div>
            @else
                <div class="text-xs text-gray-500 mt-1 flex items-center justify-center gap-1">
                    <i data-lucide="circle-dashed" class="w-3 h-3"></i>
                    Pending
                </div>
                @include('transactions.reviews.partials._resubmission_badge', compact('step', 'isOrigin'))
            @endif
        </div>
    </div>

    {{-- Arrow Connector --}}
    @if ($index < $totalSteps - 1)
        <div class="flex flex-1 items-center justify-center px-3">
            <div class="h-1 flex-1 rounded {{ $isCompleted ? 'bg-dtms-success' : 'bg-gray-300' }}"></div>
            <i data-lucide="chevron-right" class="mx-1 h-6 w-6 {{ $isCompleted ? 'text-dtms-success' : 'text-gray-300' }}"></i>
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
    'isCancelled' => $isCancelled,
    'timeStatus' => $timeStatus,
    'processingMinutes' => $processingMinutes,
    'actualProcessingMinutes' => $actualProcessingMinutes,
    'borderColor' => $borderColor,
    'flagColor' => $flagColor,
    'stepRejection' => $stepRejection,
    'transaction' => $transaction,
    'allSteps' => $allSteps ?? [],
])

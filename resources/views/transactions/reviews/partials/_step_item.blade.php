{{-- Step Item Partial --}}
@php
    $isOrigin = $step['is_origin'] ?? false;
    $isCompleted = $step['status'] === 'completed';
    $isCurrent = $step['status'] === 'current';
    $isReturned = $step['status'] === 'returned';
    $isSkipped = $step['status'] === 'skipped';

    // Check if this step has a rejection from current iteration
    $stepRejection = null;
    if (isset($step['department_id']) && !$isOrigin) {
        $stepRejection = $reviewer->transaction
            ->reviewers()
            ->where('department_id', $step['department_id'])
            ->where('status', 're_submit')
            ->where('iteration_number', $reviewer->transaction->revision_number ?: 1)
            ->latest('reviewed_at')
            ->first();
    }

    // Calculate time status for color coding
    $timeStatus = 'pending';
    $processingMinutes = $step['expected_processing_time'] ?? 0;

    if (!$isOrigin) {
        if ($isCompleted && isset($step['completed_at']) && isset($step['started_at'])) {
            $stepStart = \Carbon\Carbon::parse($step['started_at']);
            $stepEnd = $stepStart->copy()->addMinutes($processingMinutes);
            $completedAt = \Carbon\Carbon::parse($step['completed_at']);

            if ($completedAt <= $stepEnd) {
                $timeStatus = 'on-time';
            } else {
                $hoursOverdue = (int) $completedAt->diffInHours($stepEnd);
                $timeStatus = $hoursOverdue <= 24 ? 'beyond-process' : 'overdue';
            }
        } elseif ($isCurrent && isset($step['started_at'])) {
            $stepStart = \Carbon\Carbon::parse($step['started_at']);
            $stepEnd = $stepStart->copy()->addMinutes($processingMinutes);
            $now = now();

            if ($now <= $stepEnd) {
                $timeStatus = 'on-time';
            } else {
                $hoursOverdue = (int) $now->diffInHours($stepEnd);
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
<div class="flex items-center {{ $index < $totalSteps - 1 ? 'flex-1' : '' }}">
    <div class="flex flex-col items-center min-w-[180px] cursor-pointer group"
        onclick="window['{{ $modalId }}'].showModal()">
        {{-- Status Flag --}}
        @if ($isOrigin)
            <div class="w-3 h-3 bg-purple-500 rounded-full mb-1 shadow-sm"></div>
        @elseif($isCompleted || $isCurrent)
            <div class="w-3 h-3 {{ $flagColor }} rounded-full mb-1 shadow-sm {{ $isCurrent ? 'animate-pulse' : '' }}">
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
                    {{ $isSkipped ? 'bg-gradient-to-br from-yellow-500 to-yellow-600 text-white border-yellow-300' : '' }}
                    {{ !$isCompleted && !$isCurrent && !$isReturned && !$isSkipped && !$isOrigin ? 'bg-gray-200 text-gray-500 border-gray-300' : '' }}
                ">
            @if ($isOrigin)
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
        <div
            class="mt-3 px-4 py-2 rounded-xl text-center max-w-[180px] border-2 {{ $isOrigin ? 'border-purple-400 bg-gradient-to-br from-purple-50 to-purple-100' : $borderColor . ' bg-white' }} shadow-md transition-all group-hover:shadow-lg">
            <div class="text-xs font-bold {{ $isOrigin ? 'text-purple-600' : 'text-gray-600' }} mb-1">
                STEP {{ $stepNumber }}
            </div>
            <div class="text-sm font-bold text-gray-900 break-words leading-tight">
                {{ $step['department_name'] ?? 'Unknown' }}
            </div>
            @if ($isOrigin)
                <span class="inline-block mt-1 px-2 py-0.5 bg-purple-500 text-white text-xs font-medium rounded-full">Origin</span>
            @elseif($isSkipped)
                <span class="inline-block mt-1 px-2 py-0.5 bg-yellow-500 text-white text-xs font-medium rounded-full">⏭ Skipped</span>
            @elseif($isCompleted)
                <span class="inline-block mt-1 px-2 py-0.5 bg-green-500 text-white text-xs font-medium rounded-full">✓ Completed</span>
                {{-- Show resubmission iteration if exists --}}
                @if(!$isOrigin && isset($step['iteration_number']) && $step['iteration_number'] > 1)
                    <span class="inline-block mt-1 px-2 py-0.5 bg-cyan-600 text-white text-xs font-medium rounded-full">Resubmission #{{ $step['iteration_number'] }}</span>
                @endif
            @elseif($isCurrent)
                <span class="inline-block mt-1 px-2 py-0.5 bg-blue-600 text-white text-xs font-medium rounded-full animate-pulse">● Current</span>
                {{-- Show resubmission iteration if exists --}}
                @if(!$isOrigin && isset($step['iteration_number']) && $step['iteration_number'] > 1)
                    <span class="inline-block mt-1 px-2 py-0.5 bg-cyan-600 text-white text-xs font-medium rounded-full">Resubmission #{{ $step['iteration_number'] }}</span>
                @endif
            @elseif($isReturned)
                <span class="inline-block mt-1 px-2 py-0.5 bg-red-500 text-white text-xs font-medium rounded-full">✗ Returned</span>
            @else
                <span class="inline-block mt-1 px-2 py-0.5 bg-gray-400 text-white text-xs font-medium rounded-full">Pending</span>
            @endif
        </div>
    </div>

    {{-- Arrow Connector --}}
    @if ($index < $totalSteps - 1)
        <div class="hidden lg:flex flex-1 items-center justify-center px-3">
            <div class="flex-1 h-1 rounded {{ $isCompleted || $isSkipped ? 'bg-gradient-to-r from-green-500 to-green-400' : 'bg-gray-300' }}">
            </div>
            <i data-lucide="chevron-right" class="w-6 h-6 {{ $isCompleted || $isSkipped ? 'text-green-500' : 'text-gray-300' }} mx-1"></i>
        </div>
        {{-- Mobile Arrow --}}
        <div class="lg:hidden flex justify-center w-full py-2">
            <i data-lucide="chevron-down" class="w-6 h-6 {{ $isCompleted || $isSkipped ? 'text-green-500' : 'text-gray-300' }}"></i>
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
    'isSkipped' => $isSkipped,
    'timeStatus' => $timeStatus,
    'borderColor' => $borderColor,
    'stepRejection' => $stepRejection,
    'reviewer' => $reviewer
])

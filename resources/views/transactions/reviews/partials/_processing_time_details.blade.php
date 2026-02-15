{{-- Processing Time Details Component --}}
@if(($reviewer->original_started_processing_at || $reviewer->started_processing_at) && $reviewer->received_status === 'received')
<div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
    <div class="flex items-center gap-2 mb-3">
        <i data-lucide="timer" class="w-5 h-5 text-blue-600"></i>
        <h4 class="font-semibold text-blue-900">Processing Time Tracking</h4>
    </div>

    {{-- Processing Status Alert --}}
    @php
        $currentStep = collect($workflowProgress['steps'] ?? [])->firstWhere('status', 'current');
        $expectedMinutes = $currentStep['expected_processing_minutes'] ?? ($reviewer->expected_processing_minutes ?? 30);
        $isPaused = $reviewer->is_processing_paused ?? false;
        
        // Initialize variables
        $isProcessOverdue = false;
        $timeUntilDeadline = null;
        $deadline = null;
        $effectiveMinutes = null;
        
        // Calculate processing status even when paused (for display purposes)
        if ($reviewer->started_processing_at || $reviewer->original_started_processing_at) {
            // Check workflow time calculation method
            $workflow = $reviewer->transaction->workflow;
            $timeMethod = $workflow ? $workflow->time_calculation_method : 'calendar_days';
            
            // Determine which start time to use
            $startTime = $reviewer->started_processing_at ?? $reviewer->original_started_processing_at;
            
            if ($timeMethod === 'office_days') {
                // For office_days, check effective processing time
                $processingTimeService = app(\App\Services\ProcessingTimeService::class);
                $effectiveMinutes = $processingTimeService->getEffectiveProcessingMinutes($reviewer) ?? 0;
                $isProcessOverdue = $effectiveMinutes > $expectedMinutes;
                $minutesRemaining = max(0, $expectedMinutes - $effectiveMinutes);
                $timeUntilDeadline = \App\Services\TimeCalculationService::formatMinutes($minutesRemaining) . ' remaining';
                
                // For office_days, calculate a projected deadline for display
                if ($startTime) {
                    $holidays = \App\Services\TimeCalculationService::getDefaultHolidays($startTime->year);
                    $deadline = \App\Services\TimeCalculationService::calculateExpectedCompletionTime(
                        $expectedMinutes,
                        $timeMethod,
                        $holidays,
                        $startTime
                    );
                }
            }
        }
    @endphp
    
    @if($isPaused)
        {{-- Paused Status Alert --}}
        <div class="alert alert-warning mb-4">
            <div class="flex items-start gap-3">
                <i data-lucide="pause-circle" class="w-6 h-6 flex-shrink-0"></i>
                <div class="flex-1">
                    <h3 class="font-bold text-lg">Processing Timer Paused</h3>
                    <div class="text-sm mt-1 space-y-1">
                        <p>The processing timer is currently paused because this transaction was returned for corrections.</p>
                        <p class="font-medium">Time spent before pause: {{ $reviewer->accumulated_processing_minutes ?? 0 }} minutes</p>
                        <p class="text-xs text-gray-600 mt-2">✓ The timer will automatically resume when the transaction is resubmitted</p>
                    </div>
                </div>
            </div>
        </div>
    @elseif(isset($isProcessOverdue) && $isProcessOverdue)
        {{-- Overdue Alert --}}
        <div class="alert alert-error mb-4">
            <div class="flex items-start gap-3">
                <i data-lucide="alert-triangle" class="w-6 h-6 flex-shrink-0"></i>
                <div class="flex-1">
                    <h3 class="font-bold text-lg">Processing Time Overdue</h3>
                    <div class="text-sm mt-1 space-y-1">
                        <p><strong>Status:</strong> <span class="badge badge-error">OVERDUE</span></p>
                        @if($deadline)
                            <p><strong>Expected completion:</strong> {{ $deadline->format('M d, Y h:i A') }}</p>
                            <p class="font-medium">Exceeded by {{ $deadline->diffForHumans(null, true) }}</p>
                        @elseif(isset($effectiveMinutes) && isset($expectedMinutes))
                            <p class="font-medium">Effective time: {{ \App\Services\TimeCalculationService::formatMinutes($effectiveMinutes) }} / Expected: {{ \App\Services\TimeCalculationService::formatMinutes($expectedMinutes) }}</p>
                            <p class="font-medium">Exceeded by {{ \App\Services\TimeCalculationService::formatMinutes($effectiveMinutes - $expectedMinutes) }}</p>
                        @endif
                        @if($reviewer->has_been_returned)
                            <p class="text-xs mt-2">This is a resubmitted transaction (paused time excluded from calculation)</p>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @elseif(isset($isProcessOverdue) && !$isProcessOverdue)
        {{-- On Time Alert --}}
        <div class="alert alert-success mb-4">
            <div class="flex items-start gap-3">
                <i data-lucide="check-circle" class="w-6 h-6 flex-shrink-0"></i>
                <div class="flex-1">
                    <h3 class="font-bold text-lg">✅ Processing On Time</h3>
                    <div class="text-sm mt-1 space-y-1">
                        <p><strong>Status:</strong> <span class="badge badge-success">ON TIME</span></p>
                        @if($deadline)
                            <p><strong>Expected completion:</strong> {{ $deadline->format('M d, Y h:i A') }}</p>
                            <p class="font-medium">{{ $timeUntilDeadline }}</p>
                        @elseif(isset($effectiveMinutes) && isset($expectedMinutes))
                            <p class="font-medium">Effective time: {{ \App\Services\TimeCalculationService::formatMinutes($effectiveMinutes) }} / Expected: {{ \App\Services\TimeCalculationService::formatMinutes($expectedMinutes) }}</p>
                            <p class="font-medium">{{ $timeUntilDeadline ?? 'On track' }}</p>
                        @endif
                        <p class="text-xs text-gray-700 mt-2">✓ Expected processing time: {{ $expectedMinutes }} minutes</p>
                        @if($reviewer->has_been_returned)
                            <p class="text-xs">📝 Note: This is a resubmitted transaction (paused time excluded from calculation)</p>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endif

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        {{-- Original Start Time (Never Reset) --}}
        @if($reviewer->original_started_processing_at)
        <div class="bg-white rounded p-3 border border-blue-100">
            <dt class="text-xs text-gray-500 mb-1 flex items-center gap-1">
                <i data-lucide="play-circle" class="w-3 h-3"></i>
                First Started Processing
            </dt>
            <dd class="font-medium text-sm">
                {{ $reviewer->original_started_processing_at->format('M d, Y h:i A') }}
            </dd>
            <div class="text-xs text-gray-400 mt-1">
                {{ $reviewer->original_started_processing_at->diffForHumans() }}
            </div>
        </div>
        @endif

        {{-- Current Session Start --}}
        @if($reviewer->started_processing_at && $reviewer->is_processing_paused === false)
        <div class="bg-white rounded p-3 border border-blue-100">
            <dt class="text-xs text-gray-500 mb-1 flex items-center gap-1">
                <i data-lucide="clock" class="w-3 h-3"></i>
                Current Session Started
            </dt>
            <dd class="font-medium text-sm">
                {{ $reviewer->started_processing_at->format('M d, Y h:i A') }}
            </dd>
            <div class="text-xs text-gray-400 mt-1">
                {{ $reviewer->started_processing_at->diffForHumans() }}
            </div>
        </div>
        @endif

        {{-- Accumulated Work Time --}}
        @if($reviewer->accumulated_processing_minutes > 0)
        <div class="bg-white rounded p-3 border border-blue-100">
            <dt class="text-xs text-gray-500 mb-1 flex items-center gap-1">
                <i data-lucide="briefcase" class="w-3 h-3"></i>
                Accumulated Work Time
            </dt>
            <dd class="font-bold text-lg text-blue-600">
                @php
                    $accMinutes = (int) $reviewer->accumulated_processing_minutes;
                    $hours = (int) floor($accMinutes / 60);
                    $minutes = $accMinutes % 60;
                @endphp
                @if($hours > 0)
                    {{ $hours }}h {{ $minutes }}m
                @else
                    {{ $minutes }}m
                @endif
            </dd>
            <div class="text-xs text-gray-400 mt-1">
                Time spent working before any returns
            </div>
        </div>
        @endif

        {{-- Paused Time --}}
        @if($reviewer->total_paused_minutes > 0)
        <div class="bg-white rounded p-3 border border-yellow-100">
            <dt class="text-xs text-gray-500 mb-1 flex items-center gap-1">
                <i data-lucide="pause-circle" class="w-3 h-3"></i>
                Total Paused Time
            </dt>
            <dd class="font-bold text-lg text-yellow-600">
                @php
                    $totalPaused = (int) $reviewer->total_paused_minutes;
                    $pausedHours = (int) floor($totalPaused / 60);
                    $pausedMinutes = $totalPaused % 60;
                @endphp
                @if($pausedHours > 0)
                    {{ $pausedHours }}h {{ $pausedMinutes }}m
                @else
                    {{ $pausedMinutes }}m
                @endif
            </dd>
            <div class="text-xs text-gray-400 mt-1">
                Time waiting for resubmissions ({{ $reviewer->pause_count }} pauses)
            </div>
        </div>
        @endif

        {{-- Effective Processing Time --}}
        @if($reviewer->actual_processing_minutes)
        <div class="bg-white rounded p-3 border border-green-100">
            <dt class="text-xs text-gray-500 mb-1 flex items-center gap-1">
                <i data-lucide="zap" class="w-3 h-3"></i>
                Effective Processing Time
            </dt>
            <dd class="font-bold text-lg {{ $reviewer->processing_time_status === 'on_time' ? 'text-green-600' : 'text-red-600' }}">
                {{ $reviewer->getFormattedProcessingTime() }}
            </dd>
            <div class="flex items-center gap-2 mt-1">
                <span class="badge {{ $reviewer->getProcessingTimeBadgeClass() }} text-xs">
                    {{ $reviewer->getProcessingTimeLabel() }}
                </span>
                <span class="text-xs text-gray-400">
                    Expected: {{ $reviewer->expected_processing_minutes ?? 30 }}m
                </span>
            </div>
        </div>
        @endif

        {{-- Processing Deadline Status --}}
        @php
            // Reuse the deadline and overdue status calculated earlier if they exist
            $deadlineForDisplay = $deadline ?? null;
            $isOverdueForDisplay = $isProcessOverdue ?? false;
            
            // Only recalculate if we don't have the values yet
            if (!isset($deadline) && $reviewer->received_status === 'received' && ($reviewer->started_processing_at || $reviewer->original_started_processing_at)) {
                $currentStep = collect($workflowProgress['steps'] ?? [])->firstWhere('status', 'current');
                $expectedMinutesForCalc = $currentStep['expected_processing_minutes'] ?? null;

                if ($expectedMinutesForCalc) {
                    // Check workflow time calculation method
                    $workflow = $reviewer->transaction->workflow;
                    $timeMethod = $workflow ? $workflow->time_calculation_method : 'calendar_days';
                    $startTime = $reviewer->started_processing_at ?? $reviewer->original_started_processing_at;
                    
                    if ($timeMethod === 'office_days') {
                        $holidays = \App\Services\TimeCalculationService::getDefaultHolidays($startTime->year);
                        $deadlineForDisplay = \App\Services\TimeCalculationService::calculateExpectedCompletionTime(
                            $expectedMinutesForCalc,
                            $timeMethod,
                            $holidays,
                            $startTime
                        );
                        
                        $processingTimeService = app(\App\Services\ProcessingTimeService::class);
                        $effectiveMinutesCalc = $processingTimeService->getEffectiveProcessingMinutes($reviewer) ?? 0;
                        $isOverdueForDisplay = $effectiveMinutesCalc > $expectedMinutesForCalc;
                    } else {
                        $deadlineForDisplay = $startTime->copy()->addMinutes($expectedMinutesForCalc);
                        $isOverdueForDisplay = system_now()->greaterThan($deadlineForDisplay);
                    }
                }
            }
        @endphp
        @if(isset($deadlineForDisplay) && $deadlineForDisplay)
        <div class="bg-white rounded p-3 border {{ $isOverdueForDisplay ? 'border-red-200' : 'border-blue-100' }}">
            <dt class="text-xs text-gray-500 mb-1 flex items-center gap-1">
                <i data-lucide="calendar-clock" class="w-3 h-3"></i>
                Expected Completion
            </dt>
            <dd class="font-medium text-sm {{ $isOverdueForDisplay ? 'text-red-600' : 'text-gray-900' }}">
                {{ $deadlineForDisplay->format('M d, Y h:i A') }}
            </dd>
            <div class="mt-1">
                @if($isOverdueForDisplay)
                    <span class="badge badge-error text-xs gap-1">
                        <i data-lucide="alert-triangle" class="w-3 h-3"></i>
                        Overdue by {{ $deadlineForDisplay->diffForHumans(null, true) }}
                    </span>
                @else
                    <span class="badge badge-success text-xs gap-1">
                        <i data-lucide="check-circle" class="w-3 h-3"></i>
                        {{ $deadlineForDisplay->diffForHumans() }}
                    </span>
                @endif
            </div>
        </div>
        @endif

        {{-- Paused Status --}}
        @if($reviewer->is_processing_paused)
        <div class="col-span-full bg-yellow-50 rounded p-3 border border-yellow-200">
            <div class="flex items-center gap-2">
                <i data-lucide="pause" class="w-4 h-4 text-yellow-600"></i>
                <div class="flex-1">
                    <div class="font-semibold text-yellow-900">Processing Paused</div>
                    <div class="text-sm text-yellow-700">
                        Timer paused
                        @if($reviewer->processing_paused_at)
                            since {{ $reviewer->processing_paused_at->format('M d, Y h:i A') }}
                        @endif
                    </div>
                </div>
            </div>
        </div>
        @endif

        {{-- Returned Before --}}
        @if($reviewer->has_been_returned)
        <div class="col-span-full bg-orange-50 rounded p-3 border border-orange-200">
            <div class="flex items-center gap-2">
                <i data-lucide="rotate-ccw" class="w-4 h-4 text-orange-600"></i>
                <div class="flex-1">
                    <div class="font-semibold text-orange-900">Previously Returned</div>
                    <div class="text-sm text-orange-700">
                        This transaction was returned for corrections before
                    </div>
                </div>
            </div>
        </div>
        @endif
    </div>

    {{-- Pause History --}}
    @if($reviewer->pause_history && count($reviewer->pause_history) > 0)
    <div class="mt-4 pt-4 border-t border-blue-200">
        <button type="button" onclick="document.getElementById('pause-history-{{ $reviewer->id }}').classList.toggle('hidden')"
            class="text-xs text-blue-600 hover:text-blue-800 flex items-center gap-1">
            <i data-lucide="history" class="w-3 h-3"></i>
            View Pause History ({{ count($reviewer->pause_history) }} pauses)
        </button>
        <div id="pause-history-{{ $reviewer->id }}" class="hidden mt-2 space-y-2">
            @foreach($reviewer->pause_history as $index => $pause)
            <div class="text-xs bg-white rounded p-2 border border-gray-200">
                <div class="flex items-center justify-between">
                    <span class="font-semibold">Pause #{{ $index + 1 }}</span>
                    @if(isset($pause['duration_minutes']))
                    <span class="badge badge-sm">{{ $pause['duration_minutes'] }}m</span>
                    @endif
                </div>
                <div class="text-gray-600 mt-1">
                    <div>Paused: {{ \Carbon\Carbon::parse($pause['paused_at'])->format('M d, Y h:i A') }}</div>
                    @if(isset($pause['resumed_at']))
                    <div>Resumed: {{ \Carbon\Carbon::parse($pause['resumed_at'])->format('M d, Y h:i A') }}</div>
                    @endif
                    @if(isset($pause['reason']))
                    <div class="italic">Reason: {{ $pause['reason'] }}</div>
                    @endif
                    @if(isset($pause['accumulated_at_pause']))
                    <div>Work done before pause: {{ $pause['accumulated_at_pause'] }}m</div>
                    @endif
                </div>
            </div>
            @endforeach
        </div>
    </div>
    @endif
</div>
@endif

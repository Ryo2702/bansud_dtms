@if (isset($currentStepInfo))
    @php
        // Check if processing has started (not just received)
        $hasStartedProcessing = isset($currentStepInfo['step_start']) && $currentStepInfo['step_start'] !== null;
        $isReceived = isset($currentStepInfo['received_status']) && $currentStepInfo['received_status'] === 'received';

        // Get time calculation method and reviewer from parent
        $timeMethod = $currentStepInfo['time_method'] ?? 'calendar_days';
        $currentReviewer = $currentStepInfo['reviewer'] ?? null;
        $isOfficeDays = $timeMethod === 'office_days';

        // Detect non-working day pause for office_days workflows
        $isPausedForNonWorkingDay = false;
        if ($hasStartedProcessing && $isOfficeDays && isNonWorkingDay()) {
            $isPausedForNonWorkingDay = true;
        }

        // Use getDisplayMinutes() for all in-progress overdue / remaining-time computation
        $displayMinutes = null;
        $isOfficeDaysOverdue = false;
        if ($hasStartedProcessing && $currentReviewer && !$isPausedForNonWorkingDay) {
            $processingTimeService = app(\App\Services\ProcessingTimeService::class);
            $displayMinutes = $processingTimeService->getDisplayMinutes($currentReviewer) ?? 0;
            $isOfficeDaysOverdue = $isOfficeDays && ($displayMinutes > ($currentStepInfo['processing_minutes'] ?? 0));
        }
    @endphp
    <div class="rounded-lg p-4 border-2 transition-all duration-300
        {{ $isPausedForNonWorkingDay ? 'bg-orange-50 border-orange-400 text-orange-900' : (!$hasStartedProcessing ? 'bg-blue-50 border-blue-400' : '') }}"
        id="processing-status-box">
        <div class="flex items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <i data-lucide="{{ $isPausedForNonWorkingDay ? 'calendar-off' : ($hasStartedProcessing ? 'timer' : ($isReceived ? 'package-check' : 'package')) }}" class="w-5 h-5"></i>
                <div>
                    <div class="text-xs font-medium opacity-80">
                        {{ $currentStepInfo['department'] ?? 'Current Step' }} -
                        @if ($isPausedForNonWorkingDay)
                            ⏸️ Timer Paused (Non-Working Day)
                        @elseif ($hasStartedProcessing)
                            Time Remaining
                        @elseif ($isReceived)
                            Received - Awaiting Review
                        @else
                            Pending Receive
                        @endif
                    </div>
                    @if ($isPausedForNonWorkingDay)
                        {{-- Office days: paused on non-working day - show effective time --}}
                        @php
                            if ($displayMinutes === null && $currentReviewer) {
                                $processingTimeService = app(\App\Services\ProcessingTimeService::class);
                                $displayMinutes = $processingTimeService->getDisplayMinutes($currentReviewer) ?? 0;
                            }
                            $expectedMin = $currentStepInfo['processing_minutes'] ?? 0;
                        @endphp
                        <div class="text-lg font-bold text-orange-700">
                            Effective: {{ \App\Services\TimeCalculationService::formatMinutes($displayMinutes ?? 0) }}
                            / {{ \App\Services\TimeCalculationService::formatMinutes($expectedMin) }}
                        </div>
                        <div class="text-xs text-orange-600 mt-1">
                            <i data-lucide="info" class="w-3 h-3 inline"></i>
                            Timer paused — today is {{ now()->isWeekend() ? 'a weekend' : 'a non-working day' }}. Only working hours are counted.
                        </div>
                    @elseif ($hasStartedProcessing)
                        <div id="countdown-timer"
                            data-step-start="{{ $currentStepInfo['step_start']->toIso8601String() }}"
                            data-step-end="{{ $currentStepInfo['step_end']->toIso8601String() }}"
                            data-processing-minutes="{{ $currentStepInfo['processing_minutes'] }}"
                            data-time-method="{{ $timeMethod }}"
                            @if ($isOfficeDays)
                                data-effective-minutes="{{ $displayMinutes ?? 0 }}"
                                data-is-overdue="{{ $isOfficeDaysOverdue ? '1' : '0' }}"
                            @endif
                            class="text-lg font-bold font-mono">
                            Calculating...
                        </div>
                    @else
                        <div class="text-lg font-bold {{ $isReceived ? 'text-blue-700' : 'text-gray-600' }}">
                            {{ $isReceived ? 'Processing not yet started' : 'Awaiting Receive' }}
                        </div>
                    @endif
                </div>
            </div>
            @if ($isPausedForNonWorkingDay)
            <div class="text-right">
                <div class="text-xs opacity-70">
                    Started: {{ $currentStepInfo['step_start']->format('M d, h:i A') }}
                </div>
                <div class="text-xs font-medium mt-1">
                    @php
                        $stepMinutes = $currentStepInfo['processing_minutes'];
                    @endphp
                    Expected: {{ \App\Services\TimeCalculationService::formatMinutes($stepMinutes) }}
                </div>
            </div>
            @elseif ($hasStartedProcessing)
            <div class="text-right">
                <div class="text-xs opacity-70">
                    Started: {{ $currentStepInfo['step_start']->format('M d, h:i A') }}
                </div>
                <div class="text-xs opacity-70">
                    Due: {{ $currentStepInfo['step_end']->format('M d, h:i A') }}
                </div>
                <div class="text-xs font-medium mt-1">
                    @php
                        $stepMinutes = $currentStepInfo['processing_minutes'];
                    @endphp
                    Expected: {{ \App\Services\TimeCalculationService::formatMinutes($stepMinutes) }}
                    @if ($timeMethod === 'office_days')
                        <span class="text-blue-600">(Office Days)</span>
                    @endif
                </div>
            </div>
            @endif
        </div>
    </div>

    @if ($hasStartedProcessing && !$isPausedForNonWorkingDay)
    <script>
        (function() {
            const countdownElement = document.getElementById('countdown-timer');
            const statusBox = document.getElementById('processing-status-box');

            if (!countdownElement || !statusBox) {
                return;
            }

            const stepStartStr = countdownElement.dataset.stepStart;
            const stepEndStr = countdownElement.dataset.stepEnd;
            const processingMinutes = parseInt(countdownElement.dataset.processingMinutes);
            const timeMethod = countdownElement.dataset.timeMethod || 'calendar_days';

            const stepStart = new Date(stepStartStr);
            const stepEnd = new Date(stepEndStr);

            // For office_days, use server-computed overdue status as initial truth
            const isOfficeDays = timeMethod === 'office_days';
            const officeDaysEffectiveMinutes = isOfficeDays ? parseInt(countdownElement.dataset.effectiveMinutes || '0') : 0;
            const officeDaysIsOverdue = isOfficeDays ? (countdownElement.dataset.isOverdue === '1') : false;

            function updateCountdown() {
                const now = new Date();
                const timeRemaining = stepEnd - now;

                const twentyFourHours = 24 * 60 * 60 * 1000;

                if (isOfficeDays && officeDaysIsOverdue) {
                    // Office days: server determined overdue — show static overdue message
                    const overMinutes = officeDaysEffectiveMinutes - processingMinutes;
                    const overHours = Math.floor(overMinutes / 60);
                    const overMins = overMinutes % 60;
                    countdownElement.innerHTML = `<span class="font-bold">OVERDUE: ${overHours}h ${overMins}m over limit</span>`;
                    statusBox.className = 'rounded-lg p-4 border-2 transition-all duration-300 bg-red-50 border-red-500 text-red-900';
                    return;
                }

                if (timeRemaining > 0) {
                    const days = Math.floor(timeRemaining / (1000 * 60 * 60 * 24));
                    const hours = Math.floor((timeRemaining % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
                    const minutes = Math.floor((timeRemaining % (1000 * 60 * 60)) / (1000 * 60));
                    const seconds = Math.floor((timeRemaining % (1000 * 60)) / 1000);

                    let timeString = '';
                    if (days > 0) {
                        timeString += `${days}<span class="text-xs">d</span> `;
                    }
                    if (days > 0 || hours > 0) {
                        timeString += `${hours}<span class="text-xs">h</span> `;
                    }
                    timeString += `${minutes}<span class="text-xs">m</span> `;
                    timeString += `${seconds}<span class="text-xs">s</span>`;

                    countdownElement.innerHTML = timeString;
                    statusBox.className = 'rounded-lg p-4 border-2 transition-all duration-300 bg-green-50 border-green-500 text-green-900';

                } else if (timeRemaining <= 0 && timeRemaining > -twentyFourHours) {
                    const overdueTime = Math.abs(timeRemaining);
                    const hours = Math.floor(overdueTime / (1000 * 60 * 60));
                    const minutes = Math.floor((overdueTime % (1000 * 60 * 60)) / (1000 * 60));

                    countdownElement.innerHTML = `<span class="font-bold">Beyond Time Processing: ${hours}h ${minutes}m</span>`;
                    statusBox.className = 'rounded-lg p-4 border-2 transition-all duration-300 bg-orange-50 border-orange-500 text-orange-900';

                } else {
                    const overdueTime = Math.abs(timeRemaining);
                    const days = Math.floor(overdueTime / (1000 * 60 * 60 * 24));
                    const hours = Math.floor((overdueTime % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));

                    countdownElement.innerHTML = `<span class="font-bold">OVERDUE: ${days}d ${hours}h</span>`;
                    statusBox.className = 'rounded-lg p-4 border-2 transition-all duration-300 bg-red-50 border-red-500 text-red-900';
                }
            }

            updateCountdown();
            setInterval(updateCountdown, 1000);
        })();
    </script>
    @endif
@endif

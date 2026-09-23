@if (isset($currentStepInfo))
    @php
        // Get the reviewer and resolve status via ProcessingStatusResolver (single source of truth)
        $currentReviewer = $currentStepInfo['reviewer'] ?? null;
        $timeMethod = $currentStepInfo['time_method'] ?? 'calendar_days';
        $isOfficeDays = $timeMethod === 'office_days';

        // Resolve processing status from the centralized resolver
        $ps = null;
        $hasStartedProcessing = isset($currentStepInfo['step_start']) && $currentStepInfo['step_start'] !== null;
        $isReceived = isset($currentStepInfo['received_status']) && $currentStepInfo['received_status'] === 'received';

        if ($currentReviewer) {
            $ps = app(\App\Services\ProcessingStatusResolver::class)->resolve($currentReviewer);
        }

        // For the JS countdown, we still need the server-computed values
        $displayMinutes = null;
        $isOfficeDaysOverdue = false;
        if ($ps && $ps->isInProgress() && $hasStartedProcessing && !$ps->isPausedForNonWorkingDay()) {
            $displayMinutes = $ps->effectiveMinutes ?? 0;
            $isOfficeDaysOverdue = $isOfficeDays && $ps->isOverdue();
        }
    @endphp
    <div class="rounded-lg p-4 border-2 transition-all duration-300
        {{ $ps && $ps->isPausedForNonWorkingDay() ? 'bg-dtms-warning/15 border-dtms-warning text-dtms-secondary' : (!$hasStartedProcessing ? 'bg-dtms-primary/10 border-dtms-primary' : '') }}"
        id="processing-status-box">
        <div class="flex items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <i data-lucide="{{ $ps && $ps->isPausedForNonWorkingDay() ? 'calendar-off' : ($hasStartedProcessing ? 'timer' : ($isReceived ? 'package-check' : 'package')) }}" class="w-5 h-5"></i>
                <div>
                    <div class="text-xs font-medium opacity-80">
                        {{ $currentStepInfo['department'] ?? 'Current Step' }} -
                        @if ($ps && $ps->isPausedForNonWorkingDay())
                            ⏸️ Timer Paused (Non-Working Day)
                        @elseif ($hasStartedProcessing)
                            Time Remaining
                        @elseif ($isReceived)
                            Received - Awaiting Review
                        @else
                            Pending Receive
                        @endif
                    </div>
                    @if ($ps && $ps->isPausedForNonWorkingDay())
                        {{-- Office days: paused on non-working day - show effective time --}}
                        @php
                            $expectedMin = $currentStepInfo['processing_minutes'] ?? 0;
                        @endphp
                        <div class="text-dtms-secondary text-lg font-bold">
                            Effective: {{ formatProcessingTime($ps->effectiveMinutes ?? 0) }}
                            / {{ formatProcessingTime($expectedMin) }}
                        </div>
                        <div class="mt-1 text-xs text-dtms-secondary">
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
                        <div class="text-lg font-bold {{ $isReceived ? 'text-dtms-primary' : 'text-gray-600' }}">
                            {{ $isReceived ? 'Processing not yet started' : 'Awaiting Receive' }}
                        </div>
                    @endif
                </div>
            </div>
            @if ($ps && $ps->isPausedForNonWorkingDay())
            <div class="text-right">
                <div class="text-xs opacity-70">
                    Started: {{ optional($currentStepInfo['step_start'] ?? null)->format('M d, h:i A') ?? 'N/A' }}
                </div>
                <div class="text-xs font-medium mt-1">
                    @php
                        $stepMinutes = $currentStepInfo['processing_minutes'];
                    @endphp
                    Expected: {{ formatProcessingTime($stepMinutes) }}
                </div>
            </div>
            @elseif ($hasStartedProcessing)
            <div class="text-right">
                <div class="text-xs opacity-70">
                    Started: {{ optional($currentStepInfo['step_start'] ?? null)->format('M d, h:i A') ?? 'N/A' }}
                </div>
                <div class="text-xs opacity-70">
                    Due: {{ optional($currentStepInfo['step_end'] ?? null)->format('M d, h:i A') ?? 'N/A' }}
                </div>
                <div class="text-xs font-medium mt-1">
                    @php
                        $stepMinutes = $currentStepInfo['processing_minutes'];
                    @endphp
                    Expected: {{ formatProcessingTime($stepMinutes) }}
                    @if ($timeMethod === 'office_days')
                        <span class="text-dtms-primary">(Office Days)</span>
                    @endif
                </div>
            </div>
            @endif
        </div>
    </div>

    @if ($hasStartedProcessing && !($ps && $ps->isPausedForNonWorkingDay()))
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
                    statusBox.className = 'rounded-lg border-2 border-dtms-error bg-dtms-error/10 p-4 text-dtms-secondary transition-colors';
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
                    statusBox.className = 'rounded-lg border-2 border-dtms-success bg-dtms-success/10 p-4 text-dtms-secondary transition-colors';

                } else if (timeRemaining <= 0 && timeRemaining > -twentyFourHours) {
                    const overdueTime = Math.abs(timeRemaining);
                    const hours = Math.floor(overdueTime / (1000 * 60 * 60));
                    const minutes = Math.floor((overdueTime % (1000 * 60 * 60)) / (1000 * 60));

                    countdownElement.innerHTML = `<span class="font-bold">Beyond Time Processing: ${hours}h ${minutes}m</span>`;
                    statusBox.className = 'rounded-lg border-2 border-dtms-accent bg-dtms-accent/10 p-4 text-dtms-secondary transition-colors';

                } else {
                    const overdueTime = Math.abs(timeRemaining);
                    const days = Math.floor(overdueTime / (1000 * 60 * 60 * 24));
                    const hours = Math.floor((overdueTime % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));

                    countdownElement.innerHTML = `<span class="font-bold">OVERDUE: ${days}d ${hours}h</span>`;
                    statusBox.className = 'rounded-lg border-2 border-dtms-error bg-dtms-error/10 p-4 text-dtms-secondary transition-colors';
                }
            }

            updateCountdown();
            setInterval(updateCountdown, 1000);
        })();
    </script>
    @endif
@endif

@if (isset($currentStepInfo))
    @php
        // Check if processing has started (not just received)
        $hasStartedProcessing = isset($currentStepInfo['step_start']) && $currentStepInfo['step_start'] !== null;
        $isReceived = isset($currentStepInfo['received_status']) && $currentStepInfo['received_status'] === 'received';
    @endphp
    <div class="rounded-lg p-4 border-2 transition-all duration-300 {{ !$hasStartedProcessing ? 'bg-blue-50 border-blue-400' : '' }}" id="processing-status-box">
        <div class="flex items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <i data-lucide="{{ $hasStartedProcessing ? 'timer' : ($isReceived ? 'package-check' : 'package') }}" class="w-5 h-5"></i>
                <div>
                    <div class="text-xs font-medium opacity-80">{{ $currentStepInfo['department'] ?? 'Current Step' }} - {{ $hasStartedProcessing ? 'Time Remaining' : ($isReceived ? 'Received - Awaiting Review' : 'Pending Receive') }}</div>
                    @if ($hasStartedProcessing)
                        <div id="countdown-timer"
                            data-step-start="{{ $currentStepInfo['step_start']->toIso8601String() }}"
                            data-step-end="{{ $currentStepInfo['step_end']->toIso8601String() }}"
                            data-processing-minutes="{{ $currentStepInfo['processing_minutes'] }}"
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
            @if ($hasStartedProcessing)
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
                        $stepHours = floor($stepMinutes / 60);
                        $stepMins = $stepMinutes % 60;
                    @endphp
                    Expected: {{ $stepHours }}h {{ $stepMins }}m
                </div>
            </div>
            @endif
        </div>
    </div>

    @if ($hasStartedProcessing)
    <script>
        (function() {
            // Use a unique ID to avoid conflicts
            const countdownId = 'countdown-timer-{{ uniqid() }}';
            const statusBoxId = 'processing-status-box-{{ uniqid() }}';

            // Update the IDs in the DOM
            const countdownElement = document.getElementById('countdown-timer');
            const statusBox = document.getElementById('processing-status-box');

            if (!countdownElement || !statusBox) {
                console.error('Countdown elements not found');
                return;
            }

            const stepStartStr = countdownElement.dataset.stepStart;
            const stepEndStr = countdownElement.dataset.stepEnd;
            const processingMinutes = parseInt(countdownElement.dataset.processingMinutes);

            console.log('Step Start:', stepStartStr);
            console.log('Step End:', stepEndStr);
            console.log('Processing Minutes:', processingMinutes);

            const stepStart = new Date(stepStartStr);
            const stepEnd = new Date(stepEndStr);
            const totalStepDuration = processingMinutes * 60 * 1000;

            function updateCountdown() {
                const now = new Date();
                const timeRemaining = stepEnd - now;
                const timeElapsed = now - stepStart;

                console.log('Now:', now.toLocaleString());
                console.log('Step Start:', stepStart.toLocaleString());
                console.log('Step End:', stepEnd.toLocaleString());
                console.log('Time Remaining (ms):', timeRemaining);
                console.log('Time Elapsed (ms):', timeElapsed);

                // Convert 24 hours to milliseconds for overdue check
                const twentyFourHours = 24 * 60 * 60 * 1000;

                // Check status based on time remaining
                if (timeRemaining > 0) {
                    // Still before deadline - On Time (Green)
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
                    // Past deadline but less than 24 hours - Beyond Processing (Orange)
                    const overdueTime = Math.abs(timeRemaining);
                    const hours = Math.floor(overdueTime / (1000 * 60 * 60));
                    const minutes = Math.floor((overdueTime % (1000 * 60 * 60)) / (1000 * 60));

                    countdownElement.innerHTML = `<span class="font-bold">Beyond Time Processing: ${hours}h ${minutes}m</span>`;
                    statusBox.className = 'rounded-lg p-4 border-2 transition-all duration-300 bg-orange-50 border-orange-500 text-orange-900';

                } else {
                    // More than 24 hours past deadline - Overdue (Red)
                    const overdueTime = Math.abs(timeRemaining);
                    const days = Math.floor(overdueTime / (1000 * 60 * 60 * 24));
                    const hours = Math.floor((overdueTime % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));

                    countdownElement.innerHTML = `<span class="font-bold">OVERDUE: ${days}d ${hours}h</span>`;
                    statusBox.className = 'rounded-lg p-4 border-2 transition-all duration-300 bg-red-50 border-red-500 text-red-900';
                }

                console.log('Status updated');
            }

            // Update immediately
            updateCountdown();

            // Update every second
            setInterval(updateCountdown, 1000);
        })();
    </script>
    @endif
@endif

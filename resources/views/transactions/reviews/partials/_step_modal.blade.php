{{-- Step Detail Modal Partial --}}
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
                        {{ $stepNumber }} of {{ count($allSteps ?? []) }}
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
                                // Get office hours from workflow
                                $workflow = $reviewer->transaction->workflow;
                                $businessStart = $workflow ? $workflow->getBusinessHoursStart() : '08:00';
                                $businessEnd = $workflow ? $workflow->getBusinessHoursEnd() : '17:00';
                                $startTime = \Carbon\Carbon::parse($businessStart);
                                $endTime = \Carbon\Carbon::parse($businessEnd);
                                $officeHoursPerDay = $startTime->diffInHours($endTime);
                                $minutesPerOfficeDay = $officeHoursPerDay * 60;

                                $days = (int) floor($processingMinutes / $minutesPerOfficeDay);
                                $hours = (int) floor(($processingMinutes % $minutesPerOfficeDay) / 60);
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
                                $actualDays = (int) floor($actualProcessingMinutes / $minutesPerOfficeDay);
                                $actualHours = (int) floor(($actualProcessingMinutes % $minutesPerOfficeDay) / 60);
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
                        @if ($reviewer->transaction->requested_by_staff_id && $reviewer->transaction->requestedByStaff)
                            {{ $reviewer->transaction->requestedByStaff->full_name }}
                            <span class="text-xs text-gray-500">({{ $reviewer->transaction->requestedByStaff->position ?? $reviewer->transaction->requestedByStaff->role }})</span>
                        @elseif ($reviewer->transaction->requester)
                            {{ $reviewer->transaction->requester->name }}
                        @else
                            {{ $reviewer->transaction->creator->full_name ?? 'N/A' }}
                        @endif
                    </dd>
                </div>

                @if($isOrigin)
                    <div>
                        <dt class="text-xs text-gray-500 mb-1">Filed Date</dt>
                        <dd class="text-sm font-medium text-gray-900">
                            <i data-lucide="calendar" class="w-4 h-4 inline mr-1 text-purple-600"></i>
                            {{ $reviewer->transaction->created_at->format('M d, Y h:i A') }}
                        </dd>
                    </div>
                @endif
            </div>
        </div>

        {{-- Additional Details --}}
        @if(!$isOrigin && ($isReturned || isset($step['remarks']) || $stepRejection))
            <div class="p-4 rounded-lg border-l-4 {{ $isReturned ? 'bg-red-50 border-red-400' : '' }}">
                <h4 class="text-sm font-semibold text-gray-700 mb-2 flex items-center gap-2">
                    @if($isReturned)
                        <i data-lucide="arrow-left-circle" class="w-4 h-4 text-red-600"></i>
                        Return Information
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

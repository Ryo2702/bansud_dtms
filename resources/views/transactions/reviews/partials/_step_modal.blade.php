{{-- Step Detail Modal Partial --}}
@php
    $transaction = $transaction ?? (isset($reviewer) ? $reviewer->transaction : null);
@endphp
<x-modal :id="$modalId" :title="($isOrigin ? 'Origin Department: ' : 'Step ' . $stepNumber . ': ') . ($step['department_name'] ?? 'Unknown')" size="lg">
    <div class="space-y-4">
        {{-- Status Badge --}}
        <div class="flex items-center justify-between pb-3 border-b">
            <div>
                @if($isOrigin)
                    <span class="badge badge-secondary">
                        <i data-lucide="home" class="w-4 h-4 mr-2"></i>
                        Origin Department
                    </span>
                @elseif($isCompleted)
                    <span class="badge badge-success">
                        <i data-lucide="check-circle" class="w-4 h-4 mr-1"></i>
                        Approved
                    </span>
                @elseif($isCurrent)
                    <span class="badge badge-primary">
                        <i data-lucide="clock" class="w-4 h-4 mr-1"></i>
                        In Progress
                    </span>
                @elseif($isReturned)
                    <span class="badge badge-error">
                        <i data-lucide="alert-circle" class="w-4 h-4 mr-1"></i>
                        Returned
                    </span>
                @elseif($isCancelled ?? false)
                    <span class="badge badge-neutral">
                        <i data-lucide="ban" class="w-4 h-4 mr-1"></i>
                        Cancelled
                    </span>
                @else
                    <span class="badge badge-neutral">
                        <i data-lucide="circle" class="w-4 h-4 mr-1"></i>
                        Pending
                    </span>
                @endif
            </div>

            {{-- Time Status Flag --}}
            @if(!$isOrigin && ($isCurrent || $isCompleted) && $processingMinutes > 0)
                <div class="flex items-center gap-2">
                    <span class="text-sm font-medium text-gray-600">Time Status:</span>
                    <span class="badge badge-sm {{ $timeStatus === 'on-time' ? 'badge-success' : ($timeStatus === 'overdue' ? 'badge-error' : 'badge-neutral') }}">
                        <span class="w-2 h-2 {{ $flagColor }} rounded-full mr-1.5"></span>
                        {{ ucfirst(str_replace('-', ' ', $timeStatus)) }}
                    </span>
                </div>
            @endif
        </div>

        {{-- Department Info --}}
        <div class="rounded-lg border p-4 {{ $isOrigin ? 'border-dtms-accent/30 bg-dtms-accent/10' : 'border-dtms-primary/20 bg-dtms-primary/5' }}">
            <h4 class="mb-3 flex items-center gap-2 text-sm font-semibold {{ $isOrigin ? 'text-dtms-primary' : 'text-gray-700' }}">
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
                            <span class="text-xs text-dtms-primary">(Origin)</span>
                        @endif
                    </dd>
                </div>
            </div>
        </div>

        @if(!$isOrigin)
            {{-- Processing Time --}}
            <div class="rounded-lg border border-dtms-info/30 bg-dtms-info/10 p-4">
                <h4 class="text-sm font-semibold text-gray-700 mb-3 flex items-center gap-2">
                    <i data-lucide="timer" class="w-4 h-4 text-dtms-primary"></i>
                    Processing Time Metrics
                </h4>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <dt class="text-xs text-gray-500 mb-1">Expected Process Time</dt>
                        <dd class="text-sm font-medium text-gray-900">
                                @if($processingMinutes > 0)
                                {{ formatProcessingTime($processingMinutes) }}
                            @else
                                Not set
                            @endif
                        </dd>
                    </div>
                    @if($actualProcessingMinutes > 0)
                    <div>
                        <dt class="text-xs text-gray-500 mb-1">Actual Transaction Time</dt>
                        <dd class="text-sm font-bold {{ $timeStatus === 'overdue' ? 'text-dtms-error' : 'text-dtms-success' }}">
                            {{ formatProcessingTime($actualProcessingMinutes) }}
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
                            <dd class="text-sm font-bold text-dtms-secondary"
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
                                        timerElement.className = 'text-sm font-bold text-dtms-success';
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
                                        timerElement.className = 'text-sm font-bold text-dtms-error';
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
                                @endphp
                                {{ formatProcessingTime($actualMinutes) }}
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
        <div class="rounded-lg border border-dtms-secondary/20 bg-dtms-secondary/5 p-4">
            <h4 class="text-sm font-semibold text-gray-700 mb-3 flex items-center gap-2">
                <i data-lucide="users" class="w-4 h-4 text-dtms-primary"></i>
                Personnel Information
            </h4>
            <div class="space-y-3">
                @if(!$isOrigin && isset($step['reviewer_name']))
                    <div>
                        <dt class="text-xs text-gray-500 mb-1">Reviewer (This Step)</dt>
                        <dd class="text-sm font-medium text-gray-900">
                            <i data-lucide="user-check" class="w-4 h-4 inline mr-1 text-dtms-primary"></i>
                            {{ $step['reviewer_name'] }}
                        </dd>
                    </div>
                @endif

                @if(isset($step['received_by']) && $step['received_by'])
                    <div>
                        <dt class="text-xs text-gray-500 mb-1">Received By</dt>
                        <dd class="text-sm font-medium text-gray-900">
                            <i data-lucide="inbox" class="w-4 h-4 inline mr-1 text-dtms-success"></i>
                            {{ is_array($step['received_by']) ? ($step['received_by']['name'] ?? 'Unknown') : $step['received_by'] }}
                        </dd>
                    </div>
                @endif

                @if(isset($step['assigned_staff']))
                    <div>
                        <dt class="text-xs text-gray-500 mb-1">{{ $isOrigin ? 'Filed By' : 'Assigned Staff (Origin)' }}</dt>
                        <dd class="text-sm font-medium text-gray-900">
                            <i data-lucide="user" class="w-4 h-4 inline mr-1 text-dtms-accent"></i>
                            {{ is_array($step['assigned_staff']) ? ($step['assigned_staff']['name'] ?? 'Unknown') : $step['assigned_staff'] }}
                        </dd>
                    </div>
                @endif

                <div>
                    <dt class="text-xs text-gray-500 mb-1">{{ $isOrigin ? 'Transaction Filed By' : 'Requester' }}</dt>
                    <dd class="text-sm font-medium text-gray-900">
                        <i data-lucide="user-plus" class="w-4 h-4 inline mr-1 text-dtms-accent"></i>
                        @include('transactions.reviews.partials._requested_by', ['transaction' => $transaction])
                    </dd>
                </div>

                @if($isOrigin)
                    <div>
                        <dt class="text-xs text-gray-500 mb-1">Filed Date</dt>
                        <dd class="text-sm font-medium text-gray-900">
                            <i data-lucide="calendar" class="w-4 h-4 inline mr-1 text-dtms-accent"></i>
                            {{ $transaction->created_at->format('M d, Y h:i A') }}
                        </dd>
                    </div>
                @endif
            </div>
        </div>

        {{-- Additional Details --}}
        @if(!$isOrigin && ($isReturned || isset($step['remarks']) || $stepRejection))
            <div class="rounded-lg border-l-4 p-4 {{ $isReturned ? 'border-dtms-error bg-dtms-error/10' : 'border-dtms-warning bg-dtms-warning/10' }}">
                <h4 class="text-sm font-semibold text-gray-700 mb-2 flex items-center gap-2">
                    @if($isReturned)
                        <i data-lucide="arrow-left-circle" class="w-4 h-4 text-dtms-error"></i>
                        Return Information
                    @else
                        <i data-lucide="message-square" class="w-4 h-4 text-dtms-warning"></i>
                        Notes
                    @endif
                </h4>

                @if($isReturned && isset($step['return_type']) && $step['return_type'] === 'return_to_previous')
                    @if(isset($step['return_category']))
                        <div class="mb-2">
                            <span class="text-xs font-semibold text-gray-600">Category:</span>
                            <span class="badge badge-error badge-sm ml-2">
                                {{ ucfirst(str_replace('_', ' ', $step['return_category'])) }}
                            </span>
                        </div>
                    @endif
                    @if(isset($step['remarks']))
                        <p class="mb-2 text-sm text-dtms-error">
                            <strong class="text-dtms-secondary">Return Reason:</strong> {{ $step['remarks'] }}
                        </p>
                    @endif
                    @if(isset($step['reviewer_name']) && isset($step['completed_at']))
                        <p class="mt-1 text-xs text-dtms-error">
                            Returned by {{ $step['reviewer_name'] }} on {{ \Carbon\Carbon::parse($step['completed_at'])->format('M d, Y h:i A') }}
                        </p>
                    @endif
                @else
                    @if($stepRejection)
                        <p class="mb-2 text-sm text-dtms-error">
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
                class="btn btn-secondary">
            Close
        </button>
    </x-slot>
</x-modal>

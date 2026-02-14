{{-- Overall Process Time Modal --}}
<x-modal id="overallProcessTimeModal" title="Overall Process Time" size="lg">
    <div class="space-y-4">
        {{-- Overall Summary --}}
        <div class="bg-gradient-to-r from-blue-50 to-indigo-50 p-4 rounded-lg border-2 border-blue-200">
            <h3 class="text-lg font-bold text-blue-900 mb-4 flex items-center gap-2">
                <i data-lucide="flag" class="w-5 h-5"></i>
                Transaction Processing Summary
            </h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @php
                    $overallStartTime = $transaction->created_at;
                    $overallEndTime = $transaction->completed_at ?? now();

                    // Calculate total processing time from all steps for accurate seconds tracking
                    $totalProcessSeconds = 0;
                    foreach ($allSteps as $step) {
                        if (!($step['is_origin'] ?? false) && isset($step['started_at'])) {
                            $stepStart = \Carbon\Carbon::parse($step['started_at']);
                            $stepEnd = isset($step['completed_at']) 
                                ? \Carbon\Carbon::parse($step['completed_at']) 
                                : ($step['status'] === 'current' ? now() : null);
                            
                            if ($stepEnd) {
                                $totalProcessSeconds += $stepStart->diffInSeconds($stepEnd);
                            }
                        }
                    }
                    
                    $totalProcessDays = (int) floor($totalProcessSeconds / (24 * 60 * 60));
                    $totalProcessHours = (int) floor(($totalProcessSeconds % (24 * 60 * 60)) / 3600);
                    $totalProcessMins = (int) floor(($totalProcessSeconds % 3600) / 60);
                    $totalProcessSecs = (int) ($totalProcessSeconds % 60);
                    $totalProcessMinutes = (int) floor($totalProcessSeconds / 60);

                    // Processing Time (expected/configured time for all steps)
                    $processingTimeMinutes = 0;
                    foreach ($allSteps as $step) {
                        if (!($step['is_origin'] ?? false)) {
                            $processingTimeMinutes += (int) ($step['expected_processing_time'] ?? 0);
                        }
                    }
                    
                    // Use office hours calculation from workflow
                    $workflow = $transaction->workflow;
                    $businessStart = $workflow ? $workflow->getBusinessHoursStart() : '08:00';
                    $businessEnd = $workflow ? $workflow->getBusinessHoursEnd() : '17:00';
                    $startTime = \Carbon\Carbon::parse($businessStart);
                    $endTime = \Carbon\Carbon::parse($businessEnd);
                    $officeHoursPerDay = $startTime->diffInHours($endTime);
                    $minutesPerOfficeDay = $officeHoursPerDay * 60;
                    
                    $processingTimeDays = (int) floor($processingTimeMinutes / $minutesPerOfficeDay);
                    $processingTimeHours = (int) floor(($processingTimeMinutes % $minutesPerOfficeDay) / 60);
                    $processingTimeMins = (int) ($processingTimeMinutes % 60);

                    // Determine status from database or calculate
                    $isOnTime = ($transaction->overall_processing_status ?? 'on_time') === 'on_time';
                    $statusColor = $isOnTime ? 'green' : 'red';
                    $statusBgColor = $isOnTime ? 'bg-green-50' : 'bg-red-50';
                    $statusBorderColor = $isOnTime ? 'border-green-600' : 'border-red-600';
                    $statusTextColor = $isOnTime ? 'text-green-700' : 'text-red-700';
                @endphp

                <div class="{{ $statusBgColor }} p-3 rounded-lg border-2 {{ $statusBorderColor }}">
                    <div class="text-xs font-semibold text-gray-500 mb-1 flex items-center gap-1">
                        <i data-lucide="clock-3" class="w-3 h-3"></i>
                        TOTAL PROCESS TIME
                    </div>
                    <div class="text-lg font-bold {{ $statusTextColor }}">
                        @if($totalProcessDays > 0)
                            {{ $totalProcessDays }}d {{ $totalProcessHours }}h {{ $totalProcessMins }}m {{ $totalProcessSecs }}s
                        @elseif($totalProcessHours > 0)
                            {{ $totalProcessHours }}h {{ $totalProcessMins }}m {{ $totalProcessSecs }}s
                        @elseif($totalProcessMins > 0)
                            {{ $totalProcessMins }}m {{ $totalProcessSecs }}s
                        @else
                            {{ $totalProcessSeconds }}s
                        @endif
                    </div>
                    <div class="text-xs text-gray-500 mt-1">Sum of processing time</div>

                    <div class="flex items-center gap-2 mt-3">
                        @if($isOnTime)
                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-green-600 text-white">
                                <span class="w-2 h-2 bg-white rounded-full mr-1.5"></span>
                                On Time
                            </span>
                        @else
                            @php
                                $delayMinutes = $totalProcessMinutes - $processingTimeMinutes;
                                $delayDays = (int) floor($delayMinutes / $minutesPerOfficeDay);
                                $delayHours = (int) floor(($delayMinutes % $minutesPerOfficeDay) / 60);
                                $delayMins = (int) ($delayMinutes % 60);
                            @endphp
                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-red-600 text-white">
                                <span class="w-2 h-2 bg-white rounded-full mr-1.5"></span>
                                Beyond Process Time
                            </span>
                            @if($delayMinutes > 0)
                                <span class="text-xs text-red-700 font-bold">
                                    +
                                    @if($delayDays > 0)
                                        {{ $delayDays }}d {{ $delayHours }}h
                                    @elseif($delayHours > 0)
                                        {{ $delayHours }}h {{ $delayMins }}m
                                    @else
                                        {{ $delayMins }}m
                                    @endif
                                </span>
                            @endif
                        @endif
                    </div>
                </div>

                <div class="bg-white p-3 rounded-lg border-2 border-purple-300">
                    <div class="text-xs font-semibold text-gray-500 mb-1 flex items-center gap-1">
                        <i data-lucide="clock" class="w-3 h-3"></i>
                        PROCESSING TIME
                    </div>
                    <div class="text-lg font-bold text-purple-600">
                        @if($processingTimeDays > 0)
                            {{ $processingTimeDays }}d {{ $processingTimeHours }}h {{ $processingTimeMins }}m
                        @elseif($processingTimeHours > 0)
                            {{ $processingTimeHours }}h {{ $processingTimeMins }}m
                        @else
                            {{ $processingTimeMins }}m
                        @endif
                    </div>
                    <div class="text-xs text-gray-500 mt-1">Expected/configured time</div>
                </div>
            </div>

            <div class="mt-3 pt-3 border-t border-blue-200 grid grid-cols-2 gap-3 text-xs">
                <div>
                    <span class="text-gray-600">Started:</span>
                    <span class="font-semibold text-gray-900">{{ $overallStartTime->format('M d, Y h:i A') }}</span>
                </div>
                <div>
                    <span class="text-gray-600">{{ $transaction->completed_at ? 'Completed:' : 'Current Time:' }}</span>
                    <span class="font-semibold text-gray-900">{{ $overallEndTime->format('M d, Y h:i A') }}</span>
                </div>
            </div>
        </div>

        {{-- Department Processing Times --}}
        <div>
            <h3 class="text-base font-bold text-gray-900 mb-3 flex items-center gap-2">
                <i data-lucide="layers" class="w-4 h-4"></i>
                Department Processing Details
            </h3>

            <div class="space-y-3">
                @foreach($allSteps as $index => $step)
                    @php
                        $stepNumber = $index + 1;
                        $isOrigin = $step['is_origin'] ?? false;
                        $isCompleted = $step['status'] === 'completed';
                        $isCurrent = $step['status'] === 'current';

                        if ($isOrigin) {
                            continue; // Skip origin department in this list
                        }

                        $expectedMinutes = $step['expected_processing_time'] ?? 0;
                        $expectedDays = (int) floor($expectedMinutes / $minutesPerOfficeDay);
                        $expectedHours = (int) floor(($expectedMinutes % $minutesPerOfficeDay) / 60);
                        $expectedMins = (int) ($expectedMinutes % 60);

                        // Use actual_processing_minutes from database if available, otherwise calculate
                        $actualMinutes = 0;
                        $actualDisplay = 'Not Started';
                        $stepStatusColor = 'gray';

                        // Check if we have database value for actual processing minutes
                        if (isset($step['actual_processing_minutes']) && $step['actual_processing_minutes'] > 0) {
                            // Use database value (more accurate)
                            $actualMinutes = (int) $step['actual_processing_minutes'];
                            $actualSeconds = $actualMinutes * 60;
                            $actualDays = (int) floor($actualMinutes / $minutesPerOfficeDay);
                            $actualHours = (int) floor(($actualMinutes % $minutesPerOfficeDay) / 60);
                            $actualMins = (int) ($actualMinutes % 60);
                            $actualSecs = (int) ($actualSeconds % 60);

                            if ($actualDays > 0) {
                                $actualDisplay = "{$actualDays}d {$actualHours}h {$actualMins}m {$actualSecs}s";
                            } elseif ($actualHours > 0) {
                                $actualDisplay = "{$actualHours}h {$actualMins}m {$actualSecs}s";
                            } else {
                                $actualDisplay = "{$actualMins}m {$actualSecs}s";
                            }

                            // Determine color based on time status from database
                            if ($isCompleted) {
                                $stepStatusColor = $actualMinutes <= $expectedMinutes ? 'green' : 'red';
                            } else {
                                $stepStatusColor = $actualMinutes <= $expectedMinutes ? 'blue' : 'red';
                            }
                        } elseif (isset($step['started_at'])) {
                            // Fallback to calculated time if no database value
                            $stepStart = \Carbon\Carbon::parse($step['started_at']);
                            $stepEnd = isset($step['completed_at'])
                                ? \Carbon\Carbon::parse($step['completed_at'])
                                : now();

                            $actualSeconds = (int) $stepStart->diffInSeconds($stepEnd);
                            $actualMinutes = (int) $stepStart->diffInMinutes($stepEnd);
                            $actualDays = (int) floor($actualSeconds / (24 * 60 * 60));
                            $actualHours = (int) floor(($actualSeconds % (24 * 60 * 60)) / 3600);
                            $actualMins = (int) floor(($actualSeconds % 3600) / 60);
                            $actualSecs = (int) ($actualSeconds % 60);

                            if ($actualDays > 0) {
                                $actualDisplay = "{$actualDays}d {$actualHours}h {$actualMins}m {$actualSecs}s";
                            } elseif ($actualHours > 0) {
                                $actualDisplay = "{$actualHours}h {$actualMins}m {$actualSecs}s";
                            } else {
                                $actualDisplay = "{$actualMins}m {$actualSecs}s";
                            }

                            // Determine color based on time status
                            if ($isCompleted) {
                                $stepStatusColor = $actualMinutes <= $expectedMinutes ? 'green' : 'red';
                            } else {
                                $stepStatusColor = $actualMinutes <= $expectedMinutes ? 'blue' : 'red';
                            }
                        }
                    @endphp

                    <div class="bg-gray-50 p-3 rounded-lg border-2 border-{{ $stepStatusColor }}-200 hover:shadow-md transition-shadow">
                        <div class="flex items-start justify-between mb-2">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-full bg-{{ $stepStatusColor }}-100 border-2 border-{{ $stepStatusColor }}-300 flex items-center justify-center font-bold text-{{ $stepStatusColor }}-700">
                                    {{ $stepNumber }}
                                </div>
                                <div>
                                    <div class="font-bold text-gray-900">{{ $step['department_name'] ?? 'Unknown' }}</div>
                                    <div class="text-xs text-gray-500">
                                        @if($isCompleted)
                                            <span class="text-green-600">✓ Completed</span>
                                        @elseif($isCurrent)
                                            <span class="text-blue-600">● In Progress</span>
                                        @else
                                            <span class="text-gray-400">○ Pending</span>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            @if(isset($step['started_at']) && $actualMinutes > $expectedMinutes)
                                @php
                                    $stepDelayMinutes = $actualMinutes - $expectedMinutes;
                                    $stepDelayDays = (int) floor($stepDelayMinutes / $minutesPerOfficeDay);
                                    $stepDelayHours = (int) floor(($stepDelayMinutes % $minutesPerOfficeDay) / 60);
                                    $stepDelayMins = (int) ($stepDelayMinutes % 60);
                                @endphp
                                <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-bold bg-red-100 text-red-700">
                                    <i data-lucide="alert-triangle" class="w-3 h-3 mr-1"></i>
                                    +
                                    @if($stepDelayDays > 0)
                                        {{ $stepDelayDays }}d {{ $stepDelayHours }}h
                                    @elseif($stepDelayHours > 0)
                                        {{ $stepDelayHours }}h {{ $stepDelayMins }}m
                                    @else
                                        {{ $stepDelayMins }}m
                                    @endif
                                </span>
                            @endif
                        </div>

                        <div class="grid grid-cols-2 gap-3 text-sm">
                            <div class="bg-white p-2 rounded border border-gray-200">
                                <div class="text-xs text-gray-500 mb-1">Expected Process Time</div>
                                <div class="font-bold text-blue-600">
                                    @if($expectedDays > 0)
                                        {{ $expectedDays }}d {{ $expectedHours }}h {{ $expectedMins }}m
                                    @elseif($expectedHours > 0)
                                        {{ $expectedHours }}h {{ $expectedMins }}m
                                    @else
                                        {{ $expectedMins }}m
                                    @endif
                                </div>
                            </div>

                            <div class="bg-white p-2 rounded border border-{{ $stepStatusColor }}-200">
                                <div class="text-xs text-gray-500 mb-1">Actual Transaction Time</div>
                                <div class="font-bold text-{{ $stepStatusColor }}-600">
                                    {{ $actualDisplay }}
                                    @if(isset($step['started_at']) && $isCompleted)
                                        <div class="text-xs mt-1">
                                            ({{ $actualMinutes <= $expectedMinutes ? 'On Time' : 'Beyond Process Time' }})
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>

                        @if(isset($step['started_at']))
                            <div class="mt-3 pt-3 border-t border-gray-200 grid grid-cols-2 gap-2 text-xs text-gray-600">
                                <div>
                                    <i data-lucide="play-circle" class="w-3 h-3 inline mr-1"></i>
                                    Started: {{ \Carbon\Carbon::parse($step['started_at'])->format('M d, h:i A') }}
                                </div>
                                @if(isset($step['completed_at']))
                                    <div>
                                        <i data-lucide="check-circle" class="w-3 h-3 inline mr-1"></i>
                                        Completed: {{ \Carbon\Carbon::parse($step['completed_at'])->format('M d, h:i A') }}
                                    </div>
                                @endif
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <x-slot name="actions">
        <button type="button"
                onclick="window['overallProcessTimeModal'].close()"
                class="px-5 py-2.5 bg-gray-600 text-white rounded-lg hover:bg-gray-700 transition-colors font-medium">
            Close
        </button>
    </x-slot>
</x-modal>

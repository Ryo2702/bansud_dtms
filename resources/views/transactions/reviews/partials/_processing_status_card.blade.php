{{-- Processing Status Card - Prominent display of current processing status --}}
@php
    $currentStep = collect($workflowProgress['steps'] ?? [])->firstWhere('status', 'current');
    $expectedMinutes = $currentStep['expected_processing_minutes'] ?? ($reviewer->expected_processing_minutes ?? 30);
    $isPaused = $reviewer->is_processing_paused ?? false;
    $hasBeenReturned = $reviewer->has_been_returned ?? false;

    $processingTimeService = app(\App\Services\ProcessingTimeService::class);

    $workflow = $reviewer->transaction->workflow;
    $isOfficeDays = $workflow && $workflow->time_calculation_method === 'office_days';

    // Check if paused for non-working day (office_days only)
    $isPausedForNonWorkingDay = false;
    if ($reviewer->received_status === 'received' && $reviewer->started_processing_at && !$isPaused) {
        if ($isOfficeDays && isNonWorkingDay()) {
            $isPausedForNonWorkingDay = true;
        }
    }

    // Calculate current status
    if ($reviewer->received_status === 'pending') {
        $status = 'not_received';
    } elseif ($isPausedForNonWorkingDay) {
        $status = 'paused_non_working_day';
    } elseif ($isPaused) {
        $status = 'paused';
    } elseif (!$reviewer->started_processing_at) {
        $status = 'received_not_started';
    } elseif ($reviewer->actual_processing_minutes) {
        // Completed — use stored value
        $isOverdue = $reviewer->actual_processing_minutes > $expectedMinutes;
        $status = $isOverdue ? 'completed_overdue' : 'completed_on_time';
    } else {
        // In progress — delegate to getDisplayMinutes() for both methods
        $displayMinutes = $processingTimeService->getDisplayMinutes($reviewer) ?? 0;
        $isProcessOverdue = $displayMinutes > $expectedMinutes;
        $status = $isProcessOverdue ? 'in_progress_overdue' : 'in_progress_on_time';
    }
@endphp

<x-card>
    <div class="p-6">
        @if($status === 'not_received')
            {{-- Not Received Yet --}}
            <div class="flex items-start gap-4">
                <div class="flex-shrink-0">
                    <div class="w-16 h-16 bg-purple-100 rounded-full flex items-center justify-center">
                        <i data-lucide="inbox" class="w-8 h-8 text-purple-600"></i>
                    </div>
                </div>
                <div class="flex-1">
                    <h3 class="text-2xl font-bold text-gray-900 mb-2">📬 Awaiting Receipt</h3>
                    <p class="text-gray-600 mb-3">This transaction has not been received yet. Processing time will start when you mark it as received.</p>
                    <div class="bg-purple-50 border border-purple-200 rounded-lg p-3">
                        <div class="flex items-center gap-2 text-purple-900 text-sm">
                            <i data-lucide="clock" class="w-4 h-4"></i>
                            <span class="font-medium">Expected Processing Time: {{ $expectedMinutes }} minutes</span>
                        </div>
                    </div>
                </div>
            </div>

        @elseif($status === 'paused_non_working_day')
            {{-- Processing Paused for Non-Working Day --}}
            <div class="flex items-start gap-4">
                <div class="flex-shrink-0">
                    <div class="w-16 h-16 bg-orange-100 rounded-full flex items-center justify-center">
                        <i data-lucide="calendar-off" class="w-8 h-8 text-orange-600"></i>
                    </div>
                </div>
                <div class="flex-1">
                    <h3 class="text-2xl font-bold text-orange-900 mb-2">⏸️ Timer Paused - Non-Working Day</h3>
                    <p class="text-gray-600 mb-3">The processing timer is automatically paused because today is {{ now()->isWeekend() ? 'a weekend' : 'a holiday' }}. Only working hours are counted.</p>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <div class="bg-orange-50 border border-orange-200 rounded-lg p-3">
                            <div class="text-xs text-orange-700 mb-1">Effective Work Time</div>
                            @php
                                $effectiveMinutes = $processingTimeService->getDisplayMinutes($reviewer) ?? 0;
                            @endphp
                            <div class="text-xl font-bold text-orange-900">{{ \App\Services\TimeCalculationService::formatMinutes($effectiveMinutes) }}</div>
                        </div>
                        <div class="bg-orange-50 border border-orange-200 rounded-lg p-3">
                            <div class="text-xs text-orange-700 mb-1">Expected Time</div>
                            <div class="text-xl font-bold text-orange-900">{{ \App\Services\TimeCalculationService::formatMinutes($expectedMinutes) }}</div>
                        </div>
                    </div>
                    <div class="mt-3 flex items-center gap-2 text-sm text-orange-800 bg-orange-50 border border-orange-200 rounded p-2">
                        <i data-lucide="info" class="w-4 h-4"></i>
                        <span>Timer will automatically resume on the next working day (Mon-Fri, 8AM-5PM)</span>
                    </div>
                </div>
            </div>

        @elseif($status === 'paused')
            {{-- Processing Paused --}}
            <div class="flex items-start gap-4">
                <div class="flex-shrink-0">
                    <div class="w-16 h-16 bg-yellow-100 rounded-full flex items-center justify-center">
                        <i data-lucide="pause-circle" class="w-8 h-8 text-yellow-600"></i>
                    </div>
                </div>
                <div class="flex-1">
                    <h3 class="text-2xl font-bold text-yellow-900 mb-2">⏸️ Processing Timer Paused</h3>
                    <p class="text-gray-600 mb-3">The processing timer is paused because this transaction was returned for corrections.</p>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-3">
                            <div class="text-xs text-yellow-700 mb-1">Time Worked Before Pause</div>
                            <div class="text-xl font-bold text-yellow-900">{{ $reviewer->accumulated_processing_minutes ?? 0 }} minutes</div>
                        </div>
                        <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-3">
                            <div class="text-xs text-yellow-700 mb-1">Pause Count</div>
                            <div class="text-xl font-bold text-yellow-900">{{ $reviewer->pause_count ?? 0 }} time(s)</div>
                        </div>
                    </div>
                    <div class="mt-3 flex items-center gap-2 text-sm text-yellow-800">
                        <i data-lucide="info" class="w-4 h-4"></i>
                        <span>Timer will automatically resume when the transaction is resubmitted</span>
                    </div>
                </div>
            </div>

        @elseif($status === 'received_not_started')
            {{-- Received but not started --}}
            <div class="flex items-start gap-4">
                <div class="flex-shrink-0">
                    <div class="w-16 h-16 bg-blue-100 rounded-full flex items-center justify-center">
                        <i data-lucide="package-check" class="w-8 h-8 text-blue-600"></i>
                    </div>
                </div>
                <div class="flex-1">
                    <h3 class="text-2xl font-bold text-blue-900 mb-2">✅ Received - Ready to Review</h3>
                    <p class="text-gray-600 mb-3">This transaction has been received and is awaiting your review.</p>
                    <div class="bg-blue-50 border border-blue-200 rounded-lg p-3">
                        <div class="flex items-center gap-2 text-blue-900 text-sm">
                            <i data-lucide="clock" class="w-4 h-4"></i>
                            <span class="font-medium">Expected Processing Time: {{ $expectedMinutes }} minutes</span>
                        </div>
                    </div>
                </div>
            </div>

        @elseif($status === 'in_progress_overdue')
            {{-- In Progress - Overdue --}}
            @php
                // Use getDisplayMinutes() — respects office_days vs calendar_days
                $inProgressDisplayMinutes = $processingTimeService->getDisplayMinutes($reviewer) ?? 0;
                $overdueByMinutes = max(0, $inProgressDisplayMinutes - $expectedMinutes);
                $overdueTime = \App\Services\TimeCalculationService::formatMinutes($overdueByMinutes);
            @endphp
            <div class="flex items-start gap-4">
                <div class="flex-shrink-0">
                    <div class="w-16 h-16 bg-red-100 rounded-full flex items-center justify-center animate-pulse">
                        <i data-lucide="alert-triangle" class="w-8 h-8 text-red-600"></i>
                    </div>
                </div>
                <div class="flex-1">
                    <h3 class="text-2xl font-bold text-red-900 mb-2">⚠️ Processing Time OVERDUE</h3>
                    <p class="text-gray-600 mb-3">This review has exceeded the expected processing time. Please complete it as soon as possible.</p>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                        <div class="bg-red-50 border border-red-200 rounded-lg p-3">
                            <div class="text-xs text-red-700 mb-1">Time Used{{ $isOfficeDays ? ' (Working Hours)' : '' }}</div>
                            <div class="text-sm font-bold text-red-900">{{ \App\Services\TimeCalculationService::formatMinutes($inProgressDisplayMinutes) }}</div>
                        </div>
                        <div class="bg-red-50 border border-red-200 rounded-lg p-3">
                            <div class="text-xs text-red-700 mb-1">Overdue By</div>
                            <div class="text-xl font-bold text-red-900">{{ $overdueTime }}</div>
                        </div>
                        <div class="bg-red-50 border border-red-200 rounded-lg p-3">
                            <div class="text-xs text-red-700 mb-1">Expected Time</div>
                            <div class="text-sm font-bold text-red-900">{{ \App\Services\TimeCalculationService::formatMinutes($expectedMinutes) }}</div>
                        </div>
                    </div>
                    @if($hasBeenReturned)
                        <div class="mt-3 bg-orange-50 border border-orange-200 rounded-lg p-2 flex items-center gap-2 text-sm text-orange-800">
                            <i data-lucide="info" class="w-4 h-4 flex-shrink-0"></i>
                            <span>This is a resubmitted transaction. Paused time (while waiting for corrections) is excluded from this calculation.</span>
                        </div>
                    @endif
                </div>
            </div>

        @elseif($status === 'in_progress_on_time')
            {{-- In Progress - On Time --}}
            @php
                // Use getDisplayMinutes() — respects office_days vs calendar_days
                $inProgressDisplayMinutes = $processingTimeService->getDisplayMinutes($reviewer) ?? 0;
                $remainingMinutes = max(0, $expectedMinutes - $inProgressDisplayMinutes);
                $remainingTime = \App\Services\TimeCalculationService::formatMinutes($remainingMinutes) . ' remaining';
            @endphp
            <div class="flex items-start gap-4">
                <div class="flex-shrink-0">
                    <div class="w-16 h-16 bg-green-100 rounded-full flex items-center justify-center">
                        <i data-lucide="check-circle" class="w-8 h-8 text-green-600"></i>
                    </div>
                </div>
                <div class="flex-1">
                    <h3 class="text-2xl font-bold text-green-900 mb-2">✅ Processing On Time</h3>
                    <p class="text-gray-600 mb-3">You're on track! Please complete this review within the expected timeframe.</p>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                        <div class="bg-green-50 border border-green-200 rounded-lg p-3">
                            <div class="text-xs text-green-700 mb-1">Time Used{{ $isOfficeDays ? ' (Working Hours)' : '' }}</div>
                            <div class="text-sm font-bold text-green-900">{{ \App\Services\TimeCalculationService::formatMinutes($inProgressDisplayMinutes) }}</div>
                        </div>
                        <div class="bg-green-50 border border-green-200 rounded-lg p-3">
                            <div class="text-xs text-green-700 mb-1">Time Remaining</div>
                            <div class="text-xl font-bold text-green-900">{{ $remainingTime }}</div>
                        </div>
                        <div class="bg-green-50 border border-green-200 rounded-lg p-3">
                            <div class="text-xs text-green-700 mb-1">Expected Time</div>
                            <div class="text-sm font-bold text-green-900">{{ \App\Services\TimeCalculationService::formatMinutes($expectedMinutes) }}</div>
                        </div>
                    </div>
                    @if($hasBeenReturned)
                        <div class="mt-3 bg-blue-50 border border-blue-200 rounded-lg p-2 flex items-center gap-2 text-sm text-blue-800">
                            <i data-lucide="info" class="w-4 h-4 flex-shrink-0"></i>
                            <span>This is a resubmitted transaction. Paused time (while waiting for corrections) is excluded from this calculation.</span>
                        </div>
                    @endif
                </div>
            </div>

        @elseif($status === 'completed_overdue')
            {{-- Completed - Was Overdue --}}
            <div class="flex items-start gap-4">
                <div class="flex-shrink-0">
                    <div class="w-16 h-16 bg-red-100 rounded-full flex items-center justify-center">
                        <i data-lucide="x-circle" class="w-8 h-8 text-red-600"></i>
                    </div>
                </div>
                <div class="flex-1">
                    <h3 class="text-2xl font-bold text-red-900 mb-2">⚠️ Completed (Overdue)</h3>
                    <p class="text-gray-600 mb-3">This review was completed but exceeded the expected processing time.</p>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <div class="bg-red-50 border border-red-200 rounded-lg p-3">
                            <div class="text-xs text-red-700 mb-1">Actual Processing Time</div>
                            <div class="text-xl font-bold text-red-900">{{ $reviewer->actual_processing_minutes }} minutes</div>
                        </div>
                        <div class="bg-red-50 border border-red-200 rounded-lg p-3">
                            <div class="text-xs text-red-700 mb-1">Expected Time</div>
                            <div class="text-xl font-bold text-red-900">{{ $expectedMinutes }} minutes</div>
                        </div>
                    </div>
                    @if($hasBeenReturned)
                        <div class="mt-3 bg-orange-50 border border-orange-200 rounded-lg p-2 flex items-center gap-2 text-sm text-orange-800">
                            <i data-lucide="info" class="w-4 h-4 flex-shrink-0"></i>
                            <span>This transaction had been returned. Paused time is excluded from the calculation.</span>
                        </div>
                    @endif
                </div>
            </div>

        @elseif($status === 'completed_on_time')
            {{-- Completed - On Time --}}
            <div class="flex items-start gap-4">
                <div class="flex-shrink-0">
                    <div class="w-16 h-16 bg-green-100 rounded-full flex items-center justify-center">
                        <i data-lucide="check-circle-2" class="w-8 h-8 text-green-600"></i>
                    </div>
                </div>
                <div class="flex-1">
                    <h3 class="text-2xl font-bold text-green-900 mb-2">✅ Completed On Time</h3>
                    <p class="text-gray-600 mb-3">Great job! This review was completed within the expected processing time.</p>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <div class="bg-green-50 border border-green-200 rounded-lg p-3">
                            <div class="text-xs text-green-700 mb-1">Actual Processing Time</div>
                            <div class="text-xl font-bold text-green-900">{{ $reviewer->actual_processing_minutes }} minutes</div>
                        </div>
                        <div class="bg-green-50 border border-green-200 rounded-lg p-3">
                            <div class="text-xs text-green-700 mb-1">Expected Time</div>
                            <div class="text-xl font-bold text-green-900">{{ $expectedMinutes }} minutes</div>
                        </div>
                    </div>
                    @if($hasBeenReturned)
                        <div class="mt-3 bg-blue-50 border border-blue-200 rounded-lg p-2 flex items-center gap-2 text-sm text-blue-800">
                            <i data-lucide="info" class="w-4 h-4 flex-shrink-0"></i>
                            <span>This transaction had been returned. Paused time is excluded from the calculation.</span>
                        </div>
                    @endif
                </div>
            </div>
        @endif
    </div>
</x-card>

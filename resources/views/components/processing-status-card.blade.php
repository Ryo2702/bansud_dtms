{{--
    <x-processing-status-card :reviewer="$reviewer" />

    Prominent processing status card used on the review page.
    Delegates status resolution to ProcessingStatusResolver (single source of truth).
--}}
@props(['reviewer'])

@php
    /** @var \App\DataTransferObjects\ProcessingStatusData $ps */
    $ps = app(\App\Services\ProcessingStatusResolver::class)->resolve($reviewer);
@endphp

<x-card>
    <div class="p-6">
        @if($ps->isNotReceived())
            {{-- Not Received Yet --}}
            <div class="flex items-start gap-4">
                <div class="flex-shrink-0">
                    <div class="w-16 h-16 bg-purple-100 rounded-full flex items-center justify-center">
                        <i data-lucide="inbox" class="w-8 h-8 text-purple-600"></i>
                    </div>
                </div>
                <div class="flex-1">
                    <h3 class="text-2xl font-bold text-gray-900 mb-2">Awaiting Receipt</h3>
                    <p class="text-gray-600 mb-3">This transaction has not been received yet. Processing time will start when you mark it as received.</p>
                    <div class="bg-purple-50 border border-purple-200 rounded-lg p-3">
                        <div class="flex items-center gap-2 text-purple-900 text-sm">
                            <i data-lucide="clock" class="w-4 h-4"></i>
                            <span class="font-medium">Expected Processing Time: {{ $ps->expectedMinutes }} minutes</span>
                        </div>
                    </div>
                </div>
            </div>

        @elseif($ps->isPausedForNonWorkingDay())
            {{-- Processing Paused for Non-Working Day --}}
            <div class="flex items-start gap-4">
                <div class="flex-shrink-0">
                    <div class="w-16 h-16 bg-orange-100 rounded-full flex items-center justify-center">
                        <i data-lucide="calendar-off" class="w-8 h-8 text-orange-600"></i>
                    </div>
                </div>
                <div class="flex-1">
                    <h3 class="text-2xl font-bold text-orange-900 mb-2">Timer Paused - Non-Working Day</h3>
                    <p class="text-gray-600 mb-3">The processing timer is automatically paused because today is {{ now()->isWeekend() ? 'a weekend' : 'a holiday' }}. Only working hours are counted.</p>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <div class="bg-orange-50 border border-orange-200 rounded-lg p-3">
                            <div class="text-xs text-orange-700 mb-1">Effective Work Time</div>
                            <div class="text-xl font-bold text-orange-900">{{ formatProcessingTime($ps->effectiveMinutes ?? 0) }}</div>
                        </div>
                        <div class="bg-orange-50 border border-orange-200 rounded-lg p-3">
                            <div class="text-xs text-orange-700 mb-1">Expected Time</div>
                            <div class="text-xl font-bold text-orange-900">{{ formatProcessingTime($ps->expectedMinutes) }}</div>
                        </div>
                    </div>
                    <div class="mt-3 flex items-center gap-2 text-sm text-orange-800 bg-orange-50 border border-orange-200 rounded p-2">
                        <i data-lucide="info" class="w-4 h-4"></i>
                        <span>Timer will automatically resume on the next working day (Mon-Fri, 8AM-5PM)</span>
                    </div>
                </div>
            </div>

        @elseif($ps->isPausedForReturn())
            {{-- Processing Paused --}}
            <div class="flex items-start gap-4">
                <div class="flex-shrink-0">
                    <div class="w-16 h-16 bg-yellow-100 rounded-full flex items-center justify-center">
                        <i data-lucide="pause-circle" class="w-8 h-8 text-yellow-600"></i>
                    </div>
                </div>
                <div class="flex-1">
                    <h3 class="text-2xl font-bold text-yellow-900 mb-2">Processing Timer Paused</h3>
                    <p class="text-gray-600 mb-3">The processing timer is paused because this transaction was returned for corrections.</p>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-3">
                            <div class="text-xs text-yellow-700 mb-1">Time Worked Before Pause</div>
                            <div class="text-xl font-bold text-yellow-900">{{ $ps->accumulatedMinutes }} minutes</div>
                        </div>
                        <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-3">
                            <div class="text-xs text-yellow-700 mb-1">Pause Count</div>
                            <div class="text-xl font-bold text-yellow-900">{{ $ps->pauseCount }} time(s)</div>
                        </div>
                    </div>
                    <div class="mt-3 flex items-center gap-2 text-sm text-yellow-800">
                        <i data-lucide="info" class="w-4 h-4"></i>
                        <span>Timer will automatically resume when the transaction is resubmitted</span>
                    </div>
                </div>
            </div>

        @elseif($ps->isReceivedNotStarted())
            {{-- Received but not started --}}
            <div class="flex items-start gap-4">
                <div class="flex-shrink-0">
                    <div class="w-16 h-16 bg-blue-100 rounded-full flex items-center justify-center">
                        <i data-lucide="package-check" class="w-8 h-8 text-blue-600"></i>
                    </div>
                </div>
                <div class="flex-1">
                    <h3 class="text-2xl font-bold text-blue-900 mb-2">Received - Ready to Review</h3>
                    <p class="text-gray-600 mb-3">This transaction has been received and is awaiting your review.</p>
                    <div class="bg-blue-50 border border-blue-200 rounded-lg p-3">
                        <div class="flex items-center gap-2 text-blue-900 text-sm">
                            <i data-lucide="clock" class="w-4 h-4"></i>
                            <span class="font-medium">Expected Processing Time: {{ $ps->expectedMinutes }} minutes</span>
                        </div>
                    </div>
                </div>
            </div>

        @elseif($ps->status === 'in_progress_overdue')
            {{-- In Progress - Overdue --}}
            <div class="flex items-start gap-4">
                <div class="flex-shrink-0">
                    <div class="w-16 h-16 bg-red-100 rounded-full flex items-center justify-center animate-pulse">
                        <i data-lucide="alert-triangle" class="w-8 h-8 text-red-600"></i>
                    </div>
                </div>
                <div class="flex-1">
                    <h3 class="text-2xl font-bold text-red-900 mb-2">Processing Time OVERDUE</h3>
                    <p class="text-gray-600 mb-3">This review has exceeded the expected processing time. Please complete it as soon as possible.</p>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                        <div class="bg-red-50 border border-red-200 rounded-lg p-3">
                            <div class="text-xs text-red-700 mb-1">Time Used{{ $ps->isOfficeDays ? ' (Working Hours)' : '' }}</div>
                            <div class="text-sm font-bold text-red-900">{{ formatProcessingTime($ps->effectiveMinutes ?? 0) }}</div>
                        </div>
                        <div class="bg-red-50 border border-red-200 rounded-lg p-3">
                            <div class="text-xs text-red-700 mb-1">Overdue By</div>
                            <div class="text-xl font-bold text-red-900">{{ formatProcessingTime($ps->overdueMinutes ?? 0) }}</div>
                        </div>
                        <div class="bg-red-50 border border-red-200 rounded-lg p-3">
                            <div class="text-xs text-red-700 mb-1">Expected Time</div>
                            <div class="text-sm font-bold text-red-900">{{ formatProcessingTime($ps->expectedMinutes) }}</div>
                        </div>
                    </div>
                    @if($ps->hasBeenReturned)
                        <div class="mt-3 bg-orange-50 border border-orange-200 rounded-lg p-2 flex items-center gap-2 text-sm text-orange-800">
                            <i data-lucide="info" class="w-4 h-4 flex-shrink-0"></i>
                            <span>This is a resubmitted transaction. Paused time (while waiting for corrections) is excluded from this calculation.</span>
                        </div>
                    @endif
                </div>
            </div>

        @elseif($ps->status === 'in_progress_on_time')
            {{-- In Progress - On Time --}}
            <div class="flex items-start gap-4">
                <div class="flex-shrink-0">
                    <div class="w-16 h-16 bg-green-100 rounded-full flex items-center justify-center">
                        <i data-lucide="check-circle" class="w-8 h-8 text-green-600"></i>
                    </div>
                </div>
                <div class="flex-1">
                    <h3 class="text-2xl font-bold text-green-900 mb-2">Processing On Time</h3>
                    <p class="text-gray-600 mb-3">You're on track! Please complete this review within the expected timeframe.</p>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                        <div class="bg-green-50 border border-green-200 rounded-lg p-3">
                            <div class="text-xs text-green-700 mb-1">Time Used{{ $ps->isOfficeDays ? ' (Working Hours)' : '' }}</div>
                            <div class="text-sm font-bold text-green-900">{{ formatProcessingTime($ps->effectiveMinutes ?? 0) }}</div>
                        </div>
                        <div class="bg-green-50 border border-green-200 rounded-lg p-3">
                            <div class="text-xs text-green-700 mb-1">Time Remaining</div>
                            <div class="text-xl font-bold text-green-900">{{ formatProcessingTime($ps->remainingMinutes ?? 0) }} remaining</div>
                        </div>
                        <div class="bg-green-50 border border-green-200 rounded-lg p-3">
                            <div class="text-xs text-green-700 mb-1">Expected Time</div>
                            <div class="text-sm font-bold text-green-900">{{ formatProcessingTime($ps->expectedMinutes) }}</div>
                        </div>
                    </div>
                    @if($ps->hasBeenReturned)
                        <div class="mt-3 bg-blue-50 border border-blue-200 rounded-lg p-2 flex items-center gap-2 text-sm text-blue-800">
                            <i data-lucide="info" class="w-4 h-4 flex-shrink-0"></i>
                            <span>This is a resubmitted transaction. Paused time (while waiting for corrections) is excluded from this calculation.</span>
                        </div>
                    @endif
                </div>
            </div>

        @elseif($ps->status === 'completed_overdue')
            {{-- Completed - Was Overdue --}}
            <div class="flex items-start gap-4">
                <div class="flex-shrink-0">
                    <div class="w-16 h-16 bg-red-100 rounded-full flex items-center justify-center">
                        <i data-lucide="x-circle" class="w-8 h-8 text-red-600"></i>
                    </div>
                </div>
                <div class="flex-1">
                    <h3 class="text-2xl font-bold text-red-900 mb-2"> Completed (Overdue)</h3>
                    <p class="text-gray-600 mb-3">This review was completed but exceeded the expected processing time.</p>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <div class="bg-red-50 border border-red-200 rounded-lg p-3">
                            <div class="text-xs text-red-700 mb-1">Actual Processing Time</div>
                            <div class="text-xl font-bold text-red-900">{{ $reviewer->actual_processing_minutes }} minutes</div>
                        </div>
                        <div class="bg-red-50 border border-red-200 rounded-lg p-3">
                            <div class="text-xs text-red-700 mb-1">Expected Time</div>
                            <div class="text-xl font-bold text-red-900">{{ $ps->expectedMinutes }} minutes</div>
                        </div>
                    </div>
                    @if($ps->hasBeenReturned)
                        <div class="mt-3 bg-orange-50 border border-orange-200 rounded-lg p-2 flex items-center gap-2 text-sm text-orange-800">
                            <i data-lucide="info" class="w-4 h-4 flex-shrink-0"></i>
                            <span>This transaction had been returned. Paused time is excluded from the calculation.</span>
                        </div>
                    @endif
                </div>
            </div>

        @elseif($ps->status === 'completed_on_time')
            {{-- Completed - On Time --}}
            <div class="flex items-start gap-4">
                <div class="flex-shrink-0">
                    <div class="w-16 h-16 bg-green-100 rounded-full flex items-center justify-center">
                        <i data-lucide="check-circle-2" class="w-8 h-8 text-green-600"></i>
                    </div>
                </div>
                <div class="flex-1">
                    <h3 class="text-2xl font-bold text-green-900 mb-2">Completed On Time</h3>
                    <p class="text-gray-600 mb-3">Great job! This review was completed within the expected processing time.</p>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <div class="bg-green-50 border border-green-200 rounded-lg p-3">
                            <div class="text-xs text-green-700 mb-1">Actual Processing Time</div>
                            <div class="text-xl font-bold text-green-900">{{ $reviewer->actual_processing_minutes }} minutes</div>
                        </div>
                        <div class="bg-green-50 border border-green-200 rounded-lg p-3">
                            <div class="text-xs text-green-700 mb-1">Expected Time</div>
                            <div class="text-xl font-bold text-green-900">{{ $ps->expectedMinutes }} minutes</div>
                        </div>
                    </div>
                    @if($ps->hasBeenReturned)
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

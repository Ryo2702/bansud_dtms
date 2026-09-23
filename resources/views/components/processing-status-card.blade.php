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
    <div class="p-0">
        @if($ps->isNotReceived())
            {{-- Not Received Yet --}}
            <div class="flex items-start gap-4">
                <div class="flex-shrink-0">
                    <div class="w-16 h-16 bg-dtms-secondary/10 rounded-full flex items-center justify-center">
                        <i data-lucide="inbox" class="w-8 h-8 text-dtms-secondary"></i>
                    </div>
                </div>
                <div class="flex-1">
                    <h3 class="text-2xl font-bold text-gray-900 mb-2">Awaiting Receipt</h3>
                    <p class="text-gray-600 mb-3">This transaction has not been received yet. Processing time will start when you mark it as received.</p>
                    <div class="bg-dtms-secondary/10 border border-dtms-secondary/20 rounded-lg p-3">
                        <div class="flex items-center gap-2 text-dtms-secondary text-sm">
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
                    <div class="w-16 h-16 bg-dtms-accent/10 rounded-full flex items-center justify-center">
                        <i data-lucide="calendar-off" class="w-8 h-8 text-dtms-secondary"></i>
                    </div>
                </div>
                <div class="flex-1">
                    <h3 class="text-2xl font-bold text-dtms-secondary mb-2">Timer Paused - Non-Working Day</h3>
                    <p class="text-gray-600 mb-3">The processing timer is automatically paused because today is {{ now()->isWeekend() ? 'a weekend' : 'a holiday' }}. Only working hours are counted.</p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="bg-dtms-accent/10 border border-dtms-accent/30 rounded-lg p-3">
                            <div class="text-xs text-dtms-secondary mb-1">Effective Work Time</div>
                            <div class="text-xl font-bold text-dtms-secondary">{{ formatProcessingTime($ps->effectiveMinutes ?? 0) }}</div>
                        </div>
                        <div class="bg-dtms-accent/10 border border-dtms-accent/30 rounded-lg p-3">
                            <div class="text-xs text-dtms-secondary mb-1">Expected Time</div>
                            <div class="text-xl font-bold text-dtms-secondary">{{ formatProcessingTime($ps->expectedMinutes) }}</div>
                        </div>
                    </div>
                    <div class="mt-3 flex items-center gap-2 text-sm text-dtms-secondary bg-dtms-accent/10 border border-dtms-accent/30 rounded p-2">
                        <i data-lucide="info" class="w-4 h-4"></i>
                        <span>Timer will automatically resume on the next working day (Mon-Fri, 8AM-5PM)</span>
                    </div>
                </div>
            </div>

        @elseif($ps->isPausedForReturn())
            {{-- Processing Paused --}}
            <div class="flex items-start gap-4">
                <div class="flex-shrink-0">
                    <div class="w-16 h-16 bg-dtms-warning/15 rounded-full flex items-center justify-center">
                        <i data-lucide="pause-circle" class="w-8 h-8 text-dtms-secondary"></i>
                    </div>
                </div>
                <div class="flex-1">
                    <h3 class="text-2xl font-bold text-dtms-secondary mb-2">Processing Timer Paused</h3>
                    <p class="text-gray-600 mb-3">The processing timer is paused because this transaction was returned for corrections.</p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="bg-dtms-warning/15 border border-dtms-warning/30 rounded-lg p-3">
                            <div class="text-xs text-dtms-secondary mb-1">Time Worked Before Pause</div>
                            <div class="text-xl font-bold text-dtms-secondary">{{ $ps->accumulatedMinutes }} minutes</div>
                        </div>
                        <div class="bg-dtms-warning/15 border border-dtms-warning/30 rounded-lg p-3">
                            <div class="text-xs text-dtms-secondary mb-1">Pause Count</div>
                            <div class="text-xl font-bold text-dtms-secondary">{{ $ps->pauseCount }} time(s)</div>
                        </div>
                    </div>
                    <div class="mt-3 flex items-center gap-2 text-sm text-dtms-secondary">
                        <i data-lucide="info" class="w-4 h-4"></i>
                        <span>Timer will automatically resume when the transaction is resubmitted</span>
                    </div>
                </div>
            </div>

        @elseif($ps->isReceivedNotStarted())
            {{-- Received but not started --}}
            <div class="flex items-start gap-4">
                <div class="flex-shrink-0">
                    <div class="w-16 h-16 bg-dtms-primary/10 rounded-full flex items-center justify-center">
                        <i data-lucide="package-check" class="w-8 h-8 text-dtms-primary"></i>
                    </div>
                </div>
                <div class="flex-1">
                    <h3 class="text-2xl font-bold text-dtms-primary mb-2">Received - Ready to Review</h3>
                    <p class="text-gray-600 mb-3">This transaction has been received and is awaiting your review.</p>
                    <div class="bg-dtms-primary/10 border border-dtms-primary/20 rounded-lg p-3">
                        <div class="flex items-center gap-2 text-dtms-primary text-sm">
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
                    <div class="w-16 h-16 bg-dtms-error/10 rounded-full flex items-center justify-center animate-pulse">
                        <i data-lucide="alert-triangle" class="w-8 h-8 text-dtms-error"></i>
                    </div>
                </div>
                <div class="flex-1">
                    <h3 class="text-2xl font-bold text-dtms-secondary mb-2">Processing Time OVERDUE</h3>
                    <p class="text-gray-600 mb-3">This review has exceeded the expected processing time. Please complete it as soon as possible.</p>
                    <div class="grid grid-cols-1 xl:grid-cols-3 gap-3">
                        <div class="bg-dtms-error/10 border border-dtms-error/30 rounded-lg p-3">
                            <div class="text-xs text-dtms-secondary mb-1">Time Used{{ $ps->isOfficeDays ? ' (Working Hours)' : '' }}</div>
                            <div class="text-sm font-bold text-dtms-secondary">{{ formatProcessingTime($ps->effectiveMinutes ?? 0) }}</div>
                        </div>
                        <div class="bg-dtms-error/10 border border-dtms-error/30 rounded-lg p-3">
                            <div class="text-xs text-dtms-secondary mb-1">Overdue By</div>
                            <div class="text-xl font-bold text-dtms-secondary">{{ formatProcessingTime($ps->overdueMinutes ?? 0) }}</div>
                        </div>
                        <div class="bg-dtms-error/10 border border-dtms-error/30 rounded-lg p-3">
                            <div class="text-xs text-dtms-secondary mb-1">Expected Time</div>
                            <div class="text-sm font-bold text-dtms-secondary">{{ formatProcessingTime($ps->expectedMinutes) }}</div>
                        </div>
                    </div>
                    @if($ps->hasBeenReturned)
                        <div class="mt-3 bg-dtms-accent/10 border border-dtms-accent/30 rounded-lg p-2 flex items-center gap-2 text-sm text-dtms-secondary">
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
                    <div class="w-16 h-16 bg-dtms-success/10 rounded-full flex items-center justify-center">
                        <i data-lucide="check-circle" class="w-8 h-8 text-dtms-success"></i>
                    </div>
                </div>
                <div class="flex-1">
                    <h3 class="text-2xl font-bold text-dtms-secondary mb-2">Processing On Time</h3>
                    <p class="text-gray-600 mb-3">You're on track! Please complete this review within the expected timeframe.</p>
                    <div class="grid grid-cols-1 xl:grid-cols-3 gap-3">
                        <div class="bg-dtms-success/10 border border-dtms-success/30 rounded-lg p-3">
                            <div class="text-xs text-dtms-secondary mb-1">Time Used{{ $ps->isOfficeDays ? ' (Working Hours)' : '' }}</div>
                            <div class="text-sm font-bold text-dtms-secondary">{{ formatProcessingTime($ps->effectiveMinutes ?? 0) }}</div>
                        </div>
                        <div class="bg-dtms-success/10 border border-dtms-success/30 rounded-lg p-3">
                            <div class="text-xs text-dtms-secondary mb-1">Time Remaining</div>
                            <div class="text-xl font-bold text-dtms-secondary">{{ formatProcessingTime($ps->remainingMinutes ?? 0) }} remaining</div>
                        </div>
                        <div class="bg-dtms-success/10 border border-dtms-success/30 rounded-lg p-3">
                            <div class="text-xs text-dtms-secondary mb-1">Expected Time</div>
                            <div class="text-sm font-bold text-dtms-secondary">{{ formatProcessingTime($ps->expectedMinutes) }}</div>
                        </div>
                    </div>
                    @if($ps->hasBeenReturned)
                        <div class="mt-3 bg-dtms-primary/10 border border-dtms-primary/20 rounded-lg p-2 flex items-center gap-2 text-sm text-dtms-primary">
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
                    <div class="w-16 h-16 bg-dtms-error/10 rounded-full flex items-center justify-center">
                        <i data-lucide="x-circle" class="w-8 h-8 text-dtms-error"></i>
                    </div>
                </div>
                <div class="flex-1">
                    <h3 class="text-2xl font-bold text-dtms-secondary mb-2"> Completed (Overdue)</h3>
                    <p class="text-gray-600 mb-3">This review was completed but exceeded the expected processing time.</p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="bg-dtms-error/10 border border-dtms-error/30 rounded-lg p-3">
                            <div class="text-xs text-dtms-secondary mb-1">Actual Processing Time</div>
                            <div class="text-xl font-bold text-dtms-secondary">{{ $reviewer->actual_processing_minutes }} minutes</div>
                        </div>
                        <div class="bg-dtms-error/10 border border-dtms-error/30 rounded-lg p-3">
                            <div class="text-xs text-dtms-secondary mb-1">Expected Time</div>
                            <div class="text-xl font-bold text-dtms-secondary">{{ $ps->expectedMinutes }} minutes</div>
                        </div>
                    </div>
                    @if($ps->hasBeenReturned)
                        <div class="mt-3 bg-dtms-accent/10 border border-dtms-accent/30 rounded-lg p-2 flex items-center gap-2 text-sm text-dtms-secondary">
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
                    <div class="w-16 h-16 bg-dtms-success/10 rounded-full flex items-center justify-center">
                        <i data-lucide="check-circle-2" class="w-8 h-8 text-dtms-success"></i>
                    </div>
                </div>
                <div class="flex-1">
                    <h3 class="text-2xl font-bold text-dtms-secondary mb-2">Completed On Time</h3>
                    <p class="text-gray-600 mb-3">Great job! This review was completed within the expected processing time.</p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="bg-dtms-success/10 border border-dtms-success/30 rounded-lg p-3">
                            <div class="text-xs text-dtms-secondary mb-1">Actual Processing Time</div>
                            <div class="text-xl font-bold text-dtms-secondary">{{ $reviewer->actual_processing_minutes }} minutes</div>
                        </div>
                        <div class="bg-dtms-success/10 border border-dtms-success/30 rounded-lg p-3">
                            <div class="text-xs text-dtms-secondary mb-1">Expected Time</div>
                            <div class="text-xl font-bold text-dtms-secondary">{{ $ps->expectedMinutes }} minutes</div>
                        </div>
                    </div>
                    @if($ps->hasBeenReturned)
                        <div class="mt-3 bg-dtms-primary/10 border border-dtms-primary/20 rounded-lg p-2 flex items-center gap-2 text-sm text-dtms-primary">
                            <i data-lucide="info" class="w-4 h-4 flex-shrink-0"></i>
                            <span>This transaction had been returned. Paused time is excluded from the calculation.</span>
                        </div>
                    @endif
                </div>
            </div>
        @endif
    </div>
</x-card>

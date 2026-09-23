<?php

namespace App\Services;

use App\DataTransferObjects\ProcessingStatusData;
use App\Models\TransactionReviewer;

/**
 * Single source of truth for the processing status decision tree.
 *
 * Decision flow:
 *   not_received
 *   → paused_non_working_day  (office_days + non-working day)
 *   → paused                  (returned / waiting for resubmission)
 *   → received_not_started    (received but processing not yet begun)
 *   → in_progress_overdue / in_progress_on_time
 *   → completed_overdue  / completed_on_time
 *
 * Every Blade partial that previously duplicated this tree should call
 * ProcessingStatusResolver::resolve($reviewer) instead.
 */
class ProcessingStatusResolver
{
    public function __construct(
        protected ProcessingTimeService $processingTimeService,
    ) {}

    /**
     * Resolve the full processing status for a reviewer.
     */
    public function resolve(TransactionReviewer $reviewer): ProcessingStatusData
    {
        $isReceived = $reviewer->received_status === 'received';
        $isPaused = $reviewer->is_processing_paused ?? false;
        $hasBeenReturned = $reviewer->has_been_returned ?? false;
        $expectedMinutes = $reviewer->expected_processing_minutes ?? 30;
        $startTime = $reviewer->started_processing_at;
        $accumulatedMinutes = (int) ($reviewer->accumulated_processing_minutes ?? 0);
        $pauseCount = (int) ($reviewer->pause_count ?? 0);

        // Detect workflow time method
        $workflow = $reviewer->transaction->workflow;
        $timeMethod = $workflow ? $workflow->time_calculation_method : 'office_days';
        $isOfficeDays = $timeMethod === 'office_days';

        // Check non-working day pause (only for received, not-paused, office_days)
        $isPausedForNonWorkingDay = false;
        if ($isReceived && !$isPaused && $startTime && $isOfficeDays && isNonWorkingDay()) {
            $isPausedForNonWorkingDay = true;
        }

        // ── 1. Not received (and not paused) ────────────────────────
        // If is_processing_paused is true (e.g. returned reviewer waiting for receipt),
        // fall through to the paused branch below instead of showing not_received.
        if (!$isReceived && !$isPaused) {
            return new ProcessingStatusData(
                status: 'not_received',
                bg: 'bg-dtms-secondary/10',
                text: 'text-dtms-secondary',
                icon: 'inbox',
                label: 'Not Received',
                detail: 'Awaiting receipt',
                additionalInfo: null,
                dueTime: null,
                startTime: null,
                expectedMinutes: $expectedMinutes,
                isOfficeDays: $isOfficeDays,
                hasBeenReturned: $hasBeenReturned,
                isPaused: $isPaused,
                accumulatedMinutes: $accumulatedMinutes,
                pauseCount: $pauseCount,
            );
        }

        // ── 2. Paused — non-working day ─────────────────────────────
        if ($isPausedForNonWorkingDay) {
            $effectiveMinutes = $this->processingTimeService->getDisplayMinutes($reviewer) ?? 0;

            return new ProcessingStatusData(
                status: 'paused_non_working_day',
                bg: 'bg-dtms-accent/10',
                text: 'text-dtms-secondary',
                icon: 'calendar-off',
                label: 'Paused',
                detail: 'Non-Working Day',
                additionalInfo: 'Timer stopped',
                dueTime: null,
                startTime: $startTime?->toIso8601String(),
                expectedMinutes: $expectedMinutes,
                effectiveMinutes: $effectiveMinutes,
                isOfficeDays: $isOfficeDays,
                hasBeenReturned: $hasBeenReturned,
                isPaused: $isPaused,
                accumulatedMinutes: $accumulatedMinutes,
                pauseCount: $pauseCount,
            );
        }

        // ── 3. Paused — returned / waiting for resubmission ─────────
        if ($isPaused) {
            return new ProcessingStatusData(
                status: 'paused',
                bg: 'bg-dtms-warning/15',
                text: 'text-dtms-secondary',
                icon: 'pause-circle',
                label: 'Paused',
                detail: 'Waiting for resubmission',
                additionalInfo: $hasBeenReturned ? '(Returned)' : null,
                dueTime: null,
                startTime: $startTime?->toIso8601String(),
                expectedMinutes: $expectedMinutes,
                isOfficeDays: $isOfficeDays,
                hasBeenReturned: $hasBeenReturned,
                isPaused: $isPaused,
                accumulatedMinutes: $accumulatedMinutes,
                pauseCount: $pauseCount,
            );
        }

        // ── 4. Received but not started ─────────────────────────────
        if (!$startTime) {
            return new ProcessingStatusData(
                status: 'received_not_started',
                bg: 'bg-dtms-primary/10',
                text: 'text-dtms-primary',
                icon: 'package-check',
                label: 'Received',
                detail: 'Awaiting Review',
                additionalInfo: null,
                dueTime: null,
                startTime: null,
                expectedMinutes: $expectedMinutes,
                isOfficeDays: $isOfficeDays,
                hasBeenReturned: $hasBeenReturned,
                isPaused: $isPaused,
                accumulatedMinutes: $accumulatedMinutes,
                pauseCount: $pauseCount,
            );
        }

        // ── 5. Completed ────────────────────────────────────────────
        if ($reviewer->actual_processing_minutes !== null) {
            $actual = (int) $reviewer->actual_processing_minutes;
            $isOverdue = $actual > $expectedMinutes;
            $detail = TransactionReviewer::formatMinutesDisplay($actual) . ' total';

            return new ProcessingStatusData(
                status: $isOverdue ? 'completed_overdue' : 'completed_on_time',
                bg: $isOverdue ? 'bg-dtms-error/10' : 'bg-dtms-success/10',
                text: $isOverdue ? 'text-dtms-error' : 'text-dtms-success',
                icon: $isOverdue ? 'alert-triangle' : 'check-circle',
                label: $isOverdue ? 'Overdue' : 'On Time',
                detail: $detail,
                additionalInfo: $hasBeenReturned ? '(Resubmitted)' : null,
                dueTime: null,
                startTime: $startTime?->toIso8601String(),
                expectedMinutes: $expectedMinutes,
                effectiveMinutes: $actual,
                overdueMinutes: $isOverdue ? $actual - $expectedMinutes : null,
                isOfficeDays: $isOfficeDays,
                hasBeenReturned: $hasBeenReturned,
                isPaused: $isPaused,
                accumulatedMinutes: $accumulatedMinutes,
                pauseCount: $pauseCount,
            );
        }

        // ── 6. In progress ──────────────────────────────────────────
        $stepDueTime = null;

        if ($isOfficeDays) {
            $effectiveMinutes = $this->processingTimeService->getEffectiveProcessingMinutes($reviewer) ?? 0;
            $minutesRemaining = $expectedMinutes - $effectiveMinutes;
            $isOverdue = $effectiveMinutes > $expectedMinutes;
        } else {
            $now = system_now();
            $stepDueTime = $startTime->copy()->addMinutes($expectedMinutes);
            $minutesRemaining = (int) floor($now->diffInMinutes($stepDueTime, false));
            $effectiveMinutes = (int) $startTime->diffInMinutes($now);
            $isOverdue = $minutesRemaining < 0;
        }

        if ($isOverdue) {
            $overdueBy = abs($minutesRemaining);
            $detail = TransactionReviewer::formatMinutesDisplay($overdueBy) . ' overdue';

            return new ProcessingStatusData(
                status: 'in_progress_overdue',
                bg: 'bg-dtms-error/10',
                text: 'text-dtms-error',
                icon: 'alert-triangle',
                label: 'Overdue',
                detail: $detail,
                additionalInfo: $hasBeenReturned ? '(Resubmitted)' : null,
                dueTime: $stepDueTime?->toIso8601String() ?? '',
                startTime: $startTime->toIso8601String(),
                expectedMinutes: $expectedMinutes,
                effectiveMinutes: $effectiveMinutes,
                remainingMinutes: null,
                overdueMinutes: $overdueBy,
                isOfficeDays: $isOfficeDays,
                hasBeenReturned: $hasBeenReturned,
                isPaused: $isPaused,
                accumulatedMinutes: $accumulatedMinutes,
                pauseCount: $pauseCount,
            );
        }

        $remaining = max(0, $minutesRemaining);
        $detail = TransactionReviewer::formatMinutesDisplay($remaining) . ' left';

        return new ProcessingStatusData(
            status: 'in_progress_on_time',
            bg: 'bg-dtms-success/10',
            text: 'text-dtms-success',
            icon: 'check-circle',
            label: 'On Time',
            detail: $detail,
            additionalInfo: $hasBeenReturned ? '(Resubmitted)' : null,
            dueTime: $stepDueTime?->toIso8601String() ?? '',
            startTime: $startTime->toIso8601String(),
            expectedMinutes: $expectedMinutes,
            effectiveMinutes: $effectiveMinutes,
            remainingMinutes: $remaining,
            overdueMinutes: null,
            isOfficeDays: $isOfficeDays,
            hasBeenReturned: $hasBeenReturned,
            isPaused: $isPaused,
            accumulatedMinutes: $accumulatedMinutes,
            pauseCount: $pauseCount,
        );
    }
}

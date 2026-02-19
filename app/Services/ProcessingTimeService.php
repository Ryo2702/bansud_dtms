<?php

namespace App\Services;

use App\Models\TransactionReviewer;
use Carbon\Carbon;

class ProcessingTimeService
{
    /**
     * Start processing timer for a reviewer
     * Sets original_started_processing_at only if it's the first time
     */
    public function startProcessing(TransactionReviewer $reviewer): void
    {
        $now = system_now();

        // Set original start time only if this is the first time
        if (!$reviewer->original_started_processing_at) {
            $reviewer->original_started_processing_at = $now;
        }

        // Set current start time (can be reset if returned and resumed)
        if (!$reviewer->started_processing_at) {
            $reviewer->started_processing_at = $now;
        }

        // Resume if it was paused
        if ($reviewer->is_processing_paused) {
            $this->resumeProcessing($reviewer);
        }

        $reviewer->save();
    }

    /**
     * Record action taken and calculate processing time
     * This accumulates the time and handles the pause logic
     */
    public function recordActionTaken(TransactionReviewer $reviewer, string $action): void
    {
        $now = system_now();

        // If not started, start now
        if (!$reviewer->started_processing_at) {
            $this->startProcessing($reviewer);
        }

        // Calculate time spent in this session
        $totalElapsedMinutes = (int) $reviewer->started_processing_at->diffInMinutes($now);
        
        // Calculate non-working day minutes to exclude
        $nonWorkingMinutes = $this->calculateNonWorkingMinutes(
            $reviewer->started_processing_at,
            $now,
            $reviewer
        );
        
        // Session time excludes non-working days
        $sessionMinutes = max(0, $totalElapsedMinutes - $nonWorkingMinutes);

        // Accumulate the time (add to previous accumulated time)
        $reviewer->accumulated_processing_minutes += $sessionMinutes;

        // Set action taken time
        $reviewer->action_taken_at = $now;

        // Calculate actual processing time (excluding pauses and non-working days)
        $actualMinutes = max(0, $reviewer->accumulated_processing_minutes - $reviewer->total_paused_minutes);
        $reviewer->actual_processing_minutes = $actualMinutes;

        // Determine processing time status
        $expectedMinutes = $reviewer->expected_processing_minutes ?? 30;
        $reviewer->processing_time_status = $actualMinutes > $expectedMinutes ? 'overdue' : 'on_time';

        $reviewer->save();
    }

    /**
     * Pause processing timer (e.g., when transaction is returned)
     * Time spent waiting for resubmission should not count
     */
    public function pauseProcessing(TransactionReviewer $reviewer, string $reason = 'returned'): void
    {
        if ($reviewer->is_processing_paused) {
            return; // Already paused
        }

        $now = system_now();

        // If processing has started, accumulate the time before pausing
        if ($reviewer->started_processing_at) {
            $totalElapsedMinutes = (int) $reviewer->started_processing_at->diffInMinutes($now);
            
            // Exclude non-working day minutes
            $nonWorkingMinutes = $this->calculateNonWorkingMinutes(
                $reviewer->started_processing_at,
                $now,
                $reviewer
            );
            
            $sessionMinutes = max(0, $totalElapsedMinutes - $nonWorkingMinutes);
            $reviewer->accumulated_processing_minutes += $sessionMinutes;
        }

        // Record pause
        $pauseHistory = $reviewer->pause_history ?? [];
        $pauseHistory[] = [
            'paused_at' => $now->toDateTimeString(),
            'reason' => $reason,
            'accumulated_at_pause' => $reviewer->accumulated_processing_minutes
        ];

        $reviewer->update([
            'is_processing_paused' => true,
            'processing_paused_at' => $now,
            'pause_count' => $reviewer->pause_count + 1,
            'pause_history' => $pauseHistory,
            'accumulated_processing_minutes' => $reviewer->accumulated_processing_minutes,
            'has_been_returned' => true, // Mark that this step has been returned
        ]);
    }

    /**
     * Resume processing timer (e.g., when transaction is resubmitted)
     * Continue from accumulated time, not reset
     */
    public function resumeProcessing(TransactionReviewer $reviewer): void
    {
        if (!$reviewer->is_processing_paused) {
            return; // Not paused
        }

        $now = system_now();
        $pausedMinutes = 0;

        // Calculate pause duration
        if ($reviewer->processing_paused_at) {
            $pausedMinutes = (int) $reviewer->processing_paused_at->diffInMinutes($now);
        }

        // Update pause history
        $pauseHistory = $reviewer->pause_history ?? [];
        $lastPauseIndex = count($pauseHistory) - 1;
        if ($lastPauseIndex >= 0) {
            $pauseHistory[$lastPauseIndex]['resumed_at'] = $now->toDateTimeString();
            $pauseHistory[$lastPauseIndex]['duration_minutes'] = $pausedMinutes;
        }

        // Resume processing with new start time but keep accumulated time
        $reviewer->update([
            'is_processing_paused' => false,
            'processing_resumed_at' => $now,
            'started_processing_at' => $now, // Reset session start time
            'total_paused_minutes' => $reviewer->total_paused_minutes + $pausedMinutes,
            'pause_history' => $pauseHistory,
            // NOTE: accumulated_processing_minutes is NOT reset - it continues from before
            // NOTE: original_started_processing_at is NOT changed - it stays as the first start time
        ]);
    }

    /**
     * Reset processing for resubmission (when transaction goes back to originator)
     * This is different from pause - it's a complete reset of the session
     */
    public function resetForResubmission(TransactionReviewer $reviewer): void
    {
        // Calculate and save any time spent before reset
        if ($reviewer->started_processing_at && !$reviewer->action_taken_at) {
            $now = system_now();
            $totalElapsedMinutes = (int) $reviewer->started_processing_at->diffInMinutes($now);
            
            // Exclude non-working day minutes
            $nonWorkingMinutes = $this->calculateNonWorkingMinutes(
                $reviewer->started_processing_at,
                $now,
                $reviewer
            );
            
            $sessionMinutes = max(0, $totalElapsedMinutes - $nonWorkingMinutes);
            $reviewer->accumulated_processing_minutes += $sessionMinutes;
        }

        $reviewer->update([
            'started_processing_at' => null,
            'action_taken_at' => null,
            'is_processing_paused' => true,
            'processing_paused_at' => system_now(),
            'has_been_returned' => true,
            // Keep accumulated_processing_minutes
            // Keep original_started_processing_at
        ]);
    }

    /**
     * Check if current time should be paused due to non-working day
     * Applies only to office_days workflows
     */
    public function shouldPauseForNonWorkingDay(TransactionReviewer $reviewer): bool
    {
        // Only apply to office_days workflows
        $workflow = $reviewer->transaction->workflow;
        if (!$workflow || $workflow->time_calculation_method !== 'office_days') {
            return false;
        }

        // Check if today is a non-working day
        return isNonWorkingDay();
    }

    /**
     * Calculate non-working day minutes between two dates
     * This excludes weekends and holidays from time calculation
     */
    protected function calculateNonWorkingMinutes(Carbon $startTime, Carbon $endTime, TransactionReviewer $reviewer): int
    {
        $workflow = $reviewer->transaction->workflow;
        if (!$workflow || $workflow->time_calculation_method !== 'office_days') {
            return 0; // No exclusion for calendar_days
        }

        $holidays = TimeCalculationService::getDefaultHolidays($startTime->year);
        if ($startTime->year !== $endTime->year) {
            $holidays = array_merge($holidays, TimeCalculationService::getDefaultHolidays($endTime->year));
        }

        return TimeCalculationService::calculateMinutes(
            $startTime,
            $endTime,
            'calendar_days', // Get total minutes first
            [],
            null,
            null
        ) - TimeCalculationService::calculateMinutes(
            $startTime,
            $endTime,
            'office_days', // Then get working minutes
            $holidays,
            null,
            null
        );
    }

    /**
     * Get the canonical minutes to display / compare against the expected budget.
     *
     * For office_days workflows this is the *effective* (working-hours only) time
     * returned by getEffectiveProcessingMinutes().
     * For calendar_days workflows this is the simple wall-clock elapsed minutes
     * since started_processing_at.
     *
     * All three processing-time partials (and the status card) should use this
     * single method instead of duplicating the office_days branch themselves.
     *
     * Returns null when no timing data is available yet.
     */
    public function getDisplayMinutes(TransactionReviewer $reviewer): ?int
    {
        $workflow = $reviewer->transaction->workflow;
        $isOfficeDays = $workflow && $workflow->time_calculation_method === 'office_days';

        if ($isOfficeDays) {
            return $this->getEffectiveProcessingMinutes($reviewer);
        }

        // calendar_days: simple wall-clock elapsed since the session started
        if ($reviewer->started_processing_at) {
            return (int) $reviewer->started_processing_at->diffInMinutes(system_now());
        }

        return null;
    }

    /**
     * Get effective processing time (excluding pauses and non-working days)
     * This is the actual work time
     */
    public function getEffectiveProcessingMinutes(TransactionReviewer $reviewer): ?int
    {
        // If action already taken, use the calculated actual time
        if ($reviewer->actual_processing_minutes !== null) {
            return $reviewer->actual_processing_minutes;
        }

        // If currently processing, calculate current effective time
        if ($reviewer->started_processing_at) {
            $now = system_now();
            
            // Calculate total elapsed time
            $totalElapsedMinutes = (int) $reviewer->started_processing_at->diffInMinutes($now);
            
            // Calculate non-working day minutes to exclude
            $nonWorkingMinutes = $this->calculateNonWorkingMinutes(
                $reviewer->started_processing_at,
                $now,
                $reviewer
            );
            
            // Current session = elapsed - non-working
            $currentSessionMinutes = max(0, $totalElapsedMinutes - $nonWorkingMinutes);
            
            $totalMinutes = $reviewer->accumulated_processing_minutes + $currentSessionMinutes;
            return max(0, $totalMinutes - $reviewer->total_paused_minutes);
        }

        // Just accumulated time minus pauses
        if ($reviewer->accumulated_processing_minutes > 0) {
            return max(0, $reviewer->accumulated_processing_minutes - $reviewer->total_paused_minutes);
        }

        return null;
    }

    /**
     * Get current processing time status (for ongoing reviews)
     */
    public function getCurrentProcessingStatus(TransactionReviewer $reviewer): ?string
    {
        // If already determined, return it
        if ($reviewer->processing_time_status) {
            return $reviewer->processing_time_status;
        }

        // Calculate current effective time
        $currentMinutes = $this->getEffectiveProcessingMinutes($reviewer);
        if ($currentMinutes === null) {
            return null;
        }

        $expectedMinutes = $reviewer->expected_processing_minutes ?? 30;

        return $currentMinutes > $expectedMinutes ? 'overdue' : 'on_time';
    }

    /**
     * Get total processing time including current session
     */
    public function getTotalProcessingMinutes(TransactionReviewer $reviewer): int
    {
        $total = $reviewer->accumulated_processing_minutes;

        // Add current session time if processing
        if ($reviewer->started_processing_at && !$reviewer->action_taken_at && !$reviewer->is_processing_paused) {
            $now = system_now();
            $totalElapsedMinutes = (int) $reviewer->started_processing_at->diffInMinutes($now);
            
            // Exclude non-working day minutes
            $nonWorkingMinutes = $this->calculateNonWorkingMinutes(
                $reviewer->started_processing_at,
                $now,
                $reviewer
            );
            
            $total += max(0, $totalElapsedMinutes - $nonWorkingMinutes);
        }

        return $total;
    }

    /**
     * Check if reviewer should start processing
     * This happens when they receive the transaction
     */
    public function shouldStartProcessing(TransactionReviewer $reviewer): bool
    {
        return $reviewer->received_status === 'received'
            && !$reviewer->started_processing_at
            && !$reviewer->action_taken_at
            && $reviewer->status === 'pending';
    }

    /**
     * Update processing time for all steps in a transaction
     */
    public function updateTransactionProcessingTime($transaction): void
    {
        $totalProcessingMinutes = 0;
        $stepsOverdue = 0;

        foreach ($transaction->reviewers as $reviewer) {
            if ($reviewer->actual_processing_minutes) {
                $totalProcessingMinutes += $reviewer->actual_processing_minutes;

                if ($reviewer->processing_time_status === 'overdue') {
                    $stepsOverdue++;
                }
            }
        }

        $transaction->update([
            'total_processing_minutes' => $totalProcessingMinutes,
            'steps_overdue' => $stepsOverdue,
            'overall_processing_status' => $stepsOverdue > 0 ? 'overdue' : 'on_time'
        ]);
    }
}

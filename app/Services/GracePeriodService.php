<?php

namespace App\Services;

use App\Models\GracePeriodConfig;
use App\Models\TransactionReviewer;
use App\Services\TimeController;
use Illuminate\Support\Facades\Log;

class GracePeriodService
{
    /**
     * Get grace period configuration for workflow step
     */
    public static function getGracePeriodConfig(
        string $workflowId,
        int $fromDepartmentId,
        int $toDepartmentId,
        ?int $workflowStep = null
    ): ?GracePeriodConfig {
        $query = GracePeriodConfig::where('workflow_id', $workflowId)
            ->where('from_department_id', $fromDepartmentId)
            ->where('to_department_id', $toDepartmentId)
            ->where('is_active', true);

        if ($workflowStep) {
            $query->where(function ($q) use ($workflowStep) {
                $q->where('workflow_step', $workflowStep)
                  ->orWhereNull('workflow_step'); // Fallback to general config
            });
        }

        return $query->orderBy('workflow_step', 'desc')->first();
    }

    /**
     * Set grace period when forwarding to reviewer
     */
    public static function setGracePeriodForReviewer(
        TransactionReviewer $reviewer,
        ?int $gracePeriodMinutes = null
    ): void {
        // Get config if not provided
        if (!$gracePeriodMinutes) {
            $config = self::getGracePeriodConfig(
                $reviewer->transaction->workflow_id,
                $reviewer->transaction->department_id, // Current dept
                $reviewer->department_id, // Next dept
                $reviewer->transaction->current_workflow_step
            );

            // Get from cache or default to 60
            $defaultGracePeriod = cache('default_grace_period_minutes', 60);
            $gracePeriodMinutes = $config?->grace_period_minutes ?? $defaultGracePeriod;
        }

        $forwardedAt = TimeController::now();
        $gracePeriodEndsAt = $forwardedAt->copy()->addMinutes($gracePeriodMinutes);

        $reviewer->update([
            'forwarded_at' => $forwardedAt,
            'grace_period_minutes' => $gracePeriodMinutes,
            'grace_period_ends_at' => $gracePeriodEndsAt,
        ]);

        Log::info('Grace period set for reviewer', [
            'reviewer_id' => $reviewer->id,
            'transaction_code' => $reviewer->transaction->transaction_code,
            'forwarded_at' => $forwardedAt->toDateTimeString(),
            'grace_period_ends_at' => $gracePeriodEndsAt->toDateTimeString(),
            'grace_period_minutes' => $gracePeriodMinutes,
        ]);
    }

    /**
     * Process expired grace periods and auto-receive
     */
    public static function processExpiredGracePeriods(): int
    {
        $now = TimeController::now();
        $autoReceivedCount = 0;

        $expiredReviewers = TransactionReviewer::whereNotNull('grace_period_ends_at')
            ->where('received_status', 'pending')
            ->where('grace_period_ends_at', '<=', $now)
            ->where('auto_received', false)
            ->get();

        foreach ($expiredReviewers as $reviewer) {
            self::autoReceiveReviewer($reviewer);
            $autoReceivedCount++;
        }

        if ($autoReceivedCount > 0) {
            Log::info('Auto-received reviewers after grace period', [
                'count' => $autoReceivedCount,
                'processed_at' => $now->toDateTimeString(),
            ]);
        }

        return $autoReceivedCount;
    }

    /**
     * Auto-receive reviewer after grace period expires
     */
    private static function autoReceiveReviewer(TransactionReviewer $reviewer): void
    {
        $receivedAt = TimeController::now();

        $reviewer->update([
            'received_status' => 'received',
            'received_at' => $receivedAt,
            'auto_received' => true,
            'auto_received_at' => $receivedAt,
            'started_processing_at' => $receivedAt, // Start processing immediately
            'original_started_processing_at' => $receivedAt,
        ]);

        // Calculate due date based on expected processing minutes
        if ($reviewer->expected_processing_minutes) {
            $dueDate = $receivedAt->copy()->addMinutes($reviewer->expected_processing_minutes);
            $reviewer->update(['due_date' => $dueDate]);
        }

        Log::info('Reviewer auto-received after grace period', [
            'reviewer_id' => $reviewer->id,
            'transaction_code' => $reviewer->transaction->transaction_code,
            'forwarded_at' => $reviewer->forwarded_at?->toDateTimeString(),
            'grace_period_ended_at' => $reviewer->grace_period_ends_at?->toDateTimeString(),
            'auto_received_at' => $receivedAt->toDateTimeString(),
            'processing_started_at' => $receivedAt->toDateTimeString(),
        ]);
    }

    /**
     * Check if grace period is still active
     */
    public static function isGracePeriodActive(TransactionReviewer $reviewer): bool
    {
        if (!$reviewer->grace_period_ends_at || $reviewer->received_status !== 'pending') {
            return false;
        }

        return TimeController::now()->lessThan($reviewer->grace_period_ends_at);
    }

    /**
     * Get remaining grace period in minutes
     */
    public static function getRemainingGracePeriod(TransactionReviewer $reviewer): ?int
    {
        if (!self::isGracePeriodActive($reviewer)) {
            return null;
        }

        $remaining = TimeController::now()->diffInMinutes($reviewer->grace_period_ends_at, false);
        return max(0, $remaining);
    }

    /**
     * Recalculate grace periods for all pending reviewers
     * Useful when admin changes the default grace period
     */
    public static function recalculatePendingGracePeriods(): int
    {
        $now = TimeController::now();
        $defaultGracePeriod = cache('default_grace_period_minutes', 60);
        $updatedCount = 0;

        // Get all reviewers with pending receiving status and active grace periods
        $pendingReviewers = TransactionReviewer::whereNotNull('grace_period_ends_at')
            ->whereNotNull('forwarded_at')
            ->where('received_status', 'pending')
            ->where('auto_received', false)
            ->get();

        foreach ($pendingReviewers as $reviewer) {
            // Recalculate grace period end time from forwarded_at
            $newGracePeriodEndsAt = $reviewer->forwarded_at->copy()->addMinutes($defaultGracePeriod);

            // Only update if the new time is different
            if ($newGracePeriodEndsAt->notEqualTo($reviewer->grace_period_ends_at)) {
                $reviewer->update([
                    'grace_period_minutes' => $defaultGracePeriod,
                    'grace_period_ends_at' => $newGracePeriodEndsAt,
                ]);

                Log::info('Recalculated grace period for reviewer', [
                    'reviewer_id' => $reviewer->id,
                    'transaction_code' => $reviewer->transaction->transaction_code,
                    'old_grace_period_ends_at' => $reviewer->grace_period_ends_at?->toDateTimeString(),
                    'new_grace_period_ends_at' => $newGracePeriodEndsAt->toDateTimeString(),
                    'new_grace_period_minutes' => $defaultGracePeriod,
                ]);

                $updatedCount++;
            }
        }

        if ($updatedCount > 0) {
            Log::info('Recalculated grace periods for pending reviewers', [
                'count' => $updatedCount,
                'default_grace_period_minutes' => $defaultGracePeriod,
                'processed_at' => $now->toDateTimeString(),
            ]);
        }

        return $updatedCount;
    }
}

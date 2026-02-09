<?php

namespace App\Services\Transaction;

use App\Models\Transaction;
use App\Models\TransactionReviewer;
use App\Models\User;
use App\Services\ProcessingTimeService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ReviewerActionService
{
    public function __construct(
        protected ProcessingTimeService $processingTimeService
    ) {}

    /**
     * Mark transaction as received by reviewer
     */
    public function markAsReceived(TransactionReviewer $reviewer, User $user): bool
    {
        try {
            DB::beginTransaction();

            $reviewer->update([
                'received_status' => 'received',
                'received_by' => $user->id,
                'received_by_staff_id' => $user->assign_staff_id ?? null,
                'received_at' => system_now(),
            ]);

            // Automatically start processing timer when received
            $this->processingTimeService->startProcessing($reviewer);

            DB::commit();
            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Mark transaction as not received by reviewer
     */
    public function markAsNotReceived(TransactionReviewer $reviewer, User $user, ?string $reason = null): bool
    {
        try {
            DB::beginTransaction();

            $reviewer->update([
                'received_status' => 'not_received',
                'received_by' => $user->id,
                'received_by_staff_id' => $user->assign_staff_id ?? null,
                'received_at' => system_now(),
                'remarks' => $reason,
            ]);

            // Don't start processing if not received
            // Transaction may need to be escalated or reassigned

            DB::commit();
            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Start processing on a received transaction
     * This can be called explicitly by the reviewer or automatically on receive
     */
    public function startProcessing(TransactionReviewer $reviewer): bool
    {
        if (!$reviewer->isReceived()) {
            throw new \Exception('Transaction must be received before processing can start');
        }

        if ($reviewer->started_processing_at && !$reviewer->is_processing_paused) {
            // Already processing
            return false;
        }

        $this->processingTimeService->startProcessing($reviewer);
        return true;
    }

    /**
     * Handle transaction resubmission after return
     * Resume processing timer for the reviewer
     */
    public function handleResubmission(TransactionReviewer $reviewer): bool
    {
        try {
            DB::beginTransaction();

            // If this reviewer was paused due to return, resume processing
            if ($reviewer->is_processing_paused && $reviewer->has_been_returned) {
                $this->processingTimeService->resumeProcessing($reviewer);
            }

            // Reset to pending status if it was in a return state
            if (in_array($reviewer->status, ['re_submit', 'return_to_orginator'])) {
                $reviewer->update([
                    'status' => 'pending',
                    'reviewed_at' => null,
                    'review_return_reason' => null,
                ]);
            }

            DB::commit();
            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Skip a reviewer step
     */
    public function skipReviewer(
        TransactionReviewer $reviewer,
        User $skippedBy,
        string $skipCategory,
        ?string $reason = null
    ): bool {
        try {
            DB::beginTransaction();

            $reviewer->update([
                'status' => 'skipped',
                'was_skipped' => true,
                'skipped_by' => $skippedBy->id,
                'skipped_at' => system_now(),
                'skip_category' => $skipCategory,
                'skip_reason' => $reason,
            ]);

            // Pause processing if it was started
            if ($reviewer->started_processing_at && !$reviewer->action_taken_at) {
                $this->processingTimeService->pauseProcessing($reviewer, 'skipped');
            }

            DB::commit();
            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Return to a skipped step
     */
    public function returnToSkippedStep(
        TransactionReviewer $skippedReviewer,
        User $returnedBy,
        string $returnSource,
        ?string $reason = null
    ): bool {
        try {
            DB::beginTransaction();

            $skippedReviewer->update([
                'status' => 'pending',
                'returned_after_skip' => true,
                'returned_at' => system_now(),
                'return_source' => $returnSource,
                'return_reason' => $reason,
            ]);

            // Resume processing timer if it was paused
            if ($skippedReviewer->is_processing_paused) {
                $this->processingTimeService->resumeProcessing($skippedReviewer);
            } else {
                // If processing never started, start it now
                $this->processingTimeService->startProcessing($skippedReviewer);
            }

            DB::commit();
            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Handle post-completion return to skipped step
     * This is initiated by the originator after workflow completion
     */
    public function handlePostCompletionReturn(
        TransactionReviewer $skippedReviewer,
        User $originUser,
        ?string $reason = null
    ): bool {
        try {
            DB::beginTransaction();

            $skippedReviewer->update([
                'status' => 'pending',
                'returned_after_skip' => true,
                'returned_at' => system_now(),
                'return_source' => 'from_completed_workflow',
                'is_post_completion_return' => true,
                'post_completion_requested_by' => $originUser->id,
                'post_completion_requested_at' => system_now(),
                'post_completion_reason' => $reason,
            ]);

            // Start/resume processing
            if ($skippedReviewer->is_processing_paused) {
                $this->processingTimeService->resumeProcessing($skippedReviewer);
            } else {
                $this->processingTimeService->startProcessing($skippedReviewer);
            }

            // Update transaction status back to in_progress
            $transaction = $skippedReviewer->transaction;
            $transaction->update([
                'transaction_status' => 'in_progress',
                'completed_at' => null, // Clear completion time
            ]);

            DB::commit();
            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Get current processing time details for a reviewer
     */
    public function getProcessingTimeDetails(TransactionReviewer $reviewer): array
    {
        $effectiveMinutes = $this->processingTimeService->getEffectiveProcessingMinutes($reviewer);
        $totalMinutes = $this->processingTimeService->getTotalProcessingMinutes($reviewer);
        $currentStatus = $this->processingTimeService->getCurrentProcessingStatus($reviewer);

        return [
            'original_started_at' => $reviewer->original_started_processing_at?->toDateTimeString(),
            'current_started_at' => $reviewer->started_processing_at?->toDateTimeString(),
            'action_taken_at' => $reviewer->action_taken_at?->toDateTimeString(),
            'accumulated_minutes' => $reviewer->accumulated_processing_minutes,
            'total_paused_minutes' => $reviewer->total_paused_minutes,
            'effective_processing_minutes' => $effectiveMinutes,
            'total_processing_minutes' => $totalMinutes,
            'expected_processing_minutes' => $reviewer->expected_processing_minutes,
            'processing_time_status' => $currentStatus,
            'is_processing_paused' => $reviewer->is_processing_paused,
            'pause_count' => $reviewer->pause_count,
            'has_been_returned' => $reviewer->has_been_returned,
            'pause_history' => $reviewer->pause_history,
        ];
    }

    /**
     * Check if reviewer can take action
     */
    public function canTakeAction(TransactionReviewer $reviewer, User $user): bool
    {
        // Must be the assigned reviewer
        if ($reviewer->reviewer_id !== $user->id) {
            return false;
        }

        // Must be in pending status
        if ($reviewer->status !== 'pending') {
            return false;
        }

        // Must have received the transaction
        if (!$reviewer->isReceived()) {
            return false;
        }

        return true;
    }
}

<?php

namespace App\Actions\TransactionReview;

use App\Helpers\NotificationHelper;
use App\Models\Transaction;
use App\Models\TransactionReviewer;
use App\Models\User;
use App\Services\ProcessingTimeService;
use App\Services\Transaction\WorkflowEngineService;

class ReturnReviewAction
{
    public function __construct(
        protected ProcessingTimeService $processingTimeService,
        protected WorkflowEngineService $workflowEngine
    ) {}

    /**
     * Execute the return to origin action
     * This action returns the transaction to the original creator for resubmission
     */
    public function execute(TransactionReviewer $reviewer, User $user, array $data): void
    {
        // Check if this is a post-completion return review
        if ($reviewer->is_post_completion_return) {
            $this->handlePostCompletionReturnRejection($reviewer, $user, $data);
            return;
        }

        // This action ONLY handles return to origin (submitter)
        // Return to previous step is handled by ReturnToPreviousStepAction
        $approveType = $data['approve_type'];

        // Use ProcessingTimeService to record action taken
        $this->processingTimeService->recordActionTaken($reviewer, 'return_to_origin');

        // Immediately pause processing time since transaction is being returned
        $this->processingTimeService->pauseProcessing($reviewer, 'returned_for_resubmission');

        // Update the reviewer record with re_submit status
        // This status is specifically for returns to origin creator
        $reviewer->update([
            'status' => 're_submit',
            'approve_type' => $approveType,
            'return_type' => 'return_to_originator',
            'reviewed_at' => system_now(),
            'return_reason' => $data['return_reason'] ?? null,
            'return_reason_category' => $data['return_reason_category'],
        ]);

        $transaction = $reviewer->transaction;

        // Update transaction's overall processing status
        $this->processingTimeService->updateTransactionProcessingTime($transaction);

        // Execute workflow reject action which maps to returned_to_X state
        // This allows the transaction to appear in creator's "rejected" tab
        $this->workflowEngine->executeAction(
            $transaction,
            'reject',
            $user,
            $data['return_reason'] ?? null
        );

        // Return transaction back to origin department
        $transaction->update([
            'department_id' => $transaction->origin_department_id,
            'current_workflow_step' => 0, // Reset to beginning
        ]);

        // Refresh transaction
        $transaction->refresh();

        // Notify the origin creator about the return
        $this->notifyOriginCreator(
            $transaction,
            $data['return_reason'] ?? null
        );
    }

    /**
     * Handle return/rejection of a post-completion return review
     * Return back to origin department
     */
    protected function handlePostCompletionReturnRejection(
        TransactionReviewer $reviewer,
        User $user,
        array $data
    ): void {
        $transaction = $reviewer->transaction;

        // Record action
        $this->processingTimeService->recordActionTaken($reviewer, 'return_to_origin');
        $this->processingTimeService->pauseProcessing($reviewer, 'returned_after_skip_review');

        // Update reviewer
        $reviewer->update([
            'status' => 're_submit',
            'return_type' => 'return_to_originator',
            'reviewed_at' => system_now(),
            'return_reason' => $data['return_reason'] ?? null,
            'return_reason_category' => $data['return_reason_category'],
        ]);

        // Return back to origin department
        $transaction->update([
            'transaction_status' => 'completed',
            'receiving_status' => 'pending',
            'department_id' => $transaction->origin_department_id,
            'current_state' => 'returned_from_skipped_review',
        ]);

        // Notify origin
        NotificationHelper::notifyTransactionReturned($transaction, $user, $data['return_reason'] ?? null);
    }

    /**
     * Notify origin creator about the return
     */
    protected function notifyOriginCreator(
        Transaction $transaction,
        ?string $returnReason = null
    ): void {
        // Notify the origin creator that the transaction was returned
        // The transaction state is already set to returned_to_X by workflow engine
        // Creator will see this in their "rejected" tab and can resubmit
        NotificationHelper::notifyTransactionReturned(
            $transaction,
            $transaction->creator,
            $returnReason ?? 'Transaction requires resubmission'
        );
    }

}

<?php

namespace App\Actions\TransactionReview;

use App\Helpers\NotificationHelper;
use App\Models\TransactionReviewer;
use App\Models\TransactionResubmission;
use App\Models\User;
use App\Services\ProcessingTimeService;
use App\Services\Transaction\WorkflowEngineService;

class ResubmitTransactionAction
{
    public function __construct(
        protected ProcessingTimeService $processingTimeService,
        protected WorkflowEngineService $workflowEngine
    ) {}

    /**
     * Execute the resubmit action
     */
    public function execute(TransactionReviewer $reviewer, User $user, array $data = []): void
    {
        // For resubmissions, we always set grace period first
        // This ensures tracking starts with the proper configuration
        \App\Services\GracePeriodService::setGracePeriodForReviewer($reviewer);

        $now = system_now();
        $transaction = $reviewer->transaction;
        $workflow = $transaction->workflow;
        $isOfficeDays = $workflow && $workflow->time_calculation_method === 'office_days';

        // Direct action: mark as received so the reviewer can proceed to decision
        // And mark as approved immediately to signify resubmission from the creator's side
        $updates = [
            'status' => 'approved',
            'approve_type' => 'resubmit',
            'received_status' => 'received',
            'received_at' => $now,
            'received_by' => $user->id,
            'started_processing_at' => $now,
            'action_taken_at' => $now,
            'reviewed_at' => $now,
        ];

        // Set original_started_processing_at only if this is the first time
        if (!$reviewer->original_started_processing_at) {
            $updates['original_started_processing_at'] = $now;
        }

        $reviewer->update($updates);

        // Pause processing time for the creator's iteration
        $this->processingTimeService->pauseProcessing($reviewer, 'resubmitted');
        
        // Update transaction's overall processing status
        $this->processingTimeService->updateTransactionProcessingTime($transaction);

        // Create resubmission record if data is provided
        if (!empty($data['resubmission_category'])) {
            // Find the previous step by looking at the reviewer who rejected it
            $lastRejectedReviewer = $transaction->reviewers()
                ->where('status', 're_submit')
                ->latest('reviewed_at')
                ->first();

            $previousStep = $lastRejectedReviewer ? "Step {$lastRejectedReviewer->iteration_number} - {$lastRejectedReviewer->department->name}" : null;

            TransactionResubmission::create([
                'transaction_id' => $reviewer->transaction_id,
                'reviewer_id' => $user->id,
                'department_id' => $user->department_id,
                'transaction_reviewer_id' => $reviewer->id,
                'previous_step' => $previousStep,
                'resubmission_category' => $data['resubmission_category'],
                'remarks' => $data['remarks'] ?? null,
                'revision_number' => $reviewer->revision_number,
            ]);
        }

        // Find the target reviewer (the one who rejected it) BEFORE executing workflow action
        // because the workflow action will change the state and we need to know who returned it
        $targetReviewer = $transaction->reviewers()
            ->whereIn('status', ['re_submit', 'returned'])
            ->latest('reviewed_at')
            ->first();
            
        // Execute workflow engine action to move standard state (returned_to_X -> pending_Y_review)
        $this->workflowEngine->executeAction(
            $transaction,
            'resubmit',
            $user,
            (!empty($data['resubmission_category']) ? "Category: {$data['resubmission_category']} - " : "") . ($data['remarks'] ?? 'Transaction resubmitted after corrections')
        );

        $transaction->refresh();
        
        // Find the target department we just routed to (sometimes the engine updates it, sometimes not correctly matched, so rely on the reviewer we found)
        $targetDepartmentId = $targetReviewer ? $targetReviewer->department_id : $transaction->department_id;
            
        if ($targetReviewer) {
            $steps = $transaction->workflow_snapshot['steps'] ?? $transaction->workflow->getWorkflowSteps();
            $targetStepConfig = null;
            
            foreach ($steps as $step) {
                if ($step['department_id'] == $targetDepartmentId) {
                    $targetStepConfig = $step;
                    break;
                }
            }

            // Fallback expected processing minutes
            $expectedProcessingMinutes = $targetStepConfig['expected_processing_minutes'] ?? 30;
            $dueDate = system_now()->copy()->addMinutes($expectedProcessingMinutes);
            
            // Create the new incoming reviewer record for the department that rejected it
            // NOTE: selection_type must be NULL so the record appears in PendingReviewsQuery
            // (which filters out non-null selection_type). This reviewer is receiving a
            // resubmitted transaction for re-review, not initiating a return process.
            $newReviewer = TransactionReviewer::create([
                'transaction_id' => $transaction->id,
                'reviewer_id' => $targetReviewer->reviewer_id,
                'department_id' => $targetDepartmentId,
                'requested_by' => $transaction->requested_by,
                // Assign new reviewer status so they see it in their inbox
                'status' => 'pending',
                'received_status' => 'pending',
                'approve_type' => $targetStepConfig['action_type'] ?? 'review',
                'due_date' => $dueDate,
                'expected_processing_minutes' => $expectedProcessingMinutes,
                'iteration_number' => $targetReviewer->iteration_number + 1,
                'revision_number' => $transaction->revision_number,
                'selection_type' => null, // Must be null to appear in pending tab
                'previous_reviewer_id' => $reviewer->reviewer_id, // Who resubmitted it
                'return_source' => 'from_originator', // Marks this as a post-resubmission re-review
            ]);
            
            // Set grace period for auto-receive
            \App\Services\GracePeriodService::setGracePeriodForReviewer($newReviewer);
        }

        // Log the resubmission action
        \App\Models\TransactionLog::create([
            'transaction_id' => $transaction->id,
            'from_state' => $transaction->current_state,
            'to_state' => $transaction->current_state,
            'action' => 'resubmit',
            'action_by' => $user->id,
            'remarks' => "Transaction confirmed for resubmission review (Revision #{$reviewer->revision_number})" . ($isOfficeDays ? ' - Manual receipt confirmation' : ' - Auto-received') . (!empty($data['resubmission_category']) ? " - Category: {$data['resubmission_category']}" : ""),
        ]);

        // Send notification to the assigned reviewer
        $assignedReviewer = $reviewer->reviewer;

        if ($assignedReviewer) {
            NotificationHelper::notifyNewReview($transaction, $assignedReviewer, $reviewer);
        }
    }
}

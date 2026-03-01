<?php

namespace App\Actions\TransactionReview;

use App\Helpers\NotificationHelper;
use App\Models\Transaction;
use App\Models\TransactionReviewer;
use App\Models\User;
use App\Services\GracePeriodService;
use App\Services\ProcessingTimeService;
use App\Services\Transaction\WorkflowEngineService;

class ApproveReviewAction
{
    public function __construct(
        protected ProcessingTimeService $processingTimeService,
        protected WorkflowEngineService $workflowEngine
    ) {}

    /**
     * Execute the approval action
     */
    public function execute(TransactionReviewer $reviewer, User $user, array $data): array
    {
        return \Illuminate\Support\Facades\DB::transaction(function () use ($reviewer, $user, $data) {
            // Process document attachments
            $documentAttachments = [];
            if (!empty($data['document_attachments'])) {
                $documentAttachments = $data['document_attachments'];
            }

            // Add other documents if provided
            if (!empty($data['other_documents'])) {
                $otherDocs = array_map('trim', explode(',', $data['other_documents']));
                $documentAttachments = array_merge($documentAttachments, array_filter($otherDocs));
            }

            // Use ProcessingTimeService to record action taken
            $this->processingTimeService->recordActionTaken($reviewer, 'approve');

            // Update the reviewer record
            $reviewer->update([
                'status' => 'approved',
                'approve_type' => $data['approve_type'],
                'reviewed_at' => system_now(),
                'remarks' => $data['remarks'] ?? null,
                'custom_document_attach' => !empty($documentAttachments) ? $documentAttachments : null,
            ]);

            $transaction = $reviewer->transaction;

            // Check if this is a post-completion return (reviewing a previously skipped step)
            if ($reviewer->is_post_completion_return) {
                return $this->handlePostCompletionReturnApproval($transaction, $reviewer, $user);
            }

            // Update transaction's overall processing status
            $this->processingTimeService->updateTransactionProcessingTime($transaction);

            // Execute the workflow action to move to next department
            $this->workflowEngine->executeAction(
                $transaction,
                'approve',
                $user,
                $data['remarks'] ?? null
            );

            // Refresh transaction to get updated state
            $transaction->refresh();

            // Check if workflow is completed
            $steps = $transaction->workflow_snapshot['steps'] ?? $transaction->workflow->getWorkflowSteps();
            $currentStep = $transaction->current_workflow_step;
            $isLastStep = $currentStep > count($steps) || $transaction->current_state === 'completed';

            if ($isLastStep) {
                // Workflow is completed
                $transaction->update([
                    'transaction_status' => 'completed',
                    'receiving_status' => 'pending',
                    'department_id' => $transaction->origin_department_id,
                    'completed_at' => system_now(),
                ]);
                $transaction->refresh();

                NotificationHelper::notifyTransactionCompleted($transaction);
            } else {
                // Check for return-to-previous workflow
                $returnedReviewer = TransactionReviewer::where('transaction_id', $transaction->id)
                    ->where('status', 'returned')
                    ->whereIn('return_type', ['return_to_previous', 'return_to_specific_step'])
                    ->where('is_processing_paused', true)
                    ->first();

                if ($returnedReviewer) {
                    $this->handleReturnToPreviousWorkflow($transaction, $reviewer, $returnedReviewer, $steps);
                } else {
                    // Normal workflow progression
                    $this->assignNextReviewer($transaction, $reviewer, $reviewer->iteration_number);

                    // Send notification to new reviewer
                    $transaction->refresh();
                    $nextReviewer = $transaction->currentReviewer;
                    if ($nextReviewer && $nextReviewer->reviewer) {
                        NotificationHelper::notifyNewReview($transaction, $nextReviewer->reviewer, $nextReviewer);
                    }
                }
            }

            // Send approval notification
            NotificationHelper::notifyTransactionApproved($transaction, $user);

            return [
                'is_last_step' => $isLastStep,
                'transaction' => $transaction,
            ];
        });
    }

    protected function handleReturnToPreviousWorkflow(
        Transaction $transaction,
        TransactionReviewer $reviewer,
        TransactionReviewer $returnedReviewer,
        array $steps
    ): void {
        $returnStep = null;
        foreach ($steps as $stepIndex => $step) {
            if ($step['department_id'] == $returnedReviewer->department_id) {
                $returnStep = $step;
                break;
            }
        }

        if ($returnStep) {
            $expectedMinutes = $returnStep['expected_processing_minutes'] ?? 30;
            $newReviewer = TransactionReviewer::create([
                'transaction_id' => $transaction->id,
                'reviewer_id' => $returnedReviewer->reviewer_id,
                'department_id' => $returnedReviewer->department_id,
                'requested_by' => $transaction->requested_by ?? $transaction->created_by,
                'status' => 'pending',
                'received_status' => 'pending',
                'due_date' => system_now()->copy()->addMinutes($expectedMinutes),
                'iteration_number' => $reviewer->iteration_number,
                'revision_number' => $reviewer->revision_number,
                'previous_reviewer_id' => $reviewer->reviewer_id,
                'return_source' => null,
                'expected_processing_minutes' => $returnedReviewer->expected_processing_minutes,
                'started_processing_at' => $returnedReviewer->started_processing_at,
                'total_paused_minutes' => $returnedReviewer->total_paused_minutes,
                'pause_count' => $returnedReviewer->pause_count,
                'pause_history' => $returnedReviewer->pause_history,
                'is_processing_paused' => true,
            ]);

            // Mark the returned reviewer as handled to prevent loops
            $returnedReviewer->update(['is_processing_paused' => false]);

            $transaction->update([
                'department_id' => $returnedReviewer->department_id,
            ]);

            $reviewerUser = User::find($returnedReviewer->reviewer_id);
            if ($reviewerUser) {
                NotificationHelper::notifyNewReview($transaction, $reviewerUser, $newReviewer);
            }
        }
    }

    protected function assignNextReviewer(Transaction $transaction, TransactionReviewer $currentReviewer, int $iterationNumber = 1): void
    {
        $workflow = $transaction->workflow;
        $steps = $transaction->workflow_snapshot['steps'] ?? $workflow->getWorkflowSteps();
        $currentStep = $transaction->current_workflow_step;
        $nextStepIndex = $currentStep - 1;

        if (!isset($steps[$nextStepIndex])) {
            return;
        }

        $nextStep = $steps[$nextStepIndex];
        $nextDepartmentId = $nextStep['department_id'];

        $expectedProcessingMinutes = $nextStep['expected_processing_minutes'] ?? 30;
        $dueDate = system_now()->copy()->addMinutes($expectedProcessingMinutes);

        $nextReviewerUser = User::where('department_id', $nextDepartmentId)
            ->where('type', 'Head')
            ->first();

        if ($nextReviewerUser) {
            // Use current transaction revision_number (already incremented if needed)
            $transactionFresh = $transaction->fresh();
            $currentRevision = $transactionFresh->revision_number ?: 1;
            $nextIterationNumber = $iterationNumber > 1 ? $iterationNumber : $currentRevision;

            $newReviewer = TransactionReviewer::create([
                'transaction_id' => $transaction->id,
                'reviewer_id' => $nextReviewerUser->id,
                'department_id' => $nextDepartmentId,
                'requested_by' => $transaction->requested_by,
                'status' => 'pending',
                'approve_type' => $nextStep['action_type'] ?? 'review',
                'received_status' => 'pending',
                'due_date' => $dueDate,
                'expected_processing_minutes' => $expectedProcessingMinutes,
                'iteration_number' => $nextIterationNumber,
                'revision_number' => $currentRevision,
                'previous_reviewer_id' => $currentReviewer->reviewer_id,
            ]);

            // Set grace period for auto-receive
            GracePeriodService::setGracePeriodForReviewer($newReviewer);

            $transaction->update([
                'department_id' => $nextDepartmentId,
            ]);
        }
    }

    /**
     * Handle approval of a post-completion return review
     * After reviewing skipped step, return back to origin department
     */
    protected function handlePostCompletionReturnApproval(
        Transaction $transaction,
        TransactionReviewer $reviewer,
        User $user
    ): array {
        // Mark this reviewer as completed
        $reviewer->update([
            'status' => 'approved',
            'reviewed_at' => system_now(),
        ]);

        // Return transaction back to origin department with completed status
        $transaction->update([
            'transaction_status' => 'completed',
            'receiving_status' => 'pending',
            'department_id' => $transaction->origin_department_id,
            'current_state' => 'completed',
            'completed_at' => system_now(),
        ]);

        // Notify origin department that skipped review is complete
        NotificationHelper::notifyTransactionCompleted($transaction);

        return [
            'is_last_step' => true,
            'transaction' => $transaction,
            'returned_to_origin' => true,
        ];
    }

}

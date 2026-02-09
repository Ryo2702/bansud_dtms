<?php

namespace App\Actions\TransactionReview;

use App\Helpers\NotificationHelper;
use App\Models\Transaction;
use App\Models\TransactionReviewer;
use App\Models\User;
use App\Services\ProcessingTimeService;
use App\Services\Transaction\WorkflowEngineService;

class ReturnToPreviousStepAction
{
    public function __construct(
        protected ProcessingTimeService $processingTimeService,
        protected WorkflowEngineService $workflowEngine
    ) {}

    /**
     * Execute the return to previous step action
     */
    public function execute(TransactionReviewer $reviewer, User $user, array $data): void
    {
        $transaction = $reviewer->transaction;

        // Pause processing and record time spent
        $this->processingTimeService->pauseProcessing($reviewer);

        // Update reviewer status
        $reviewer->update([
            'status' => 'returned',
            'return_type' => 'return_to_previous',
            'reviewed_at' => system_now(),
            'return_reason' => $data['return_reason'],
            'return_reason_category' => $data['return_reason_category'],
        ]);

        // Update transaction processing time
        $this->processingTimeService->updateTransactionProcessingTime($transaction);

        // Get previous step info BEFORE executing workflow action
        $currentStep = $transaction->current_workflow_step;
        $steps = $transaction->workflow_snapshot['steps'] ?? $transaction->workflow->getWorkflowSteps();
        $prevStepIndex = $currentStep - 1;

        if (!isset($steps[$prevStepIndex])) {
            throw new \Exception('Cannot return to previous step. This is the first step.');
        }

        $prevStep = $steps[$prevStepIndex];
        $prevDepartmentName = $prevStep['department_name'];
        $prevDepartmentId = $prevStep['department_id'];
        $sanitizedName = $this->sanitizeDepartmentName($prevDepartmentName);
        $previousState = "pending_{$sanitizedName}_review";

        // Manually update transaction state to previous step
        $transaction->update([
            'current_state' => $previousState,
            'current_workflow_step' => $currentStep - 1,
            'department_id' => $prevDepartmentId,
        ]);

        // Log the return action
        \App\Models\TransactionLog::create([
            'transaction_id' => $transaction->id,
            'from_state' => $reviewer->transaction->current_state,
            'to_state' => $previousState,
            'action' => 'return_to_previous',
            'action_by' => $user->id,
            'remarks' => $data['return_reason'],
        ]);

        // Refresh transaction
        $transaction->refresh();

        // Assign to previous reviewer (creates new pending reviewer)
        $this->assignPreviousReviewer($transaction, $reviewer);

        // Send notification
        $transaction->refresh();
        $previousReviewer = $transaction->currentReviewer;
        if ($previousReviewer && $previousReviewer->reviewer) {
            NotificationHelper::notifyTransactionReturnedToPrevious($transaction, $previousReviewer->reviewer, $user, $data['return_reason']);
        }
    }

    /**
     * Sanitize department name for state naming
     */
    protected function sanitizeDepartmentName(string $name): string
    {
        return strtolower(str_replace([' ', '/', '-', '&', ',', '.', '(', ')'], '_', trim($name)));
    }

    protected function assignPreviousReviewer(Transaction $transaction, TransactionReviewer $currentReviewer): void
    {
        $workflow = $transaction->workflow;
        $steps = $transaction->workflow_snapshot['steps'] ?? $workflow->getWorkflowSteps();
        $currentStep = $transaction->current_workflow_step;
        $prevStepIndex = $currentStep - 1;

        if (!isset($steps[$prevStepIndex])) {
            throw new \Exception('Cannot return to previous step. This is the first step.');
        }

        $prevStep = $steps[$prevStepIndex];
        $prevDepartmentId = $prevStep['department_id'];

        $expectedProcessingMinutes = $prevStep['expected_processing_minutes'] ?? 30;
        $dueDate = system_now()->copy()->addMinutes($expectedProcessingMinutes);

        // Find previous reviewer
        $prevReviewerUser = null;

        if ($currentReviewer->previous_reviewer_id) {
            $prevReviewerUser = User::find($currentReviewer->previous_reviewer_id);
        }

        if (!$prevReviewerUser) {
            $prevReviewerUser = User::where('department_id', $prevDepartmentId)
                ->where('type', 'Head')
                ->first();
        }

        if ($prevReviewerUser) {
            $newReviewer = TransactionReviewer::create([
                'transaction_id' => $transaction->id,
                'reviewer_id' => $prevReviewerUser->id,
                'department_id' => $prevReviewerUser->department_id,
                'requested_by' => $transaction->requested_by,
                'status' => 'pending',
                'received_status' => 'pending',
                'approve_type' => $prevStep['action_type'] ?? 'review',
                'due_date' => $dueDate,
                'expected_processing_minutes' => $expectedProcessingMinutes,
                'iteration_number' => $transaction->revision_number ?: 1, // Use transaction's revision number
                'previous_reviewer_id' => $currentReviewer->reviewer_id,
                'return_source' => 'from_next_step',
            ]);

            $transaction->update([
                'department_id' => $prevReviewerUser->department_id,
            ]);
        }
    }

}

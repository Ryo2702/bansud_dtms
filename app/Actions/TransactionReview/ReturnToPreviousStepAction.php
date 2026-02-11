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

        // Find previous reviewer - look for the last approved reviewer from the target department
        $prevReviewerUser = null;

        // First, try to find the actual reviewer who last processed this step
        // by looking at the reviewer history for this transaction at the previous department
        $previousDeptReviewer = TransactionReviewer::where('transaction_id', $transaction->id)
            ->where('department_id', $prevDepartmentId)
            ->where('status', 'approved')
            ->latest('reviewed_at')
            ->first();

        if ($previousDeptReviewer) {
            $prevReviewerUser = User::find($previousDeptReviewer->reviewer_id);
        }

        // If not found, fall back to department head
        if (!$prevReviewerUser) {
            $prevReviewerUser = User::where('department_id', $prevDepartmentId)
                ->where('type', 'Head')
                ->first();
        }

        if ($prevReviewerUser) {
            // Find who the previous reviewer should reference (the one before them in the workflow)
            // This should be whoever approved before the previous step
            $evenEarlierReviewer = null;
            if ($prevStepIndex > 0) {
                $evenEarlierStepIndex = $prevStepIndex - 1;
                if (isset($steps[$evenEarlierStepIndex])) {
                    $evenEarlierDeptId = $steps[$evenEarlierStepIndex]['department_id'];
                    $evenEarlierReviewer = TransactionReviewer::where('transaction_id', $transaction->id)
                        ->where('department_id', $evenEarlierDeptId)
                        ->where('status', 'approved')
                        ->latest('reviewed_at')
                        ->first();
                }
            }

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
                'iteration_number' => ($currentReviewer->iteration_number ?? 1) + 1, // Increment from current reviewer
                'previous_reviewer_id' => $evenEarlierReviewer ? $evenEarlierReviewer->reviewer_id : null,
                'return_source' => 'from_next_step',
            ]);

            // Set grace period for auto-receive
            \App\Services\GracePeriodService::setGracePeriodForReviewer($newReviewer);

            $transaction->update([
                'department_id' => $prevReviewerUser->department_id,
            ]);
        }
    }

}

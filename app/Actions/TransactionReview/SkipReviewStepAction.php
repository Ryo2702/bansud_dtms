<?php

namespace App\Actions\TransactionReview;

use App\Helpers\NotificationHelper;
use App\Models\Transaction;
use App\Models\TransactionReviewer;
use App\Models\User;
use App\Services\ProcessingTimeService;
use App\Services\Transaction\WorkflowEngineService;

class SkipReviewStepAction
{
    public function __construct(
        protected ProcessingTimeService $processingTimeService,
        protected WorkflowEngineService $workflowEngine
    ) {}

    /**
     * Execute the skip action
     */
    public function execute(TransactionReviewer $reviewer, User $user, array $data): void
    {
        $transaction = $reviewer->transaction;

        // Record skip action
        $this->processingTimeService->recordActionTaken($reviewer, 'skip');

        // Update reviewer record
        $reviewer->update([
            'status' => 'skipped',
            'reviewed_at' => system_now(),
            'skip_reason' => $data['skip_reason'],
            'skip_category' => $data['skip_category'],
            'reviewed_by' => $user->id,
        ]);

        // Update transaction processing time
        $this->processingTimeService->updateTransactionProcessingTime($transaction);

        // Log the skip action in transaction logs
        \App\Models\TransactionLog::create([
            'transaction_id' => $transaction->id,
            'from_state' => $transaction->current_state,
            'to_state' => $transaction->current_state, // State doesn't change, just step progresses
            'action' => 'skip',
            'action_by' => $user->id,
            'remarks' => "Step skipped: {$data['skip_category']} - {$data['skip_reason']}",
        ]);

        // Progress to next step
        $this->progressToNextStep($transaction, $reviewer);

        // Send notification to next reviewer
        $transaction->refresh();
        $nextReviewer = $transaction->currentReviewer;
        if ($nextReviewer && $nextReviewer->reviewer) {
            NotificationHelper::notifyNewReview($transaction, $nextReviewer->reviewer, $nextReviewer);
        }
    }

    protected function progressToNextStep(Transaction $transaction, TransactionReviewer $currentReviewer): void
    {
        $workflow = $transaction->workflow;
        $steps = $transaction->workflow_snapshot['steps'] ?? $workflow->getWorkflowSteps();
        $currentStep = $transaction->current_workflow_step;

        // Increment to next step
        $nextStepNumber = $currentStep + 1;

        // Check if we've reached the end
        if ($nextStepNumber > count($steps)) {
            // Last step - mark as completed
            $transaction->update([
                'current_state' => 'completed',
                'transaction_status' => 'completed',
                'completed_at' => system_now(),
                'current_workflow_step' => $nextStepNumber,
            ]);
            return;
        }

        // Get next step (steps are 0-indexed, but step numbers are 1-indexed)
        $nextStepIndex = $nextStepNumber - 1;
        $nextStep = $steps[$nextStepIndex];
        $nextDepartmentId = $nextStep['department_id'];
        $nextDepartment = \App\Models\Department::find($nextDepartmentId);

        // Update transaction state and step
        $departmentName = strtolower(str_replace(' ', '_', $nextDepartment->name));
        $nextState = "pending_{$departmentName}_review";

        $transaction->update([
            'current_state' => $nextState,
            'current_workflow_step' => $nextStepNumber,
            'department_id' => $nextDepartmentId,
        ]);

        // Create next reviewer record
        $this->assignNextReviewer($transaction, $currentReviewer, $nextStep, $nextDepartmentId);
    }

    protected function assignNextReviewer(Transaction $transaction, TransactionReviewer $currentReviewer, array $nextStep, int $nextDepartmentId): void
    {
        $expectedProcessingMinutes = $nextStep['expected_processing_minutes'] ?? 30;
        $dueDate = $this->calculateDueDateFromMinutes($expectedProcessingMinutes);

        $nextReviewerUser = User::where('department_id', $nextDepartmentId)
            ->where('type', 'Head')
            ->first();

        if ($nextReviewerUser) {
            $nextIterationNumber = $currentReviewer->iteration_number > 1
                ? $currentReviewer->iteration_number
                : $transaction->revision_number;

            TransactionReviewer::create([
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
                'previous_reviewer_id' => $currentReviewer->reviewer_id,
            ]);
        }
    }

    protected function calculateDueDateFromMinutes(int $minutes, ?\Carbon\Carbon $startDate = null): \Carbon\Carbon
    {
        $date = $startDate ?? system_now();
        return $date->copy()->addMinutes($minutes);
    }
}

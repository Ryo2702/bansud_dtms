<?php

namespace App\Actions\TransactionReview;

use App\Helpers\NotificationHelper;
use App\Models\Transaction;
use App\Models\TransactionReviewer;
use App\Models\User;
use App\Services\ProcessingTimeService;
use App\Services\Transaction\WorkflowEngineService;

class RejectReviewAction
{
    public function __construct(
        protected ProcessingTimeService $processingTimeService,
        protected WorkflowEngineService $workflowEngine
    ) {}

    /**
     * Execute the rejection action
     */
    public function execute(TransactionReviewer $reviewer, User $user, array $data): void
    {
        // Use ProcessingTimeService to record action taken
        $this->processingTimeService->recordActionTaken($reviewer, 'reject');

        // Update the reviewer record
        $reviewer->update([
            'status' => 'rejected',
            'approve_type' => $data['approve_type'],
            'reviewed_at' => now(),
            'rejection_reason' => $data['rejection_reason'] ?? null,
            'rejection_reason_category' => $data['rejection_reason_category'],
        ]);

        $transaction = $reviewer->transaction;

        // Update transaction's overall processing status
        $this->processingTimeService->updateTransactionProcessingTime($transaction);

        // Execute workflow action to return to previous step
        $this->workflowEngine->executeAction(
            $transaction,
            'reject',
            $user,
            $data['rejection_reason'] ?? null
        );

        // Refresh transaction
        $transaction->refresh();

        // Assign to previous reviewer for resubmission
        $this->assignPreviousReviewer(
            $transaction,
            $reviewer,
            $data['resubmission_deadline'] ?? null
        );

        // Send notification
        NotificationHelper::notifyTransactionRejected($transaction, $user, $data['rejection_reason'] ?? null);
    }

    protected function assignPreviousReviewer(
        Transaction $transaction,
        TransactionReviewer $currentReviewer,
        ?string $resubmissionDeadline = null
    ): void {
        $workflow = $transaction->workflow;
        $steps = $transaction->workflow_snapshot['steps'] ?? $workflow->getWorkflowSteps();
        $currentStep = $transaction->current_workflow_step;
        $prevStepIndex = $currentStep - 1;

        if (!isset($steps[$prevStepIndex])) {
            return;
        }

        $prevStep = $steps[$prevStepIndex];
        $prevDepartmentId = $prevStep['department_id'];

        $dueDate = $resubmissionDeadline
            ? \Carbon\Carbon::parse($resubmissionDeadline)
            : $this->calculateDueDate(
                $prevStep['process_time_value'] ?? 3,
                $prevStep['process_time_unit'] ?? 'days'
            );

        $prevReviewerUser = null;

        if ($currentReviewer->previous_reviewer_id) {
            $prevReviewerUser = User::find($currentReviewer->previous_reviewer_id);
        }

        if (!$prevReviewerUser) {
            $prevReviewerUser = User::where('department_id', $prevDepartmentId)
                ->where('type', 'Head')
                ->first();
        }

        if (!$prevReviewerUser) {
            $prevReviewerUser = $transaction->creator;
        }

        if ($prevReviewerUser) {
            $newReviewer = TransactionReviewer::create([
                'transaction_id' => $transaction->id,
                'reviewer_id' => $prevReviewerUser->id,
                'department_id' => $prevReviewerUser->department_id,
                'requested_by' => $transaction->requested_by,
                'status' => 'pending',
                'action_type' => $prevStep['action_type'] ?? 'review',
                'due_date' => $dueDate,
                'iteration_number' => ($currentReviewer->iteration_number ?? 1) + 1,
                'previous_reviewer_id' => $currentReviewer->reviewer_id,
            ]);

            $transaction->update([
                'department_id' => $prevReviewerUser->department_id,
            ]);

            NotificationHelper::notifyNewReview($transaction, $prevReviewerUser, $newReviewer);
        }
    }

    protected function calculateDueDate(int $value, string $unit, ?\Carbon\Carbon $startDate = null): \Carbon\Carbon
    {
        $date = $startDate ?? now();

        return match($unit) {
            'minutes' => $date->copy()->addMinutes($value),
            'hours' => $date->copy()->addHours($value),
            'days' => $date->copy()->addDays($value),
            'weeks' => $date->copy()->addWeeks($value),
            default => $date->copy()->addDays($value),
        };
    }
}

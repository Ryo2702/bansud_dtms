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
            'reviewed_at' => now(),
            'return_reason' => $data['return_reason'],
            'return_reason_category' => $data['return_reason_category'],
        ]);

        // Update transaction processing time
        $this->processingTimeService->updateTransactionProcessingTime($transaction);

        // Execute workflow action
        $this->workflowEngine->executeAction(
            $transaction,
            'return_to_previous',
            $user,
            $data['return_reason']
        );

        // Refresh transaction
        $transaction->refresh();

        // Assign to previous reviewer
        $this->assignPreviousReviewer($transaction, $reviewer);

        // Send notification
        $transaction->refresh();
        $previousReviewer = $transaction->currentReviewer;
        if ($previousReviewer && $previousReviewer->reviewer) {
            NotificationHelper::notifyTransactionReturned($transaction, $previousReviewer->reviewer, $data['return_reason']);
        }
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

        $processTimeValue = $prevStep['process_time_value'] ?? 3;
        $processTimeUnit = $prevStep['process_time_unit'] ?? 'days';
        $dueDate = $this->calculateDueDate($processTimeValue, $processTimeUnit);
        $expectedProcessingMinutes = $this->calculateExpectedProcessingMinutes($processTimeValue, $processTimeUnit);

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
                'iteration_number' => $currentReviewer->iteration_number,
                'previous_reviewer_id' => $currentReviewer->reviewer_id,
                'return_source' => 'next_step',
            ]);

            $transaction->update([
                'department_id' => $prevReviewerUser->department_id,
            ]);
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

    protected function calculateExpectedProcessingMinutes(int $value, string $unit): int
    {
        return match ($unit) {
            'minutes' => $value,
            'hours' => $value * 60,
            'days' => $value * 1440,
            'weeks' => $value * 10080,
            default => $value * 1440,
        };
    }
}

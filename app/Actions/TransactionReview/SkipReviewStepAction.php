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
            'reviewed_at' => now(),
            'skip_reason' => $data['skip_reason'],
            'skip_category' => $data['skip_category'],
        ]);

        // Update transaction processing time
        $this->processingTimeService->updateTransactionProcessingTime($transaction);

        // Execute workflow skip action
        $this->workflowEngine->executeAction(
            $transaction,
            'skip',
            $user,
            $data['skip_reason']
        );

        // Refresh transaction
        $transaction->refresh();

        // Assign next reviewer
        $this->assignNextReviewer($transaction, $reviewer, $reviewer->iteration_number);

        // Send notification
        $transaction->refresh();
        $nextReviewer = $transaction->currentReviewer;
        if ($nextReviewer && $nextReviewer->reviewer) {
            NotificationHelper::notifyNewReview($transaction, $nextReviewer->reviewer, $nextReviewer);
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

        $processTimeValue = $nextStep['process_time_value'] ?? 3;
        $processTimeUnit = $nextStep['process_time_unit'] ?? 'days';
        $dueDate = $this->calculateDueDate($processTimeValue, $processTimeUnit);
        $expectedProcessingMinutes = $this->calculateExpectedProcessingMinutes($processTimeValue, $processTimeUnit);

        $nextReviewerUser = User::where('department_id', $nextDepartmentId)
            ->where('type', 'Head')
            ->first();

        if ($nextReviewerUser) {
            $nextIterationNumber = $iterationNumber > 1 ? $iterationNumber : $transaction->revision_number;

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

            $transaction->update([
                'department_id' => $nextDepartmentId,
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

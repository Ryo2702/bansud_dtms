<?php

namespace App\Traits\TransactionReview;

use App\Models\TransactionReviewer;
use App\Models\User;

trait HandlesOfficeDaysAutoUpdate
{
    /**
     * Auto-update received_status for office_days workflows
     * NOTE: This method should only update expected processing times, NOT auto-confirm receipt
     */
    protected function autoUpdateOfficeDaysReview(TransactionReviewer $reviewer, User $user): void
    {
        // Only update expected processing minutes if already received
        if ($reviewer->received_status === 'received' &&
            $reviewer->transaction->workflow &&
            $reviewer->transaction->workflow->time_calculation_method === 'office_days') {

            $transaction = $reviewer->transaction;
            $steps = $transaction->workflow_snapshot['steps'] ?? $transaction->workflow->getWorkflowSteps();
            $currentStepIndex = max(0, ($transaction->current_workflow_step ?? 1) - 1);
            $currentStep = $steps[$currentStepIndex] ?? null;

            if ($currentStep && !$reviewer->expected_processing_minutes) {
                $processTimeValue = $currentStep['process_time_value'] ?? 3;
                $processTimeUnit = $currentStep['process_time_unit'] ?? 'days';
                $expectedProcessingMinutes = $this->calculateExpectedProcessingMinutes($processTimeValue, $processTimeUnit);
                $reviewer->update(['expected_processing_minutes' => $expectedProcessingMinutes]);
            }
        }
    }

    /**
     * Start processing timer if not already started
     */
    protected function startProcessingTimerIfNeeded(TransactionReviewer $reviewer): void
    {
        if ($reviewer->received_status === 'received' && !$reviewer->started_processing_at) {
            $reviewer->update(['started_processing_at' => now()]);
        }
    }
}

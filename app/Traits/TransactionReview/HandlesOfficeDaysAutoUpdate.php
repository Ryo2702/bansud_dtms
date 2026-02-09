<?php

namespace App\Traits\TransactionReview;

use App\Models\TransactionReviewer;
use App\Models\User;

trait HandlesOfficeDaysAutoUpdate
{
    /**
     * Auto-update expected processing times for office_days workflows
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
                $expectedProcessingMinutes = $currentStep['expected_processing_minutes'] ?? 30;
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
            $reviewer->update(['started_processing_at' => system_now()]);
        }
    }
}

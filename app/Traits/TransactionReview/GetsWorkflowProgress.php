<?php

namespace App\Traits\TransactionReview;

use App\Models\Transaction;
use App\Models\User;

trait GetsWorkflowProgress
{
    /**
     * Get next reviewer information for the transaction
     */
    protected function getNextReviewerInfo(Transaction $transaction): array
    {
        $steps = $transaction->workflow_snapshot['steps'] ?? $transaction->workflow->getWorkflowSteps();
        $currentStep = $transaction->current_workflow_step;
        $isLastStep = $currentStep > count($steps);

        $nextReviewer = null;
        $nextReviewerRecord = null;

        if (!$isLastStep && $currentStep < count($steps)) {
            $nextStep = $steps[$currentStep];
            $nextDepartmentId = $nextStep['department_id'];

            $nextReviewer = User::where('department_id', $nextDepartmentId)
                ->where(function($q) {
                    $q->where('type', 'Head')->orWhere('type', 'Staff');
                })
                ->first();

            if ($nextReviewer) {
                $nextReviewerRecord = $transaction->reviewers()
                    ->where('reviewer_id', $nextReviewer->id)
                    ->where('status', 'pending')
                    ->first();
            }
        }

        return [
            'next_reviewer' => $nextReviewer,
            'next_reviewer_record' => $nextReviewerRecord,
            'is_last_step' => $isLastStep,
        ];
    }
}

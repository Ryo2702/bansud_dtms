<?php

namespace App\Actions\TransactionReview;

use App\Helpers\NotificationHelper;
use App\Models\TransactionReviewer;
use App\Models\User;

class ResubmitTransactionAction
{
    /**
     * Execute the resubmit action
     */
    public function execute(TransactionReviewer $reviewer, User $user): void
    {
        // For office_days workflows, do NOT auto-receive
        // Reviewer must manually confirm receipt, especially on non-working days
        $workflow = $reviewer->transaction->workflow;
        $isOfficeDays = $workflow && $workflow->time_calculation_method === 'office_days';

        if ($isOfficeDays) {
            // Keep as pending for office_days workflows
            $updates = [
                'status' => 'pending',
                'received_status' => 'pending',
            ];

            $reviewer->update($updates);

            // Set grace period for office_days workflows
            \App\Services\GracePeriodService::setGracePeriodForReviewer($reviewer);
        } else {
            // For regular workflows, set grace period first before auto-receive
            // This ensures resubmissions are tracked with grace period
            \App\Services\GracePeriodService::setGracePeriodForReviewer($reviewer);

            // Auto-receive for other calculation methods
            $now = system_now();

            $updates = [
                'status' => 'pending',
                'received_status' => 'received',
                'received_at' => $now,
                'received_by' => $user->id,
                'started_processing_at' => $now,
            ];

            // Set original_started_processing_at only if this is the first time
            if (!$reviewer->original_started_processing_at) {
                $updates['original_started_processing_at'] = $now;
            }

            $reviewer->update($updates);
        }

        // Send notification to the assigned reviewer
        $transaction = $reviewer->transaction;
        $assignedReviewer = $reviewer->reviewer;

        if ($assignedReviewer) {
            NotificationHelper::notifyNewReview($transaction, $assignedReviewer, $reviewer);
        }
    }
}

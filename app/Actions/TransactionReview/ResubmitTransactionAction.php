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
        // For resubmissions, we always set grace period first
        // This ensures tracking starts with the proper configuration
        \App\Services\GracePeriodService::setGracePeriodForReviewer($reviewer);

        $now = system_now();
        $workflow = $reviewer->transaction->workflow;
        $isOfficeDays = $workflow && $workflow->time_calculation_method === 'office_days';

        // Direct action: mark as received so the reviewer can proceed to decision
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

        // Log the resubmission action
        $transaction = $reviewer->transaction;
        \App\Models\TransactionLog::create([
            'transaction_id' => $transaction->id,
            'from_state' => $transaction->current_state,
            'to_state' => $transaction->current_state,
            'action' => 'resubmit',
            'action_by' => $user->id,
            'remarks' => "Transaction confirmed for resubmission review (Revision #{$reviewer->revision_number})" . ($isOfficeDays ? ' - Manual receipt confirmation' : ' - Auto-received'),
        ]);

        // Send notification to the assigned reviewer
        $assignedReviewer = $reviewer->reviewer;

        if ($assignedReviewer) {
            NotificationHelper::notifyNewReview($transaction, $assignedReviewer, $reviewer);
        }
    }
}

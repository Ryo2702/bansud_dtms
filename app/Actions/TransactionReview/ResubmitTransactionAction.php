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
        // Mark as received and ready for review
        $updates = [
            'received_status' => 'received',
            'received_at' => now(),
            'received_by' => $user->id,
            'started_processing_at' => now(), // Start processing timer
        ];

        $reviewer->update($updates);

        // Send notification to the assigned reviewer
        $transaction = $reviewer->transaction;
        $assignedReviewer = $reviewer->reviewer;

        if ($assignedReviewer) {
            NotificationHelper::notifyNewReview($transaction, $assignedReviewer, $reviewer);
        }
    }
}

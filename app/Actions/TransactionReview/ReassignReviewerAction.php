<?php

namespace App\Actions\TransactionReview;

use App\Helpers\NotificationHelper;
use App\Models\TransactionReviewer;
use App\Models\User;

class ReassignReviewerAction
{
    /**
     * Execute the reassign reviewer action
     */
    public function execute(TransactionReviewer $reviewer, array $data): void
    {
        $newReviewerId = $data['reviewer_id'];
        $newReviewer = User::findOrFail($newReviewerId);

        $reviewer->update([
            'reviewer_id' => $newReviewerId,
            'department_id' => $newReviewer->department_id,
        ]);

        // Send notification to new reviewer
        NotificationHelper::notifyNewReview($reviewer->transaction, $newReviewer, $reviewer);
    }
}

<?php

namespace App\Traits\TransactionReview;

use App\Models\TransactionReviewer;
use App\Models\User;

trait ValidatesReviewerAuthorization
{
    /**
     * Check if user is authorized to review this transaction
     */
    protected function authorizeReviewer(User $user, TransactionReviewer $reviewer): void
    {
        if (!$user->isAdmin() && $reviewer->reviewer_id !== $user->id) {
            abort(403, 'You are not authorized to review this transaction.');
        }
    }

    /**
     * Check if review is still pending
     */
    protected function ensureReviewIsPending(TransactionReviewer $reviewer): bool
    {
        return $reviewer->status === 'pending';
    }

    /**
     * Check if transaction has been received
     */
    protected function ensureTransactionReceived(TransactionReviewer $reviewer): bool
    {
        return $reviewer->received_status === 'received';
    }

    /**
     * Check if today is a non-working day for office_days workflows
     */
    protected function checkNonWorkingDay(TransactionReviewer $reviewer): bool
    {
        $workflow = $reviewer->transaction->workflow;

        if ($workflow && $workflow->time_calculation_method === 'office_days') {
            return isNonWorkingDay();
        }

        return false;
    }
}

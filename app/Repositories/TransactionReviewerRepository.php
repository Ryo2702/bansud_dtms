<?php

namespace App\Repositories;

use App\Models\Transaction;
use App\Models\TransactionReviewer;
use App\Models\User;
use Illuminate\Support\Collection;

class TransactionReviewerRepository
{
    /**
     * Find the first Head or Staff user belonging to the given department.
     */
    public function findDepartmentReviewerUser(int $departmentId): ?User
    {
        return User::where('department_id', $departmentId)
            ->where(function ($q) {
                $q->where('type', 'Head')->orWhere('type', 'Staff');
            })
            ->first();
    }

    /**
     * Find an existing pending reviewer record for the given transaction and reviewer user.
     */
    public function findPendingReviewerForTransaction(Transaction $transaction, int $reviewerUserId): ?TransactionReviewer
    {
        return $transaction->reviewers()
            ->where('reviewer_id', $reviewerUserId)
            ->where('status', 'pending')
            ->first();
    }

    /**
     * Get all approved reviewers that are valid return targets for the given reviewer.
     * A valid target is one that was approved before the current reviewer in the flow.
     */
    public function getAvailableReturnTargets(TransactionReviewer $reviewer): Collection
    {
        return $reviewer->transaction->reviewers()
            ->where('status', 'approved')
            ->where(function ($query) use ($reviewer) {
                $query->where('revision_number', '<', $reviewer->revision_number)
                    ->orWhere(function ($q) use ($reviewer) {
                        $q->where('revision_number', '=', $reviewer->revision_number)
                          ->where('created_at', '<', $reviewer->created_at);
                    });
            })
            ->where('id', '!=', $reviewer->id)
            ->with(['reviewer', 'department'])
            ->get();
    }

    /**
     * Find a specific reviewer by ID that belongs to the given transaction.
     */
    public function findReviewerForTransaction(int $reviewerId, int $transactionId): ?TransactionReviewer
    {
        return TransactionReviewer::where('id', $reviewerId)
            ->where('transaction_id', $transactionId)
            ->first();
    }

    /**
     * Get all reviewers for a transaction ordered by step and creation time.
     */
    public function getOrderedReviewersForTransaction(Transaction $transaction): Collection
    {
        return $transaction->reviewers()
            ->with(['reviewer', 'department'])
            ->orderBy('revision_number')
            ->orderBy('created_at')
            ->get();
    }
}

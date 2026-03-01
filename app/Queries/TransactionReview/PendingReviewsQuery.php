<?php

namespace App\Queries\TransactionReview;

use App\Models\TransactionReviewer;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class PendingReviewsQuery
{
    /**
     * Build the pending reviews query
     */
    public function get(User $user, array $filters = []): Builder
    {
        $query = TransactionReviewer::with([
            'transaction.workflow',
            'transaction.creator',
            'transaction.requester',
            'transaction.requestedByStaff',
            'transaction.department',
            'transaction.originDepartment',
            'department',
            'receivedBy',
            'previousReviewer',
            'previousReviewer.department'
        ]);

        // Only filter by reviewer if not admin
        if (!$user->isAdmin()) {
            $query->forReviewer($user->id);
        }

        $query->where('status', 'pending')
            // Exclude reviewer records created as part of a return process (returned-to-origin,
            // returned-to-previous, etc.). Those belong in the Returned tab, not Pending.
            ->whereNull('transaction_reviewers.selection_type')
            ->whereHas('transaction', function($q) {
                $q->where('transaction_status', '!=', 'cancelled')
                  // Only show reviewer records whose department matches the transaction's CURRENT
                  // active department. This eliminates stale 'pending' records from previous
                  // return/revision cycles where the transaction has since moved on.
                  ->whereColumn('transactions.department_id', 'transaction_reviewers.department_id');
            })
            // Secondary safety net for legacy/corrupt data: if the same reviewer has multiple
            // pending records for the same transaction, only show the most recent one (highest id).
            ->whereRaw('transaction_reviewers.id = (
                SELECT MAX(tr_inner.id)
                FROM transaction_reviewers tr_inner
                WHERE tr_inner.transaction_id = transaction_reviewers.transaction_id
                  AND tr_inner.reviewer_id    = transaction_reviewers.reviewer_id
                  AND tr_inner.status         = \'pending\'
            )');

        $this->applyFilters($query, $filters);

        return $query;
    }

    /**
     * Apply filters to the query
     */
    protected function applyFilters(Builder $query, array $filters): void
    {
        if (!empty($filters['transaction_code'])) {
            $query->whereHas('transaction', function ($q) use ($filters) {
                $q->where('transaction_code', 'like', '%' . $filters['transaction_code'] . '%');
            });
        }

        if (!empty($filters['transaction_type'])) {
            $query->whereHas('transaction.workflow.transactionType', function ($q) use ($filters) {
                $q->where('name', 'like', '%' . $filters['transaction_type'] . '%');
            });
        }

        if (!empty($filters['workflow_id'])) {
            $query->whereHas('transaction', function ($q) use ($filters) {
                $q->where('workflow_id', 'like', '%' . $filters['workflow_id'] . '%');
            });
        }

        if (!empty($filters['date_from'])) {
            $query->whereDate('transaction_reviewers.created_at', '>=', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $query->whereDate('transaction_reviewers.created_at', '<=', $filters['date_to']);
        }
    }

    /**
     * Auto-update expected processing times for office_days workflows
     * NOTE: This should NOT auto-confirm receipt. Reviewers must manually confirm receipt.
     */
    public function autoUpdateOfficeDaysReviews($reviews, User $user): void
    {
        foreach ($reviews as $review) {
            // Only update expected processing minutes if already received
            if ($review->received_status === 'received' &&
                $review->transaction->workflow &&
                $review->transaction->workflow->time_calculation_method === 'office_days') {

                $transaction = $review->transaction;
                $steps = $transaction->workflow_snapshot['steps'] ?? $transaction->workflow->getWorkflowSteps();
                $currentStepIndex = max(0, ($transaction->current_workflow_step ?? 1) - 1);
                $currentStep = $steps[$currentStepIndex] ?? null;

                if ($currentStep && !$review->expected_processing_minutes) {
                    $expectedProcessingMinutes = $currentStep['expected_processing_minutes'] ?? 30;
                    $review->update(['expected_processing_minutes' => $expectedProcessingMinutes]);
                }
            }
        }
    }
}

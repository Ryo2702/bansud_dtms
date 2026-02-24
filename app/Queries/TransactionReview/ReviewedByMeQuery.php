<?php

namespace App\Queries\TransactionReview;

use App\Models\TransactionReviewer;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class ReviewedByMeQuery
{
    /**
     * Build the reviewed by me query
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
            'transaction.transactionType',
            'department',
            'receivedBy',
            'receivedByStaff',
            'previousReviewer',
            'previousReviewer.department'
        ]);

        // Only filter by reviewer if not admin
        if (!$user->isAdmin()) {
            $query->forReviewer($user->id);
        }

        $query->where('status', 'approved')
            ->whereHas('transaction', function($q) {
                // Exclude transactions currently in returned-to-previous-step state.
                // Those belong to the "Returned" tab, not "Reviewed".
                $q->where(function($q2) {
                    $q2->whereNull('current_state')
                       ->orWhere('current_state', 'not like', 'returned_to_%')
                       ->orWhere('current_state', 'returned_to_origin')
                       ->orWhereHas('reviewers', function($inner) {
                           $inner->where('status', 'pending')
                                 ->where('selection_type', 'origin');
                       });
                });
            });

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
     * Filter to keep only the latest review per transaction
     */
    public function filterLatestPerTransaction(Collection $reviews): Collection
    {
        return $reviews->groupBy('transaction_id')
            ->map(function ($reviewsGroup) {
                return $reviewsGroup->sortByDesc('iteration_number')
                    ->sortByDesc('reviewed_at')
                    ->first();
            })
            ->values();
    }
}

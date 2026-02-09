<?php

namespace App\Queries\TransactionReview;

use App\Models\TransactionReviewer;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class AllReviewsQuery
{
    /**
     * Build the all reviews query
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

        $query->whereHas('transaction', function($q) {
            $q->where('transaction_status', '!=', 'cancelled');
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

    /**
     * Filter to keep only the latest review per transaction
     */
    public function filterLatestPerTransaction(Collection $reviews): Collection
    {
        return $reviews->groupBy('transaction_id')
            ->map(function ($reviewsGroup) {
                return $reviewsGroup->sortByDesc('iteration_number')
                    ->sortByDesc('created_at')
                    ->first();
            })
            ->values();
    }

}

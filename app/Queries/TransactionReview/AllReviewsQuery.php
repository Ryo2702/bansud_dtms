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
     * Auto-update received_status for office_days workflows
     */
    public function autoUpdateOfficeDaysReviews($reviews, User $user): void
    {
        foreach ($reviews as $review) {
            if ($review->received_status === 'pending' &&
                $review->transaction->workflow &&
                $review->transaction->workflow->time_calculation_method === 'office_days') {

                $transaction = $review->transaction;
                $steps = $transaction->workflow_snapshot['steps'] ?? $transaction->workflow->getWorkflowSteps();
                $currentStepIndex = max(0, ($transaction->current_workflow_step ?? 1) - 1);
                $currentStep = $steps[$currentStepIndex] ?? null;

                $updates = [
                    'received_status' => 'received',
                    'received_at' => now(),
                    'received_by' => $user->id,
                    'started_processing_at' => now(),
                ];

                if ($currentStep) {
                    $processTimeValue = $currentStep['process_time_value'] ?? 3;
                    $processTimeUnit = $currentStep['process_time_unit'] ?? 'days';
                    $expectedProcessingMinutes = $this->calculateExpectedProcessingMinutes($processTimeValue, $processTimeUnit);
                    $updates['expected_processing_minutes'] = $expectedProcessingMinutes;
                }

                $review->update($updates);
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

    /**
     * Calculate expected processing minutes from time value and unit
     */
    protected function calculateExpectedProcessingMinutes(int $value, string $unit): int
    {
        return match ($unit) {
            'minutes' => $value,
            'hours' => $value * 60,
            'days' => $value * 1440,
            'weeks' => $value * 10080,
            default => $value * 1440,
        };
    }
}

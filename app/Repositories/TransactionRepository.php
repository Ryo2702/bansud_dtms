<?php

namespace App\Repositories;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class TransactionRepository
{
    /**
     * Get base query for user based on view type
     */
    public function getBaseQueryForUser(User $user, string $view = 'created'): Builder
    {
        // Admin can see all transactions from all departments
        if ($user->isAdmin()) {
            return Transaction::query();
        }

        return match($view) {
            'requested' => Transaction::where('requested_by', $user->id), // Transactions requested by user
            default => Transaction::where('created_by', $user->id), // Transactions created by user
        };
    }

    /**
     * Apply eager loading relationships to query
     */
    public function withRelationships(Builder $query): Builder
    {
        return $query->with([
            'workflow',
            'transactionType',
            'assignStaff',
            'department',
            'currentReviewer',
            'originDepartment',
            'creator',
            'requester',
            'requestedByStaff',
            'reviewers' => function($query) {
                $query->where('status', 're_submit')->latest('reviewed_at');
            },
            'reviewers.reviewer',
            'reviewers.department'
        ]);
    }

    /**
     * Filter query by status tab
     */
    public function filterByStatusTab(Builder $query, string $tab): Builder
    {
        return match($tab) {
            'in_progress' => $query->clone()
                ->where('transaction_status', 'in_progress')
                ->where(function($q) {
                    $q->whereNull('current_state')
                      ->orWhere('current_state', 'not like', 'returned_to_%')
                      ->orWhere(function($q2) {
                          // Include returned_to_previous_step: still in-progress from the originator's view
                          $q2->where('current_state', 'like', 'returned_to_%')
                             ->where('current_state', '!=', 'returned_to_origin')
                             ->whereDoesntHave('reviewers', function($inner) {
                                 $inner->where('status', 'pending')
                                       ->where('selection_type', 'origin');
                             });
                      });
                }),
            'completed' => $query->clone()
                ->where('transaction_status', 'completed')
                ->where('receiving_status', 'received'),
            'pending_receipt' => $query->clone()
                ->where('transaction_status', 'completed')
                ->where('receiving_status', 'pending')
                ->where(function($q) {
                    $q->whereNull('current_state')
                      ->orWhere('current_state', 'not like', 'returned_to_%');
                }),
            'cancelled' => $query->clone()
                ->where('transaction_status', 'cancelled'),
            'returned' => $query->clone()
                ->where('current_state', 'like', 'returned_to_%')
                ->where(function($q) {
                    $q->where('current_state', 'returned_to_origin')
                      ->orWhereHas('reviewers', function($inner) {
                          $inner->where('status', 'pending')
                                ->where('selection_type', 'origin');
                      });
                }),
            default => $query->clone(),
        };
    }

    /**
     * Apply filters to query
     */
    public function applyFilters(Builder $query, array $filters): Builder
    {
        // Apply workflow_id (TS#) filter
        if (!empty($filters['workflow_id'])) {
            $query->where('workflow_id', 'like', '%' . $filters['workflow_id'] . '%');
        }

        // Apply transaction code filter
        if (!empty($filters['transaction_code'])) {
            $query->where('transaction_code', 'like', '%' . $filters['transaction_code'] . '%');
        }

        // Apply transaction type filter
        if (!empty($filters['transaction_type'])) {
            $query->whereHas('workflow', function($q) use ($filters) {
                $q->where('transaction_name', 'like', '%' . $filters['transaction_type'] . '%');
            });
        }

        // Apply date filters
        if (!empty($filters['date_from'])) {
            $query->whereDate('created_at', '>=', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $query->whereDate('created_at', '<=', $filters['date_to']);
        }

        return $query;
    }

    /**
     * Get statistics for transaction tabs
     */
    public function getStatistics(User $user, string $view = 'created'): array
    {
        $baseQuery = $this->getBaseQueryForUser($user, $view);

        return [
            'all' => $baseQuery->clone()->count(),
            'in_progress' => $baseQuery->clone()
                ->where('transaction_status', 'in_progress')
                ->where(function($q) {
                    $q->whereNull('current_state')
                      ->orWhere('current_state', 'not like', 'returned_to_%')
                      ->orWhere(function($q2) {
                          // Include returned_to_previous_step: still in-progress from the originator's view
                          $q2->where('current_state', 'like', 'returned_to_%')
                             ->where('current_state', '!=', 'returned_to_origin')
                             ->whereDoesntHave('reviewers', function($inner) {
                                 $inner->where('status', 'pending')
                                       ->where('selection_type', 'origin');
                             });
                      });
                })
                ->count(),
            'rejected' => $baseQuery->clone()
                ->where('current_state', 'like', 'returned_to_%')
                ->count(),
            'returned' => $baseQuery->clone()
                ->where('current_state', 'like', 'returned_to_%')
                ->where(function($q) {
                    $q->where('current_state', 'returned_to_origin')
                      ->orWhereHas('reviewers', function($inner) {
                          $inner->where('status', 'pending')
                                ->where('selection_type', 'origin');
                      });
                })
                ->count(),
            'pending_receipt' => $baseQuery->clone()
                ->where('transaction_status', 'completed')
                ->where('receiving_status', 'pending')
                ->where(function($q) {
                    $q->whereNull('current_state')
                      ->orWhere('current_state', 'not like', 'returned_to_%');
                })
                ->count(),
            'completed' => $baseQuery->clone()
                ->where('transaction_status', 'completed')
                ->where('receiving_status', 'received')
                ->count(),
            'cancelled' => $baseQuery->clone()
                ->where('transaction_status', 'cancelled')
                ->count(),
        ];
    }

    /**
     * Get processing metrics statistics (uses composite index)
     */
    public function getProcessingMetrics(User $user, string $view = 'created'): array
    {
        $baseQuery = $this->getBaseQueryForUser($user, $view);

        return [
            'on_time' => $baseQuery->clone()->onTime()->count(),
            'overdue_processing' => $baseQuery->clone()->overdueProcessing()->count(),
            'avg_processing_minutes' => $baseQuery->clone()
                ->where('transaction_status', 'completed')
                ->avg('total_processing_minutes') ?? 0,
            'total_processing_minutes' => $baseQuery->clone()
                ->where('transaction_status', 'completed')
                ->sum('total_processing_minutes') ?? 0,
        ];
    }

    /**
     * Get top transactions by processing time (uses composite index)
     */
    public function getTopByProcessingTime(int $limit = 10, string $status = null)
    {
        $query = Transaction::query()
            ->with(['workflow', 'transactionType', 'department', 'originDepartment']);

        if ($status) {
            $query->where('overall_processing_status', $status);
        }

        return $query->orderByProcessingMetrics('desc')
                     ->limit($limit)
                     ->get();
    }

    /**
     * Get transactions with filters and pagination
     */
    public function getFilteredTransactions(
        User $user,
        string $view,
        string $tab,
        array $filters,
        int $perPage = 15
    ) {
        $query = $this->getBaseQueryForUser($user, $view);
        $query = $this->withRelationships($query);
        $query = $this->filterByStatusTab($query, $tab);
        $query = $this->applyFilters($query, $filters);

        return $query->paginate($perPage);
    }
}

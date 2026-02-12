<?php

namespace App\Services\Reports;

use App\Models\Transaction;
use App\Models\TransactionReviewer;
use Illuminate\Support\Facades\DB;

class ReportStatisticsService
{
    /**
     * Get global transaction statistics (Admin only - all transactions)
     */
    public function getGlobalStatistics(array $filters, $query = null): array
    {
        if (!$query) {
            $query = Transaction::query();
        }

        // Get total transactions
        $totalTransactions = $query->count();

        // Get transactions by status
        $statusCounts = (clone $query)
            ->select('transaction_status', DB::raw('count(*) as count'))
            ->groupBy('transaction_status')
            ->pluck('count', 'transaction_status')
            ->toArray();

        // Get transactions by type
        $typeCounts = (clone $query)
            ->join('workflows', 'transactions.workflow_id', '=', 'workflows.id')
            ->join('transaction_types', 'workflows.transaction_type_id', '=', 'transaction_types.id')
            ->select('transaction_types.name', DB::raw('count(*) as count'))
            ->groupBy('transaction_types.id', 'transaction_types.name')
            ->pluck('count', 'name')
            ->toArray();

        // Get unique requesters count
        $uniqueRequesters = (clone $query)
            ->distinct('created_by')
            ->count('created_by');

        // Get transactions by current department (for Admin - current location)
        $departmentCounts = (clone $query)
            ->join('departments', 'transactions.department_id', '=', 'departments.id')
            ->select('departments.name', DB::raw('count(*) as count'))
            ->groupBy('departments.id', 'departments.name')
            ->pluck('count', 'name')
            ->toArray();

        // Get completed transactions with detailed information
        $completedTransactions = (clone $query)
            ->with(['workflow.transactionType', 'assignStaff', 'department', 'creator', 'requestedByStaff'])
            ->where('transaction_status', 'completed')
            ->orderBy('completed_at', 'desc')
            ->limit(50)
            ->get();

        // Calculate average completion time (in hours)
        $avgCompletionTime = (clone $query)
            ->where('transaction_status', 'completed')
            ->whereNotNull('completed_at')
            ->whereNotNull('created_at')
            ->get()
            ->map(function ($transaction) {
                return $transaction->getCompletionTimeInHours();
            })
            ->filter()
            ->avg();

        return [
            'total_transactions' => $totalTransactions,
            'status_counts' => $statusCounts,
            'type_counts' => $typeCounts,
            'unique_requesters' => $uniqueRequesters,
            'department_counts' => $departmentCounts,
            'completed_transactions' => $completedTransactions,
            'avg_completion_time_hours' => $avgCompletionTime ? round($avgCompletionTime, 2) : null,
        ];
    }

    /**
     * Get global reviewer statistics (Admin - all reviewers)
     */
    public function getGlobalReviewerStatistics(array $filters): array
    {
        $query = TransactionReviewer::query()
            ->join('transactions', 'transaction_reviewers.transaction_id', '=', 'transactions.id');

        // Apply transaction filters
        $workflowJoined = false;
        
        if (!empty($filters['transaction_type_id'])) {
            $query->join('workflows', 'transactions.workflow_id', '=', 'workflows.id');
            $query->where('workflows.transaction_type_id', $filters['transaction_type_id']);
            $workflowJoined = true;
        }

        if (!empty($filters['classification'])) {
            if (!$workflowJoined) {
                $query->join('workflows', 'transactions.workflow_id', '=', 'workflows.id');
                $workflowJoined = true;
            }
            $query->where('workflows.classification', $filters['classification']);
        }

        if (!empty($filters['department_id'])) {
            $query->where('transactions.department_id', $filters['department_id']);
        }

        if (!empty($filters['status'])) {
            $query->where('transactions.transaction_status', $filters['status']);
        }

        if (!empty($filters['date_from'])) {
            $query->where('transaction_reviewers.created_at', '>=', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $query->where('transaction_reviewers.created_at', '<=', $filters['date_to'] . ' 23:59:59');
        }

        // Year and Period filters (Quarterly)
        if (!empty($filters['year'])) {
            $year = $filters['year'];
            if (!empty($filters['period'])) {
                if ($filters['period'] === 'q1') {
                    $query->whereBetween('transaction_reviewers.created_at', [
                        "{$year}-01-01 00:00:00",
                        "{$year}-03-31 23:59:59"
                    ]);
                } elseif ($filters['period'] === 'q2') {
                    $query->whereBetween('transaction_reviewers.created_at', [
                        "{$year}-04-01 00:00:00",
                        "{$year}-06-30 23:59:59"
                    ]);
                } elseif ($filters['period'] === 'q3') {
                    $query->whereBetween('transaction_reviewers.created_at', [
                        "{$year}-07-01 00:00:00",
                        "{$year}-09-30 23:59:59"
                    ]);
                } elseif ($filters['period'] === 'q4') {
                    $query->whereBetween('transaction_reviewers.created_at', [
                        "{$year}-10-01 00:00:00",
                        "{$year}-12-31 23:59:59"
                    ]);
                }
            } else {
                $query->whereYear('transaction_reviewers.created_at', $year);
            }
        }

        // Get total review counts by status
        $totalReviews = (clone $query)->count();
        $approvedCount = (clone $query)->where('transaction_reviewers.status', 'approved')->count();
        $returnedCount = (clone $query)->where('transaction_reviewers.status', 're_submit')->count();
        $pendingCount = (clone $query)->where('transaction_reviewers.status', 'pending')->count();

        // Get reviewer breakdown with counts
        $reviewerBreakdown = (clone $query)
            ->select(
                'transaction_reviewers.reviewer_id',
                DB::raw('COUNT(*) as total'),
                DB::raw('SUM(CASE WHEN transaction_reviewers.status = "approved" THEN 1 ELSE 0 END) as approved'),
                DB::raw('SUM(CASE WHEN transaction_reviewers.status = "re_submit" THEN 1 ELSE 0 END) as returned'),
                DB::raw('SUM(CASE WHEN transaction_reviewers.status = "pending" THEN 1 ELSE 0 END) as pending')
            )
            ->groupBy('transaction_reviewers.reviewer_id')
            ->orderBy('total', 'desc')
            ->limit(10)
            ->get();

        // Load reviewer relationships
        $reviewerBreakdown->load('reviewer');

        // Get recent reviews (last 20)
        $recentReviews = (clone $query)
            ->select('transaction_reviewers.*')
            ->with(['transaction.workflow.transactionType', 'reviewer'])
            ->whereNotNull('transaction_reviewers.reviewed_at')
            ->orderBy('transaction_reviewers.reviewed_at', 'desc')
            ->limit(20)
            ->get();

        // Get detailed reviewed transactions with timing information
        $reviewedTransactions = (clone $query)
            ->select('transaction_reviewers.*')
            ->with(['transaction.department', 'transaction.workflow.transactionType', 'transaction.creator', 'transaction.requestedByStaff', 'reviewer'])
            ->whereIn('transaction_reviewers.status', ['approved', 're_submit'])
            ->whereNotNull('transaction_reviewers.reviewed_at')
            ->orderBy('transaction_reviewers.reviewed_at', 'desc')
            ->limit(50)
            ->get()
            ->map(function ($review) {
                $processingHours = $review->created_at->diffInHours($review->reviewed_at);
                $isBeyondTime = $review->due_date && $review->reviewed_at > $review->due_date;

                return [
                    'review' => $review,
                    'processing_hours' => $processingHours,
                    'is_beyond_time' => $isBeyondTime,
                ];
            });

        return [
            'total_reviews' => $totalReviews,
            'approved_count' => $approvedCount,
            'returned_count' => $returnedCount,
            'pending_count' => $pendingCount,
            'reviewer_breakdown' => $reviewerBreakdown,
            'recent_reviews' => $recentReviews,
            'reviewed_transactions' => $reviewedTransactions,
        ];
    }

    /**
     * Get department-level transaction statistics (Head only - origin department)
     */
    public function getDepartmentStatistics(array $filters, int $departmentId, $query = null): array
    {
        if (!$query) {
            $query = Transaction::query();
            $query->where('transactions.origin_department_id', $departmentId);
        }

        // Get total transactions
        $totalTransactions = $query->count();

        // Get transactions by status
        $statusCounts = (clone $query)
            ->select('transaction_status', DB::raw('count(*) as count'))
            ->groupBy('transaction_status')
            ->pluck('count', 'transaction_status')
            ->toArray();

        // Get transactions by type
        $typeCounts = (clone $query)
            ->join('workflows', 'transactions.workflow_id', '=', 'workflows.id')
            ->join('transaction_types', 'workflows.transaction_type_id', '=', 'transaction_types.id')
            ->select('transaction_types.name', DB::raw('count(*) as count'))
            ->groupBy('transaction_types.id', 'transaction_types.name')
            ->pluck('count', 'name')
            ->toArray();

        // Get unique requesters count
        $uniqueRequesters = (clone $query)
            ->distinct('created_by')
            ->count('created_by');

        // Get transactions by origin department (should only be one - the user's department)
        $departmentCounts = (clone $query)
            ->join('departments', 'transactions.origin_department_id', '=', 'departments.id')
            ->select('departments.name', DB::raw('count(*) as count'))
            ->groupBy('departments.id', 'departments.name')
            ->pluck('count', 'name')
            ->toArray();

        // Get completed transactions with detailed information
        $completedTransactions = (clone $query)
            ->with(['workflow.transactionType', 'assignStaff', 'department', 'creator', 'requestedByStaff'])
            ->where('transaction_status', 'completed')
            ->orderBy('completed_at', 'desc')
            ->limit(50)
            ->get();

        // Calculate average completion time (in hours)
        $avgCompletionTime = (clone $query)
            ->where('transaction_status', 'completed')
            ->whereNotNull('completed_at')
            ->whereNotNull('created_at')
            ->get()
            ->map(function ($transaction) {
                return $transaction->getCompletionTimeInHours();
            })
            ->filter()
            ->avg();

        return [
            'total_transactions' => $totalTransactions,
            'status_counts' => $statusCounts,
            'type_counts' => $typeCounts,
            'unique_requesters' => $uniqueRequesters,
            'department_counts' => $departmentCounts,
            'completed_transactions' => $completedTransactions,
            'avg_completion_time_hours' => $avgCompletionTime ? round($avgCompletionTime, 2) : null,
        ];
    }

    /**
     * Get reviewer statistics for a department (reviews on transactions from this department)
     */
    public function getDepartmentReviewerStatistics(array $filters, int $departmentId): array
    {
        // Get base query for reviews on transactions from this department (origin)
        $query = TransactionReviewer::query()
            ->join('transactions', 'transaction_reviewers.transaction_id', '=', 'transactions.id')
            ->where('transactions.origin_department_id', $departmentId)
            ->select('transaction_reviewers.*');

        // Apply filters
        if (!empty($filters['transaction_type_id'])) {
            $query->join('workflows', 'transactions.workflow_id', '=', 'workflows.id')
                ->where('workflows.transaction_type_id', $filters['transaction_type_id']);
        }

        if (!empty($filters['classification'])) {
            $query->where('transactions.classification', $filters['classification']);
        }

        if (!empty($filters['status']) && $filters['status'] === 'completed') {
            $query->where('transaction_reviewers.status', 'approved');
        } elseif (!empty($filters['status']) && $filters['status'] === 'rejected') {
            $query->where('transaction_reviewers.status', 're_submit');
        } elseif (!empty($filters['status']) && $filters['status'] === 'pending') {
            $query->where('transaction_reviewers.status', 'pending');
        }

        // Apply date filters
        if (!empty($filters['date_from'])) {
            $query->where('transaction_reviewers.created_at', '>=', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $query->where('transaction_reviewers.created_at', '<=', $filters['date_to'] . ' 23:59:59');
        }

        // Apply year and period filters
        if (!empty($filters['year'])) {
            $year = $filters['year'];
            if (!empty($filters['period'])) {
                if ($filters['period'] === 'jan-jun') {
                    $query->whereBetween('transaction_reviewers.created_at', [
                        "{$year}-01-01 00:00:00",
                        "{$year}-06-30 23:59:59"
                    ]);
                } elseif ($filters['period'] === 'jul-dec') {
                    $query->whereBetween('transaction_reviewers.created_at', [
                        "{$year}-07-01 00:00:00",
                        "{$year}-12-31 23:59:59"
                    ]);
                }
            } else {
                $query->whereYear('transaction_reviewers.created_at', $year);
            }
        }

        // Get counts
        $totalReviews = (clone $query)->count();
        $approvedCount = (clone $query)->where('transaction_reviewers.status', 'approved')->count();
        $returnedCount = (clone $query)->where('transaction_reviewers.status', 're_submit')->count();
        $pendingCount = (clone $query)->where('transaction_reviewers.status', 'pending')->count();

        // Get reviewer breakdown
        $reviewerBreakdown = (clone $query)
            ->with('reviewer')
            ->select('transaction_reviewers.reviewer_id', DB::raw('count(*) as total'),
                DB::raw('sum(case when transaction_reviewers.status = "approved" then 1 else 0 end) as approved'),
                DB::raw('sum(case when transaction_reviewers.status = "re_submit" then 1 else 0 end) as returned'),
                DB::raw('sum(case when transaction_reviewers.status = "pending" then 1 else 0 end) as pending'))
            ->groupBy('transaction_reviewers.reviewer_id')
            ->orderByDesc('total')
            ->limit(10)
            ->get();

        // Get recent reviews
        $recentReviews = (clone $query)
            ->with(['transaction', 'reviewer', 'transaction.workflow.transactionType'])
            ->where('transaction_reviewers.status', '!=', 'pending')
            ->orderBy('transaction_reviewers.reviewed_at', 'desc')
            ->limit(20)
            ->get();

        // Get detailed reviewed transactions with timing information
        $reviewedTransactions = (clone $query)
            ->with([
                'transaction',
                'transaction.workflow.transactionType',
                'transaction.creator',
                'transaction.requestedByStaff',
                'reviewer'
            ])
            ->whereIn('transaction_reviewers.status', ['approved', 're_submit'])
            ->orderBy('transaction_reviewers.reviewed_at', 'desc')
            ->limit(50)
            ->get()
            ->map(function ($review) {
                $processingHours = null;
                $isBeyondTime = false;

                if ($review->created_at && $review->reviewed_at) {
                    $processingHours = $review->created_at->diffInHours($review->reviewed_at);

                    // Check if beyond due date (if due_date is set)
                    if ($review->due_date && $review->reviewed_at > $review->due_date) {
                        $isBeyondTime = true;
                    }
                }

                return [
                    'review' => $review,
                    'processing_hours' => $processingHours,
                    'is_beyond_time' => $isBeyondTime,
                ];
            });

        return [
            'total_reviews' => $totalReviews,
            'approved_count' => $approvedCount,
            'returned_count' => $returnedCount,
            'pending_count' => $pendingCount,
            'reviewer_breakdown' => $reviewerBreakdown,
            'recent_reviews' => $recentReviews,
            'reviewed_transactions' => $reviewedTransactions,
        ];
    }

    /**
     * Get processing metrics summary (uses composite index for efficiency)
     */
    public function getProcessingMetricsSummary(array $filters = []): array
    {
        $query = Transaction::query();

        // Apply filters
        if (!empty($filters['transaction_type_id'])) {
            $query->whereHas('workflow', function ($q) use ($filters) {
                $q->where('transaction_type_id', $filters['transaction_type_id']);
            });
        }

        if (!empty($filters['department_id'])) {
            $query->where('department_id', $filters['department_id']);
        }

        if (!empty($filters['date_from'])) {
            $query->whereDate('created_at', '>=', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $query->whereDate('created_at', '<=', $filters['date_to']);
        }

        // Use composite index for efficient aggregation
        return [
            'on_time' => [
                'count' => (clone $query)->onTime()->count(),
                'avg_minutes' => (clone $query)->onTime()->avg('total_processing_minutes') ?? 0,
                'total_minutes' => (clone $query)->onTime()->sum('total_processing_minutes') ?? 0,
            ],
            'overdue' => [
                'count' => (clone $query)->overdueProcessing()->count(),
                'avg_minutes' => (clone $query)->overdueProcessing()->avg('total_processing_minutes') ?? 0,
                'total_minutes' => (clone $query)->overdueProcessing()->sum('total_processing_minutes') ?? 0,
            ],
            'overall' => [
                'total_count' => (clone $query)->count(),
                'avg_minutes' => (clone $query)->avg('total_processing_minutes') ?? 0,
                'total_minutes' => (clone $query)->sum('total_processing_minutes') ?? 0,
            ],
        ];
    }
}

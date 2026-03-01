<?php

namespace App\Services\Reports;

use App\Models\Transaction;
use App\Models\TransactionReviewer;
use Illuminate\Support\Collection;

class TransactionReportQuery
{
    protected $filterService;

    public function __construct(ReportFilterService $filterService)
    {
        $this->filterService = $filterService;
    }

    /**
     * Get created transactions data
     */
    public function getCreatedTransactions(array $filters): array
    {
        $query = Transaction::query()
            ->with(['creator', 'workflow.transactionType', 'department', 'originDepartment', 'requestedByStaff', 'reviewers']);

        // Apply filters
        $query = $this->filterService->applyFilters($query, $filters, false);

        // Apply processing status filter using composite index
        if (!empty($filters['process_status'])) {
            if ($filters['process_status'] === 'on_time') {
                $query->onTime();
            } elseif ($filters['process_status'] === 'overdue') {
                $query->overdueProcessing();
            }
        }

        $timeMethod = $filters['time_method'] ?? 'office_days';

        // Use composite index for efficient ordering
        $transactions = $query->orderByProcessingMetrics('desc')
            ->limit(100)
            ->get()
            ->map(function ($tx) use ($timeMethod) {
                return $this->mapTransactionData($tx, $timeMethod);
            });

        return $this->buildTransactionStats($transactions);
    }

    /**
     * Get reviewed transactions data
     */
    public function getReviewedTransactions(array $filters): array
    {
        $query = TransactionReviewer::query()
            ->with(['transaction.workflow.transactionType', 'transaction.creator', 'transaction.originDepartment', 'transaction.requestedByStaff', 'reviewer', 'department']);

        // Apply filters
        if (!empty($filters['transaction_type_id'])) {
            $query->whereHas('transaction.workflow', function ($q) use ($filters) {
                $q->where('transaction_type_id', $filters['transaction_type_id']);
            });
        }

        // Filter by classification (through transaction relationship to workflow)
        if (!empty($filters['classification'])) {
            $query->whereHas('transaction', function ($q) use ($filters) {
                $q->whereHas('workflow', function ($workflowQuery) use ($filters) {
                    $workflowQuery->where('classification', $filters['classification']);
                });
            });
        }

        // Filter by origin department
        if (!empty($filters['origin_department_id'])) {
            $query->whereHas('transaction', function ($q) use ($filters) {
                $q->where('origin_department_id', $filters['origin_department_id']);
            });
        }

        if (!empty($filters['reviewer_department_id'])) {
            $query->where('department_id', $filters['reviewer_department_id']);
        }

        // Filter by report_status (pending, returned, approved)
        if (!empty($filters['report_status'])) {
            if ($filters['report_status'] === 'returned') {
                // Include all return-related statuses
                $query->whereIn('status', ['returned', 're_submit', 'return_to_orginator']);
            } else {
                $query->where('status', $filters['report_status']);
            }
        }

        $this->filterService->applyDateFilters($query, $filters, 'transaction_reviewers.created_at');
        $this->filterService->applyYearPeriodFilters($query, $filters, 'transaction_reviewers.created_at');

        $timeMethod = $filters['time_method'] ?? 'office_days';

        $reviews = $query->orderBy('transaction_reviewers.created_at', 'desc')
            ->limit(100)
            ->get()
            ->map(function ($review) use ($timeMethod) {
                return $this->mapReviewData($review, $timeMethod);
            });

        return $this->buildReviewStats($reviews);
    }

    /**
     * Get created transactions for department
     */
    public function getCreatedTransactionsForDepartment(array $filters, int $departmentId): array
    {
        $query = Transaction::query()
            ->with(['creator', 'workflow.transactionType', 'department', 'originDepartment', 'requestedByStaff', 'reviewers'])
            ->where('origin_department_id', $departmentId);

        // Apply filters
        $query = $this->filterService->applyFilters($query, $filters, true);

        $timeMethod = $filters['time_method'] ?? 'office_days';

        $transactions = $query->orderBy('created_at', 'desc')
            ->limit(100)
            ->get()
            ->map(function ($tx) use ($timeMethod) {
                return $this->mapTransactionDataWithDepartmentTimes($tx, $timeMethod);
            });

        return $this->buildTransactionStats($transactions);
    }

    /**
     * Get reviewed transactions for department
     */
    public function getReviewedTransactionsForDepartment(array $filters, int $departmentId): array
    {
        $query = TransactionReviewer::query()
            ->with(['transaction.workflow.transactionType', 'transaction.creator', 'transaction.originDepartment', 'transaction.requestedByStaff', 'reviewer', 'department'])
            ->where('department_id', $departmentId);

        // Apply other filters
        if (!empty($filters['transaction_type_id'])) {
            $query->whereHas('transaction.workflow', function ($q) use ($filters) {
                $q->where('transaction_type_id', $filters['transaction_type_id']);
            });
        }

        if (!empty($filters['classification'])) {
            $query->whereHas('transaction', function ($q) use ($filters) {
                $q->whereHas('workflow', function ($workflowQuery) use ($filters) {
                    $workflowQuery->where('classification', $filters['classification']);
                });
            });
        }

        if (!empty($filters['report_status'])) {
            if ($filters['report_status'] === 'returned') {
                $query->whereIn('status', ['returned', 're_submit', 'return_to_orginator']);
            } else {
                $query->where('status', $filters['report_status']);
            }
        }

        if (!empty($filters['requested_by'])) {
            $query->whereHas('transaction', function ($q) use ($filters) {
                if (strpos($filters['requested_by'], 'user_') === 0) {
                    $userId = str_replace('user_', '', $filters['requested_by']);
                    $q->where('created_by', $userId);
                } elseif (strpos($filters['requested_by'], 'staff_') === 0) {
                    $staffId = str_replace('staff_', '', $filters['requested_by']);
                    $q->where('requested_by_staff_id', $staffId);
                } else {
                    $q->where('created_by', $filters['requested_by']);
                }
            });
        }

        $this->filterService->applyDateFilters($query, $filters, 'transaction_reviewers.created_at');
        $this->filterService->applyYearPeriodFilters($query, $filters, 'transaction_reviewers.created_at');

        $timeMethod = $filters['time_method'] ?? 'office_days';

        $reviews = $query->orderBy('transaction_reviewers.created_at', 'desc')
            ->limit(100)
            ->get()
            ->map(function ($review) use ($timeMethod) {
                return $this->mapReviewDataWithProcessingTime($review, $timeMethod);
            });

        return $this->buildReviewStats($reviews);
    }

    /**
     * Map transaction data for report
     */
    protected function mapTransactionData($tx, string $timeMethod): array
    {
        // Check if any review was beyond time
        $isBeyondTime = $tx->reviewers
            ->filter(function ($review) {
                return $review->due_date && $review->reviewed_at && $review->reviewed_at > $review->due_date;
            })
            ->isNotEmpty();

        // Get offices involved from workflow steps
        $officesInvolved = $this->extractOfficesInvolved($tx);

        // Calculate process status, fall back to persisted overall_processing_status
        $processStatus = $this->calculateProcessStatus($tx) ?? $tx->overall_processing_status;

        // Calculate processing time using selected method
        $processingTime = $this->calculateOverallProcessingTimeWithMethod($tx, $timeMethod);

        // Get iteration number
        $iterationNumber = $tx->revision_number ?: 1;

        // Get the latest reviewer information
        $latestReviewer = $tx->reviewers->sortByDesc('created_at')->first();
        $reviewerName = $latestReviewer ? $latestReviewer->reviewer?->full_name : null;
        $reviewerDepartment = $latestReviewer ? $latestReviewer->department?->name : null;

        return [
            'id' => $tx->id,
            'transaction_code' => $tx->transaction_code,
            'type' => $tx->workflow?->transactionType?->name,
            'classification' => $tx->workflow?->classification,
            'department' => $tx->department?->name,
            'origin_department' => $tx->originDepartment?->name ?? $tx->department?->name,
            'offices_involved' => $officesInvolved,
            'created_by' => $tx->requestedByStaff ? $tx->requestedByStaff->full_name : $tx->creator?->name,
            'reviewer' => $reviewerName,
            'reviewer_department' => $reviewerDepartment,
            'status' => $tx->isReturnedState() ? 'returned_to_origin' : $tx->transaction_status,
            'process_status' => $processStatus,
            'processing_time' => $processingTime,
            'is_beyond_time' => $isBeyondTime,
            'created_at' => $tx->created_at?->format('M d, Y H:i'),
            'updated_at' => $tx->updated_at?->format('M d, Y H:i'),
            'iteration_number' => $iterationNumber,
            'resubmission_count' => $iterationNumber > 1 ? ($iterationNumber - 1) : 0,
        ];
    }

    /**
     * Map transaction data with department processing times
     */
    protected function mapTransactionDataWithDepartmentTimes($tx, string $timeMethod): array
    {
        $baseData = $this->mapTransactionData($tx, $timeMethod);

        // Calculate actual processing time per department from reviewers
        $departmentProcessingTimes = [];
        foreach ($tx->reviewers as $review) {
            $deptName = $review->department?->name ?? 'Unknown';
            if ($review->created_at && $review->reviewed_at) {
                $processingMinutes = $review->created_at->diffInMinutes($review->reviewed_at);
                $formatted = $this->formatProcessingTime($processingMinutes, $timeMethod);

                if (!isset($departmentProcessingTimes[$deptName])) {
                    $departmentProcessingTimes[$deptName] = [];
                }
                $departmentProcessingTimes[$deptName][] = $formatted;
            }
        }

        $baseData['department_processing_times'] = $departmentProcessingTimes;

        return $baseData;
    }

    /**
     * Map review data for report
     */
    protected function mapReviewData($review, string $timeMethod): array
    {
        $statusLabels = [
            'pending' => 'Pending',
            're_submit' => 'Returned/Resubmit',
            'return_to_orginator' => 'Returned/To Originator',
            'returned' => 'Returned',
            'approved' => 'Approved',
            'cancelled' => 'Cancelled'
        ];

        // Check if review was beyond due date
        $isBeyondTime = false;
        if ($review->due_date && $review->reviewed_at) {
            $isBeyondTime = $review->reviewed_at > $review->due_date;
        }

        // Get offices involved from workflow steps
        $officesInvolved = $this->extractOfficesInvolved($review->transaction);

        // Use the review's processing_time_status if available, otherwise calculate from transaction
        // Fall back to the transaction's persisted overall_processing_status if both are null
        $processStatus = $review->processing_time_status
            ?? $this->calculateProcessStatus($review->transaction)
            ?? $review->transaction?->overall_processing_status;

        // Calculate processing time using selected method
        $processingTime = $this->calculateOverallProcessingTimeWithMethod($review->transaction, $timeMethod);

        // Get iteration number
        $iterationNumber = $review->iteration_number ?: ($review->transaction?->revision_number ?: 1);

        return [
            'id' => $review->id,
            'transaction_code' => $review->transaction?->transaction_code,
            'type' => $review->transaction?->workflow?->transactionType?->name,
            'classification' => $review->transaction?->workflow?->classification,
            'reviewer' => $review->reviewer?->full_name,
            'reviewer_name' => $review->reviewer?->full_name,
            'reviewer_department' => $review->department?->name,
            'department' => $review->department?->name,
            'origin_department' => $review->transaction?->originDepartment?->name ?? $review->transaction?->department?->name,
            'offices_involved' => array_values($officesInvolved),
            'status' => $review->status,
            'review_status' => $review->status,
            'status_label' => $statusLabels[$review->status] ?? $review->status,
            'approve_type' => $review->approve_type,
            'process_status' => $processStatus,
            'processing_time' => $processingTime,
            'is_beyond_time' => $isBeyondTime,
            'requested_by' => $review->transaction?->requestedByStaff
                ? $review->transaction->requestedByStaff->full_name
                : $review->transaction?->creator?->name,
            'created_at' => $review->created_at?->format('M d, Y H:i'),
            'reviewed_at' => $review->reviewed_at?->format('M d, Y H:i'),
            'iteration_number' => $iterationNumber,
            'resubmission_count' => $iterationNumber > 1 ? ($iterationNumber - 1) : 0,
        ];
    }

    /**
     * Map review data with actual processing time
     */
    protected function mapReviewDataWithProcessingTime($review, string $timeMethod): array
    {
        $baseData = $this->mapReviewData($review, $timeMethod);

        // Calculate actual processing time for this review
        $actualProcessingTime = 'N/A';
        if ($review->created_at && $review->reviewed_at) {
            $processingMinutes = $review->created_at->diffInMinutes($review->reviewed_at);
            $actualProcessingTime = $this->formatProcessingTime($processingMinutes, $timeMethod);
        }

        $baseData['actual_processing_time'] = $actualProcessingTime;
        $baseData['reviewer_department'] = $review->department?->name;

        return $baseData;
    }

    /**
     * Extract offices involved from transaction workflow
     */
    protected function extractOfficesInvolved($transaction): array
    {
        $officesInvolved = [];
        if ($transaction && $transaction->workflow && $transaction->workflow->workflow_config && isset($transaction->workflow->workflow_config['steps'])) {
            foreach ($transaction->workflow->workflow_config['steps'] as $step) {
                if (isset($step['department_name'])) {
                    $officesInvolved[] = $step['department_name'];
                }
            }
            $officesInvolved = array_unique($officesInvolved);
        }
        return $officesInvolved;
    }

    /**
     * Build stats from transactions collection
     */
    protected function buildTransactionStats(Collection $transactions): array
    {
        // For created transactions: pending = in_progress, completed = completed, cancelled = cancelled
        $statsPending   = $transactions->filter(fn($t) => in_array($t['status'] ?? '', ['in_progress', 'pending']))->count();
        $statsCompleted = $transactions->where('status', 'completed')->count();
        $statsReturned  = $transactions->filter(fn($t) => in_array($t['status'] ?? '', ['returned', 'returned_to_origin']))->count();
        $statsCancelled = $transactions->where('status', 'cancelled')->count();

        return [
            'stats' => [
                'total'     => $transactions->count(),
                'pending'   => $statsPending,
                'completed' => $statsCompleted,
                'returned'  => $statsReturned,
                'cancelled' => $statsCancelled,
            ],
            'transactions' => $transactions,
        ];
    }

    /**
     * Build stats from reviews collection
     */
    protected function buildReviewStats(Collection $reviews): array
    {
        // For reviewed transactions: pending = pending status, completed = approved (terminal)
        $statsPending   = $reviews->where('status', 'pending')->count();
        $statsCompleted = $reviews->where('status', 'approved')->count(); // approved = review completed
        $statsReturned  = $reviews->filter(fn($r) => in_array($r['status'] ?? '', ['returned', 're_submit', 'return_to_orginator']))->count();
        $statsCancelled = $reviews->where('status', 'cancelled')->count();

        return [
            'stats' => [
                'total'     => $reviews->count(),
                'pending'   => $statsPending,
                'completed' => $statsCompleted,
                'returned'  => $statsReturned,
                'cancelled' => $statsCancelled,
            ],
            'reviews' => $reviews,
        ];
    }

    /**
     * Calculate process status for a transaction
     */
    protected function calculateProcessStatus($transaction): ?string
    {
        if (!$transaction) {
            return null;
        }

        // If no due_date, fall back to the persisted overall_processing_status
        if (!$transaction->due_date) {
            return $transaction->overall_processing_status;
        }

        $now = system_now();
        $dueDate = $transaction->due_date;

        // If transaction is completed or cancelled
        if ($transaction->transaction_status === 'completed' || $transaction->transaction_status === 'cancelled') {
            // Use completed_at if available, otherwise use updated_at or current time
            $completedTime = $transaction->completed_at ?? $transaction->updated_at ?? $now;

            if ($completedTime <= $dueDate) {
                return 'on_time';
            } elseif ($completedTime > $dueDate && $completedTime <= $dueDate->copy()->addDays(2)) {
                return 'beyond_process';
            } else {
                return 'overdue';
            }
        }

        // If transaction is still in progress
        if ($now <= $dueDate) {
            return 'on_time';
        } elseif ($now > $dueDate && $now <= $dueDate->copy()->addDays(2)) {
            return 'beyond_process';
        } else {
            return 'overdue';
        }
    }

    /**
     * Calculate overall processing time using the specified time method
     */
    protected function calculateOverallProcessingTimeWithMethod($transaction, string $method = 'office_days'): string
    {
        if (!$transaction) {
            return 'N/A';
        }

        try {
            $startedAt = $transaction->submitted_at ?? $transaction->created_at;
            $completedAt = $transaction->completed_at;

            // Ensure dates are Carbon instances
            if (!$startedAt instanceof \Carbon\Carbon) {
                return 'N/A';
            }

            $endTime = ($completedAt && $completedAt instanceof \Carbon\Carbon)
                ? $completedAt
                : system_now();

            $isInProgress = !$completedAt || !($completedAt instanceof \Carbon\Carbon);

            if ($method === 'office_days') {
                // Use TimeCalculationService for office days calculation
                $holidays = \App\Services\TimeCalculationService::getDefaultHolidays($startedAt->year);
                if ($endTime->year !== $startedAt->year) {
                    $holidays = array_merge($holidays, \App\Services\TimeCalculationService::getDefaultHolidays($endTime->year));
                }

                $totalMinutes = \App\Services\TimeCalculationService::calculateMinutes(
                    $startedAt,
                    $endTime,
                    'office_days',
                    $holidays,
                    '08:00',
                    '17:00'
                );

                $formatted = \App\Services\TimeCalculationService::formatMinutes($totalMinutes);
            } else {
                // Calendar days - simple diff
                $totalHours = (int) $startedAt->diffInHours($endTime);
                $days = (int) floor($totalHours / 24);
                $hours = $totalHours % 24;

                if ($days > 0) {
                    $formatted = "{$days}d {$hours}h";
                } else {
                    $formatted = "{$totalHours}h";
                }
            }

            return $isInProgress ? "{$formatted} (In Progress)" : $formatted;
        } catch (\Exception $e) {
            return 'N/A';
        }
    }

    /**
     * Format processing time based on method
     */
    protected function formatProcessingTime(int $minutes, string $method = 'office_days'): string
    {
        if ($method === 'office_days') {
            return \App\Services\TimeCalculationService::formatMinutes($minutes);
        } else {
            $hours = floor($minutes / 60);
            $mins = $minutes % 60;
            $days = floor($hours / 24);
            $remainingHours = $hours % 24;

            if ($days > 0) {
                return "{$days}d {$remainingHours}h {$mins}m";
            } elseif ($hours > 0) {
                return "{$hours}h {$mins}m";
            } else {
                return "{$mins}m";
            }
        }
    }
}

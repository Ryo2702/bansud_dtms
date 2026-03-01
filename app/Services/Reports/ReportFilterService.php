<?php

namespace App\Services\Reports;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class ReportFilterService
{
    /**
     * Apply filters to query
     *
     * @param Builder $query
     * @param array $filters
     * @param bool $isDepartmentView
     * @return Builder
     */
    public function applyFilters(Builder $query, array $filters, bool $isDepartmentView = false): Builder
    {
        $user = Auth::user();

        // Filter by report type and status
        if (!empty($filters['report_type'])) {
            if ($filters['report_type'] === 'created') {
                // For created transactions, filter by report_status (e.g., cancelled)
                if (!empty($filters['report_status'])) {
                    if ($filters['report_status'] === 'returned_to_origin') {
                        // Returned-to-origin transactions have current_state like 'returned_to_*'
                        $query->where('current_state', 'like', 'returned_to_%');
                    } else {
                        $query->where('transaction_status', $filters['report_status']);
                    }
                }
            } elseif ($filters['report_type'] === 'reviewed') {
                // For reviewed transactions, join with transaction_reviewers
                if (!empty($filters['report_status'])) {
                    $query->whereHas('reviewers', function ($q) use ($filters) {
                        // Additional filtering can be added here
                    });
                }
            }
        }

        // Filter by transaction type
        if (!empty($filters['transaction_type_id'])) {
            $query->whereHas('workflow', function ($q) use ($filters) {
                $q->where('transaction_type_id', $filters['transaction_type_id']);
            });
        }

        // Filter by classification
        if (!empty($filters['classification'])) {
            $query->whereHas('workflow', function ($q) use ($filters) {
                $q->where('classification', $filters['classification']);
            });
        }

        // Filter by origin department (created transaction department)
        if (!empty($filters['origin_department_id'])) {
            $query->where('origin_department_id', $filters['origin_department_id']);
        }

        // Filter by reviewer department (only if not a department view)
        if (!$isDepartmentView && !empty($filters['reviewer_department_id'])) {
            $query->whereHas('reviewers', function ($q) use ($filters) {
                $q->where('department_id', $filters['reviewer_department_id']);
            });
        }

        // Filter by status
        if (!empty($filters['status'])) {
            $query->where('transaction_status', $filters['status']);
        }

        // Filter by date range
        if (!empty($filters['date_from'])) {
            $query->where('transactions.created_at', '>=', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $query->where('transactions.created_at', '<=', $filters['date_to'] . ' 23:59:59');
        }

        // Filter by year and period (Quarterly)
        if (!empty($filters['year'])) {
            $year = $filters['year'];
            if (!empty($filters['period'])) {
                if ($filters['period'] === 'q1') {
                    $query->whereBetween('transactions.created_at', [
                        "{$year}-01-01 00:00:00",
                        "{$year}-03-31 23:59:59"
                    ]);
                } elseif ($filters['period'] === 'q2') {
                    $query->whereBetween('transactions.created_at', [
                        "{$year}-04-01 00:00:00",
                        "{$year}-06-30 23:59:59"
                    ]);
                } elseif ($filters['period'] === 'q3') {
                    $query->whereBetween('transactions.created_at', [
                        "{$year}-07-01 00:00:00",
                        "{$year}-09-30 23:59:59"
                    ]);
                } elseif ($filters['period'] === 'q4') {
                    $query->whereBetween('transactions.created_at', [
                        "{$year}-10-01 00:00:00",
                        "{$year}-12-31 23:59:59"
                    ]);
                }
            } else {
                // Just filter by year
                $query->whereYear('transactions.created_at', $year);
            }
        }

        // Filter by requester
        if (!empty($filters['requested_by'])) {
            // Parse the requested_by value to determine type and id
            if (strpos($filters['requested_by'], 'user_') === 0) {
                $userId = str_replace('user_', '', $filters['requested_by']);
                $query->where('created_by', $userId);
            } elseif (strpos($filters['requested_by'], 'staff_') === 0) {
                $staffId = str_replace('staff_', '', $filters['requested_by']);
                $query->where('requested_by_staff_id', $staffId);
            } else {
                // Legacy support - assume it's a user ID
                $query->where('created_by', $filters['requested_by']);
            }
        }

        // Filter by process status (on_time, beyond_process, overdue)
        if (!empty($filters['process_status'])) {
            $processStatus = $filters['process_status'];
            $now = system_now();

            $query->where(function ($q) use ($processStatus, $now) {
                if ($processStatus === 'on_time') {
                    // On time: either completed before due date OR still in progress and not past due date
                    $q->where(function ($subQ) use ($now) {
                        // Completed on time
                        $subQ->whereIn('transaction_status', ['completed', 'cancelled'])
                            ->whereNotNull('due_date')
                            ->whereColumn('completed_at', '<=', 'due_date');
                    })->orWhere(function ($subQ) use ($now) {
                        // In progress and not past due
                        $subQ->whereNotIn('transaction_status', ['completed', 'cancelled'])
                            ->whereNotNull('due_date')
                            ->where('due_date', '>=', $now);
                    });
                } elseif ($processStatus === 'beyond_process') {
                    // Beyond process: in progress and 1-2 days past due date
                    $q->whereNotIn('transaction_status', ['completed', 'cancelled'])
                        ->whereNotNull('due_date')
                        ->where('due_date', '<', $now)
                        ->where('due_date', '>=', $now->copy()->subDays(2));
                } elseif ($processStatus === 'overdue') {
                    // Overdue: completed after due date OR in progress more than 2 days past due
                    $q->where(function ($subQ) use ($now) {
                        // Completed overdue
                        $subQ->whereIn('transaction_status', ['completed', 'cancelled'])
                            ->whereNotNull('due_date')
                            ->whereColumn('completed_at', '>', 'due_date');
                    })->orWhere(function ($subQ) use ($now) {
                        // In progress and overdue
                        $subQ->whereNotIn('transaction_status', ['completed', 'cancelled'])
                            ->whereNotNull('due_date')
                            ->where('due_date', '<', $now->copy()->subDays(2));
                    });
                }
            });
        }

        return $query;
    }

    /**
     * Build filters array from request
     *
     * @param \Illuminate\Http\Request $request
     * @return array
     */
    public function buildFiltersFromRequest($request): array
    {
        return [
            'report_type' => $request->input('report_type', 'created'),
            'report_status' => $request->input('report_status'),
            'transaction_type_id' => $request->input('transaction_type_id'),
            'classification' => $request->input('classification'),
            'origin_department_id' => $request->input('origin_department_id'),
            'reviewer_department_id' => $request->input('reviewer_department_id'),
            'status' => $request->input('status'),
            'date_from' => $request->input('date_from'),
            'date_to' => $request->input('date_to'),
            'requested_by' => $request->input('requested_by'),
            'year' => $request->input('year'),
            'period' => $request->input('period'),
            'process_status' => $request->input('process_status'),
            'time_method' => 'office_days', // Always use office_days
        ];
    }

    /**
     * Apply date filters to query
     *
     * @param Builder $query
     * @param array $filters
     * @param string $dateColumn
     * @return Builder
     */
    public function applyDateFilters(Builder $query, array $filters, string $dateColumn = 'created_at'): Builder
    {
        if (!empty($filters['date_from'])) {
            $query->where($dateColumn, '>=', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $query->where($dateColumn, '<=', $filters['date_to'] . ' 23:59:59');
        }

        return $query;
    }

    /**
     * Apply year and period filters to query
     *
     * @param Builder $query
     * @param array $filters
     * @param string $dateColumn
     * @return Builder
     */
    public function applyYearPeriodFilters(Builder $query, array $filters, string $dateColumn = 'created_at'): Builder
    {
        if (!empty($filters['year'])) {
            $year = $filters['year'];
            if (!empty($filters['period'])) {
                if ($filters['period'] === 'jan-jun') {
                    $query->whereBetween($dateColumn, [
                        "{$year}-01-01 00:00:00",
                        "{$year}-06-30 23:59:59"
                    ]);
                } elseif ($filters['period'] === 'jul-dec') {
                    $query->whereBetween($dateColumn, [
                        "{$year}-07-01 00:00:00",
                        "{$year}-12-31 23:59:59"
                    ]);
                }
            } else {
                $query->whereYear($dateColumn, $year);
            }
        }

        return $query;
    }
}

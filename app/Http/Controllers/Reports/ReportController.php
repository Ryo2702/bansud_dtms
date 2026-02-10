<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Models\TransactionType;
use App\Models\TransactionReviewer;
use App\Models\User;
use App\Models\Department;
use App\Models\AssignStaff;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\TransactionReportExport;
use App\Exports\TransactionReportPdfExport;
use App\Services\TimeCalculationService;
use Barryvdh\DomPDF\Facade\Pdf;

class ReportController extends Controller
{
    /**
     * Display the reports index page (Admin - Global View)
     */
    public function adminReport(Request $request)
    {
        $user = Auth::user();


        // Get filter parameters
        $filters = [
            'report_type' => $request->input('report_type', 'created'), // created or reviewed
            'report_status' => $request->input('report_status'), // For created: cancelled; For reviewed: pending, returned, approved
            'transaction_type_id' => $request->input('transaction_type_id'),
            'department_id' => $request->input('department_id'),
            'status' => $request->input('status'),
            'date_from' => $request->input('date_from'),
            'date_to' => $request->input('date_to'),
            'requested_by' => $request->input('requested_by'),
            'year' => $request->input('year'),
            'period' => $request->input('period'),
            'process_status' => $request->input('process_status'), // Filter for on_time, beyond_process, overdue
            'time_method' => 'office_days', // Always use office_days
        ];

        // Get all transaction types for filter dropdown
        $transactionTypes = TransactionType::active()->orderBy('name')->get();

        // Get all departments for filter dropdown
        $departments = Department::orderBy('name')->get();

        // Get all users who have created transactions (Global - for Admin)
        $userRequesters = User::whereHas('transactionsCreated')->orderBy('first_name')->orderBy('last_name')->get();
        $staffRequesters = AssignStaff::whereHas('transactionsRequested')
            ->where('is_active', true)
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get();

        // Combine both into a single collection for the dropdown
        $requesters = collect([
            ['label' => 'Users', 'options' => $userRequesters->map(fn($u) => ['type' => 'user', 'id' => $u->id, 'name' => $u->full_name])],
            ['label' => 'Staff', 'options' => $staffRequesters->map(fn($s) => ['type' => 'staff', 'id' => $s->id, 'name' => $s->full_name])]
        ]);

        // Get statistics (Global)
        $stats = $this->getGlobalStatistics($filters);

        // Get global reviewer statistics
        $reviewerStats = $this->getGlobalReviewerStatistics($filters);

        // Get years for year filter dropdown
        $availableYears = Transaction::selectRaw('DISTINCT YEAR(created_at) as year')
            ->orderBy('year', 'desc')
            ->pluck('year');

        // Check if AJAX request for dynamic data
        if ($request->wantsJson()) {
            return $this->getReportData($filters);
        }

        return view('reports.admin-report', compact(
            'transactionTypes',
            'departments',
            'requesters',
            'filters',
            'stats',
            'reviewerStats',
            'availableYears',
            'user'
        ));
    }

    /**
     * Get report data for AJAX requests
     */
    protected function getReportData($filters)
    {
        $reportType = $filters['report_type'] ?? 'created';
        $reportStatus = $filters['report_status'] ?? null;

        if ($reportType === 'created') {
            // Get created transactions
            $query = Transaction::query()
                ->with(['creator', 'workflow.transactionType', 'department', 'originDepartment', 'requestedByStaff', 'reviewers']);

            // Apply filters
            $query = $this->applyFilters($query, $filters, false);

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
                    // Check if any review was beyond time
                    $isBeyondTime = $tx->reviewers
                        ->filter(function ($review) {
                            return $review->due_date && $review->reviewed_at && $review->reviewed_at > $review->due_date;
                        })
                        ->isNotEmpty();

                    // Get offices involved from workflow steps
                    $officesInvolved = [];
                    if ($tx->workflow && $tx->workflow->workflow_config && isset($tx->workflow->workflow_config['steps'])) {
                        // Extract department names from workflow_config steps
                        foreach ($tx->workflow->workflow_config['steps'] as $step) {
                            if (isset($step['department_name'])) {
                                $officesInvolved[] = $step['department_name'];
                            }
                        }
                        $officesInvolved = array_unique($officesInvolved);
                    }

                    // Calculate process status
                    $processStatus = $this->calculateProcessStatus($tx);

                    // Calculate processing time using selected method
                    $processingTime = $this->calculateOverallProcessingTimeWithMethod($tx, $timeMethod);

                    // Get iteration number
                    $iterationNumber = $tx->revision_number ?: 1;

                    return [
                        'id' => $tx->id,
                        'transaction_code' => $tx->transaction_code,
                        'type' => $tx->workflow?->transactionType?->name,
                        'department' => $tx->department?->name,
                        'origin_department' => $tx->originDepartment?->name ?? $tx->department?->name,
                        'offices_involved' => $officesInvolved,
                        'created_by' => $tx->requestedByStaff ? $tx->requestedByStaff->full_name : $tx->creator?->name,
                        'status' => $tx->transaction_status,
                        'process_status' => $processStatus,
                        'processing_time' => $processingTime,
                        'is_beyond_time' => $isBeyondTime,
                        'created_at' => $tx->created_at?->format('M d, Y H:i'),
                        'updated_at' => $tx->updated_at?->format('M d, Y H:i'),
                        'iteration_number' => $iterationNumber,
                        'resubmission_count' => $iterationNumber > 1 ? ($iterationNumber - 1) : 0,
                    ];
                });

            // Calculate stats with process status breakdown
            $statsOnTime = $transactions->where('process_status', 'on_time')->count();
            $statsBeyond = $transactions->where('process_status', 'beyond_process')->count();
            $statsOverdue = $transactions->where('process_status', 'overdue')->count();

            // Collect transaction objects for processing time calculation
            $txObjects = $query->orderBy('created_at', 'desc')->limit(100)->get();
            $processingTime = $this->getProcessingTimeData($txObjects);

            return response()->json([
                'stats' => [
                    'total' => $transactions->count(),
                    'on_time' => $statsOnTime,
                    'beyond_process' => $statsBeyond,
                    'overdue' => $statsOverdue,
                ],
                'transactions' => $transactions,
                'processing_time' => $processingTime
            ]);
        } elseif ($reportType === 'reviewed') {
            // Get reviewed transactions
            $query = TransactionReviewer::query()
                ->with(['transaction.workflow.transactionType', 'transaction.creator', 'transaction.originDepartment', 'transaction.requestedByStaff', 'reviewer', 'department']);

            // Apply review status filter
            if ($reportStatus === 'approved') {
                $query->where('status', 'approved');
            } elseif ($reportStatus === 'returned') {
                $query->where('status', 're_submit');
            } elseif ($reportStatus === 'pending') {
                $query->where('status', 'pending');
            }

            // Apply other filters
            if (!empty($filters['transaction_type_id'])) {
                $query->whereHas('transaction.workflow', function ($q) use ($filters) {
                    $q->where('transaction_type_id', $filters['transaction_type_id']);
                });
            }

            if (!empty($filters['department_id'])) {
                $query->where('department_id', $filters['department_id']);
            }

            if (!empty($filters['date_from'])) {
                $query->where('transaction_reviewers.created_at', '>=', $filters['date_from']);
            }

            if (!empty($filters['date_to'])) {
                $query->where('transaction_reviewers.created_at', '<=', $filters['date_to'] . ' 23:59:59');
            }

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

            $timeMethod = $filters['time_method'] ?? 'office_days';

            $reviews = $query->orderBy('transaction_reviewers.created_at', 'desc')
                ->limit(100)
                ->get()
                ->map(function ($review) use ($timeMethod) {
                    $statusLabels = [
                        'pending' => 'Pending',
                        're_submit' => 'Returned',
                        'approved' => 'Approved'
                    ];

                    // Check if review was beyond due date
                    $isBeyondTime = false;
                    if ($review->due_date && $review->reviewed_at) {
                        $isBeyondTime = $review->reviewed_at > $review->due_date;
                    }

                    // Get offices involved from workflow steps
                    $officesInvolved = [];
                    if ($review->transaction && $review->transaction->workflow && $review->transaction->workflow->workflow_config && isset($review->transaction->workflow->workflow_config['steps'])) {
                        // Extract department names from workflow_config steps
                        foreach ($review->transaction->workflow->workflow_config['steps'] as $step) {
                            if (isset($step['department_name'])) {
                                $officesInvolved[] = $step['department_name'];
                            }
                        }
                        $officesInvolved = array_unique($officesInvolved);
                    }

                    // Use the review's processing_time_status if available, otherwise calculate from transaction
                    $processStatus = $review->processing_time_status ?? $this->calculateProcessStatus($review->transaction);

                    // Calculate processing time using selected method
                    $processingTime = $this->calculateOverallProcessingTimeWithMethod($review->transaction, $timeMethod);

                    // Get iteration number
                    $iterationNumber = $review->iteration_number ?: ($review->transaction?->revision_number ?: 1);

                    return [
                        'id' => $review->id,
                        'transaction_code' => $review->transaction?->transaction_code,
                        'type' => $review->transaction?->workflow?->transactionType?->name,
                        'reviewer' => $review->reviewer?->full_name,
                        'department' => $review->department?->name,
                        'origin_department' => $review->transaction?->originDepartment?->name ?? $review->transaction?->department?->name,
                        'offices_involved' => array_values($officesInvolved),
                        'status' => $review->status,
                        'status_label' => $statusLabels[$review->status] ?? $review->status,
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
                });

            // Calculate stats with process status breakdown
            $statsOnTime = $reviews->where('process_status', 'on_time')->count();
            $statsBeyond = $reviews->where('process_status', 'beyond_process')->count();
            $statsOverdue = $reviews->where('process_status', 'overdue')->count();

            // Get transactions for processing time calculation
            $reviewObjects = $query->orderBy('created_at', 'desc')->limit(100)->get();
            $processingTime = $this->getProcessingTimeData($reviewObjects->pluck('transaction')->filter());

            return response()->json([
                'stats' => [
                    'total' => $reviews->count(),
                    'on_time' => $statsOnTime,
                    'beyond_process' => $statsBeyond,
                    'overdue' => $statsOverdue,
                ],
                'reviews' => $reviews,
                'processing_time' => $processingTime
            ]);
        }

        return response()->json([
            'stats' => ['total' => 0],
            'transactions' => [],
            'reviews' => []
        ]);
    }

    /**
     * Display department-level reports (Head - Origin Department View)
     */
    public function headReport(Request $request)
    {
        $user = Auth::user();

        // Check if user has department
        if (!$user->department_id) {
            abort(403, 'You are not assigned to any department.');
        }

        // Get filter parameters
        $filters = [
            'report_type' => $request->input('report_type', 'created'), // created or reviewed
            'report_status' => $request->input('report_status'), // For created: completed, returned, cancelled; For reviewed: pending, returned, approved
            'transaction_type_id' => $request->input('transaction_type_id'),
            'status' => $request->input('status'),
            'date_from' => $request->input('date_from'),
            'date_to' => $request->input('date_to'),
            'requested_by' => $request->input('requested_by'),
            'year' => $request->input('year'),
            'period' => $request->input('period'),
            'process_status' => $request->input('process_status'), // Filter for on_time, beyond_process, overdue
            'time_method' => 'office_days', // Always use office_days
        ];

        // Get all transaction types for filter dropdown
        $transactionTypes = TransactionType::active()->orderBy('name')->get();

        // Get users who have created transactions from this department
        $userRequesters = User::whereHas('transactionsCreated')
            ->where(function($q) use ($user) {
                $q->where('department_id', $user->department_id)
                  ->orWhere('id', $user->id);
            })
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get();

        $staffRequesters = AssignStaff::whereHas('transactionsRequested')
            ->where('is_active', true)
            ->where('department_id', $user->department_id)
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get();

        // Combine both into a single collection for the dropdown
        $requesters = collect([
            ['label' => 'Users', 'options' => $userRequesters->map(fn($u) => ['type' => 'user', 'id' => $u->id, 'name' => $u->full_name])],
            ['label' => 'Staff', 'options' => $staffRequesters->map(fn($s) => ['type' => 'staff', 'id' => $s->id, 'name' => $s->full_name])]
        ]);

        // Get statistics for this department only
        $stats = $this->getDepartmentStatistics($filters, $user->department_id);

        // Get reviewer statistics for this department
        $reviewerStats = $this->getDepartmentReviewerStatistics($filters, $user->department_id);

        // Get years for year filter dropdown
        $availableYears = Transaction::selectRaw('DISTINCT YEAR(created_at) as year')
            ->orderBy('year', 'desc')
            ->pluck('year');

        // Check if AJAX request for dynamic data
        if ($request->wantsJson()) {
            return $this->getHeadReportData($filters, $user->department_id);
        }

        return view('reports.head-report', compact(
            'transactionTypes',
            'requesters',
            'filters',
            'stats',
            'reviewerStats',
            'availableYears',
            'user'
        ));
    }

    /**
     * Get report data for Head AJAX requests (department-filtered)
     */
    protected function getHeadReportData($filters, $departmentId)
    {
        $reportType = $filters['report_type'] ?? 'created';
        $reportStatus = $filters['report_status'] ?? null;

        if ($reportType === 'created') {
            // Get created transactions from this department
            $query = Transaction::query()
                ->with(['creator', 'workflow.transactionType', 'department', 'originDepartment', 'requestedByStaff', 'reviewers'])
                ->where('origin_department_id', $departmentId);

            // Apply filters
            $query = $this->applyFilters($query, $filters, true);

            $timeMethod = $filters['time_method'] ?? 'office_days';

            $transactions = $query->orderBy('created_at', 'desc')
                ->limit(100)
                ->get()
                ->map(function ($tx) use ($timeMethod) {
                    // Check if any review was beyond time
                    $isBeyondTime = $tx->reviewers
                        ->filter(function ($review) {
                            return $review->due_date && $review->reviewed_at && $review->reviewed_at > $review->due_date;
                        })
                        ->isNotEmpty();

                    // Get offices involved from workflow steps
                    $officesInvolved = [];
                    if ($tx->workflow && $tx->workflow->workflow_config && isset($tx->workflow->workflow_config['steps'])) {
                        foreach ($tx->workflow->workflow_config['steps'] as $step) {
                            if (isset($step['department_name'])) {
                                $officesInvolved[] = $step['department_name'];
                            }
                        }
                        $officesInvolved = array_unique($officesInvolved);
                    }

                    // Calculate process status
                    $processStatus = $this->calculateProcessStatus($tx);

                    // Calculate processing time using selected method
                    $processingTime = $this->calculateOverallProcessingTimeWithMethod($tx, $timeMethod);

                    // Get iteration number
                    $iterationNumber = $tx->revision_number ?: 1;

                    return [
                        'id' => $tx->id,
                        'transaction_code' => $tx->transaction_code,
                        'type' => $tx->workflow?->transactionType?->name,
                        'department' => $tx->department?->name,
                        'origin_department' => $tx->originDepartment?->name ?? $tx->department?->name,
                        'offices_involved' => array_values($officesInvolved),
                        'created_by' => $tx->requestedByStaff ? $tx->requestedByStaff->full_name : $tx->creator?->name,
                        'status' => $tx->transaction_status,
                        'process_status' => $processStatus,
                        'processing_time' => $processingTime,
                        'is_beyond_time' => $isBeyondTime,
                        'created_at' => $tx->created_at?->format('M d, Y H:i'),
                        'updated_at' => $tx->updated_at?->format('M d, Y H:i'),
                        'iteration_number' => $iterationNumber,
                        'resubmission_count' => $iterationNumber > 1 ? ($iterationNumber - 1) : 0,
                    ];
                });

            // Calculate stats with process status breakdown
            $statsOnTime = $transactions->where('process_status', 'on_time')->count();
            $statsBeyond = $transactions->where('process_status', 'beyond_process')->count();
            $statsOverdue = $transactions->where('process_status', 'overdue')->count();

            return response()->json([
                'stats' => [
                    'total' => $transactions->count(),
                    'on_time' => $statsOnTime,
                    'beyond_process' => $statsBeyond,
                    'overdue' => $statsOverdue,
                ],
                'transactions' => $transactions
            ]);
        } elseif ($reportType === 'reviewed') {
            // Get reviewed transactions from this department
            $query = TransactionReviewer::query()
                ->with(['transaction.workflow.transactionType', 'transaction.creator', 'transaction.originDepartment', 'transaction.requestedByStaff', 'reviewer', 'department'])
                ->where('department_id', $departmentId);

            // Apply review status filter
            if ($reportStatus === 'approved') {
                $query->where('status', 'approved');
            } elseif ($reportStatus === 'returned') {
                $query->where('status', 're_submit');
            } elseif ($reportStatus === 'pending') {
                $query->where('status', 'pending');
            }

            // Apply other filters
            if (!empty($filters['transaction_type_id'])) {
                $query->whereHas('transaction.workflow', function ($q) use ($filters) {
                    $q->where('transaction_type_id', $filters['transaction_type_id']);
                });
            }

            if (!empty($filters['date_from'])) {
                $query->where('transaction_reviewers.created_at', '>=', $filters['date_from']);
            }

            if (!empty($filters['date_to'])) {
                $query->where('transaction_reviewers.created_at', '<=', $filters['date_to'] . ' 23:59:59');
            }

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

            $timeMethod = $filters['time_method'] ?? 'office_days';

            $reviews = $query->orderBy('transaction_reviewers.created_at', 'desc')
                ->limit(100)
                ->get()
                ->map(function ($review) use ($timeMethod) {
                    $statusLabels = [
                        'pending' => 'Pending',
                        're_submit' => 'Returned',
                        'approved' => 'Approved'
                    ];

                    // Check if review was beyond due date
                    $isBeyondTime = false;
                    if ($review->due_date && $review->reviewed_at) {
                        $isBeyondTime = $review->reviewed_at > $review->due_date;
                    }

                    // Get offices involved from workflow steps
                    $officesInvolved = [];
                    if ($review->transaction && $review->transaction->workflow && $review->transaction->workflow->workflow_config && isset($review->transaction->workflow->workflow_config['steps'])) {
                        foreach ($review->transaction->workflow->workflow_config['steps'] as $step) {
                            if (isset($step['department_name'])) {
                                $officesInvolved[] = $step['department_name'];
                            }
                        }
                        $officesInvolved = array_unique($officesInvolved);
                    }

                    // Use the review's processing_time_status if available, otherwise calculate from transaction
                    $processStatus = $review->processing_time_status ?? $this->calculateProcessStatus($review->transaction);

                    // Calculate processing time using selected method
                    $processingTime = $this->calculateOverallProcessingTimeWithMethod($review->transaction, $timeMethod);

                    // Get iteration number
                    $iterationNumber = $review->iteration_number ?: ($review->transaction?->revision_number ?: 1);

                    return [
                        'id' => $review->id,
                        'transaction_code' => $review->transaction?->transaction_code,
                        'type' => $review->transaction?->workflow?->transactionType?->name,
                        'reviewer' => $review->reviewer?->full_name,
                        'department' => $review->department?->name,
                        'origin_department' => $review->transaction?->originDepartment?->name ?? $review->transaction?->department?->name,
                        'offices_involved' => array_values($officesInvolved),
                        'status' => $review->status,
                        'status_label' => $statusLabels[$review->status] ?? $review->status,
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
                });

            // Calculate stats with process status breakdown
            $statsOnTime = $reviews->where('process_status', 'on_time')->count();
            $statsBeyond = $reviews->where('process_status', 'beyond_process')->count();
            $statsOverdue = $reviews->where('process_status', 'overdue')->count();

            return response()->json([
                'stats' => [
                    'total' => $reviews->count(),
                    'on_time' => $statsOnTime,
                    'beyond_process' => $statsBeyond,
                    'overdue' => $statsOverdue,
                ],
                'reviews' => $reviews
            ]);
        }

        return response()->json([
            'stats' => ['total' => 0],
            'transactions' => [],
            'reviews' => []
        ]);
    }

    /**
     * Get global transaction statistics (Admin only - all transactions)
     */
    protected function getGlobalStatistics($filters)
    {
        $query = Transaction::query();

        // Apply filters only (no role-based restrictions)
        $query = $this->applyFilters($query, $filters, false);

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

    /**global reviewer statistics (Admin - all reviewers)
     */
    protected function getGlobalReviewerStatistics($filters)
    {
        $query = TransactionReviewer::query()
            ->join('transactions', 'transaction_reviewers.transaction_id', '=', 'transactions.id');

        // Apply transaction filters
        if (!empty($filters['transaction_type_id'])) {
            $query->join('workflows', 'transactions.workflow_id', '=', 'workflows.id')
                ->where('workflows.transaction_type_id', $filters['transaction_type_id']);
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

        // Year and Period filters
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
     * Get
     * Get department-level transaction statistics (Head only - origin department)
     */
    protected function getDepartmentStatistics($filters, $departmentId)
    {
        $query = Transaction::query();

        // Filter by origin department
        $query->where('transactions.origin_department_id', $departmentId);

        // Apply filters
        $query = $this->applyFilters($query, $filters, true);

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
     * Apply filters to query
     */
    protected function applyFilters($query, $filters, $isDepartmentView = false)
    {
        $user = Auth::user();

        // Filter by report type and status
        if (!empty($filters['report_type'])) {
            if ($filters['report_type'] === 'created') {
                // For created transactions, filter by report_status (e.g., cancelled)
                if (!empty($filters['report_status'])) {
                    $query->where('transaction_status', $filters['report_status']);
                }
            } elseif ($filters['report_type'] === 'reviewed') {
                // For reviewed transactions, join with transaction_reviewers
                if (!empty($filters['report_status'])) {
                    $query->whereHas('reviewers', function ($q) use ($filters) {
                        // Map report_status to reviewer status
                        if ($filters['report_status'] === 'approved') {
                            $q->where('status', 'approved');
                        } elseif ($filters['report_status'] === 'returned') {
                            $q->where('status', 're_submit');
                        } elseif ($filters['report_status'] === 'pending') {
                            $q->where('status', 'pending');
                        }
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

        // Filter by department (only for Admin global view)
        if (!$isDepartmentView && !empty($filters['department_id'])) {
            $query->where('department_id', $filters['department_id']);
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

        // Filter by year and period (Jan-Jun or Jul-Dec)
        if (!empty($filters['year'])) {
            $year = $filters['year'];
            if (!empty($filters['period'])) {
                if ($filters['period'] === 'jan-jun') {
                    $query->whereBetween('transactions.created_at', [
                        "{$year}-01-01 00:00:00",
                        "{$year}-06-30 23:59:59"
                    ]);
                } elseif ($filters['period'] === 'jul-dec') {
                    $query->whereBetween('transactions.created_at', [
                        "{$year}-07-01 00:00:00",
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
                        $subQ->where('transaction_status', 'completed')
                             ->whereNotNull('completed_at')
                             ->whereNotNull('due_date')
                             ->whereColumn('completed_at', '<=', 'due_date');
                    })->orWhere(function ($subQ) use ($now) {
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
                        $subQ->where('transaction_status', 'completed')
                             ->whereNotNull('completed_at')
                             ->whereNotNull('due_date')
                             ->whereColumn('completed_at', '>', 'due_date');
                    })->orWhere(function ($subQ) use ($now) {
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
     * Export report to Word
     */
    public function export(Request $request)
    {
        $user = Auth::user();

        $filters = [
            'report_type' => $request->input('report_type'),
            'report_status' => $request->input('report_status'),
            'transaction_type_id' => $request->input('transaction_type_id'),
            'department_id' => $request->input('department_id'),
            'status' => $request->input('status'),
            'date_from' => $request->input('date_from'),
            'date_to' => $request->input('date_to'),
            'requested_by' => $request->input('requested_by'),
            'year' => $request->input('year'),
            'period' => $request->input('period'),
            'process_status' => $request->input('process_status'),
            'time_method' => 'office_days', // Always use office_days
        ];

        // Log filters for debugging
        \Log::info('Export filters: ' . json_encode($filters));

        // Determine what to export based on report_type
        $reportType = $filters['report_type'] ?? 'created';
        $reportStatus = $filters['report_status'] ?? null;

        $transactions = collect();

        if ($reportType === 'created') {
            // Export created transactions
            $query = Transaction::with([
                'creator',
                'workflow.transactionType',
                'department',
                'requestedByStaff',
                'assignStaff',
                'originDepartment'
            ]);

            // Apply role-based filtering
            if ($user->hasRole('Head') && $user->department_id) {
                // For Head: filter by origin department
                $query->where('origin_department_id', $user->department_id);
            }

            // Apply report status filter for created transactions
            if (!empty($reportStatus)) {
                if ($reportStatus === 'completed') {
                    $query->where('transaction_status', 'completed');
                } elseif ($reportStatus === 'returned') {
                    $query->where('transaction_status', 'returned');
                } elseif ($reportStatus === 'cancelled') {
                    $query->where('transaction_status', 'cancelled');
                }
            }

            // Apply other filters
            $exportFilters = $filters;
            unset($exportFilters['report_type']);
            unset($exportFilters['report_status']);

            $query = $this->applyFilters($query, $exportFilters, $user->hasRole('Head'));
            $query->orderBy('created_at', 'desc');

            // Log the SQL query
            \Log::info('Export SQL: ' . $query->toSql());
            \Log::info('Export bindings: ' . json_encode($query->getBindings()));

            $transactions = $query->get();

        } elseif ($reportType === 'reviewed') {
            // Export reviewed transactions
            $query = TransactionReviewer::with([
                'transaction.creator',
                'transaction.workflow.transactionType',
                'transaction.department',
                'transaction.requestedByStaff',
                'transaction.assignStaff',
                'transaction.originDepartment',
                'reviewer'
            ]);

            // Apply role-based filtering
            if ($user->hasRole('Head') && $user->department_id) {
                $query->whereHas('transaction', function ($q) use ($user) {
                    $q->where('origin_department_id', $user->department_id);
                });
            }

            // Apply report status filter for reviewed transactions
            if (!empty($reportStatus)) {
                if ($reportStatus === 'approved') {
                    $query->where('status', 'approved');
                } elseif ($reportStatus === 'returned') {
                    $query->where('status', 're_submit');
                } elseif ($reportStatus === 'pending') {
                    $query->where('status', 'pending');
                }
            }

            // Apply other filters
            if (!empty($filters['transaction_type_id'])) {
                $query->whereHas('transaction.workflow', function ($q) use ($filters) {
                    $q->where('transaction_type_id', $filters['transaction_type_id']);
                });
            }

            if (!empty($filters['department_id'])) {
                $query->whereHas('transaction', function ($q) use ($filters) {
                    $q->where('department_id', $filters['department_id']);
                });
            }

            if (!empty($filters['date_from'])) {
                $query->where('transaction_reviewers.created_at', '>=', $filters['date_from']);
            }

            if (!empty($filters['date_to'])) {
                $query->where('transaction_reviewers.created_at', '<=', $filters['date_to'] . ' 23:59:59');
            }

            if (!empty($filters['year'])) {
                $year = $filters['year'];
                if (!empty($filters['period'])) {
                    if ($filters['period'] === 'jan-jun') {
                        $query->whereMonth('transaction_reviewers.created_at', '>=', 1)
                            ->whereMonth('transaction_reviewers.created_at', '<=', 6)
                            ->whereYear('transaction_reviewers.created_at', $year);
                    } elseif ($filters['period'] === 'jul-dec') {
                        $query->whereMonth('transaction_reviewers.created_at', '>=', 7)
                            ->whereMonth('transaction_reviewers.created_at', '<=', 12)
                            ->whereYear('transaction_reviewers.created_at', $year);
                    }
                } else {
                    $query->whereYear('transaction_reviewers.created_at', $year);
                }
            }

            $query->orderBy('transaction_reviewers.created_at', 'desc');

            // Get the reviews and map them to transaction format for export
            $reviews = $query->get();

            // Transform reviews to transaction-like format for export
            $transactions = $reviews->map(function ($review) {
                $transaction = $review->transaction;
                if ($transaction) {
                    // Add reviewer information to the transaction
                    $transaction->reviewer_name = $review->reviewer?->name ?? 'N/A';
                    $transaction->review_status = $review->status;
                    $transaction->reviewed_at = $review->reviewed_at;

                    // Add offices involved
                    $officesInvolved = [];
                    if ($transaction->workflow && $transaction->workflow->workflow_config && isset($transaction->workflow->workflow_config['steps'])) {
                        foreach ($transaction->workflow->workflow_config['steps'] as $step) {
                            if (isset($step['department_name'])) {
                                $officesInvolved[] = $step['department_name'];
                            }
                        }
                        $officesInvolved = array_unique($officesInvolved);
                    }
                    $transaction->offices_involved = $officesInvolved;
                }
                return $transaction;
            })->filter();
        }

        // Add offices_involved to created transactions if not already present
        if ($reportType === 'created' && $transactions->isNotEmpty()) {
            $transactions = $transactions->map(function ($transaction) {
                if (!isset($transaction->offices_involved)) {
                    $officesInvolved = [];
                    if ($transaction->workflow && $transaction->workflow->workflow_config && isset($transaction->workflow->workflow_config['steps'])) {
                        foreach ($transaction->workflow->workflow_config['steps'] as $step) {
                            if (isset($step['department_name'])) {
                                $officesInvolved[] = $step['department_name'];
                            }
                        }
                        $officesInvolved = array_unique($officesInvolved);
                    }
                    $transaction->offices_involved = $officesInvolved;
                }
                return $transaction;
            });
        }

        // Log for debugging
        \Log::info('Export transactions count: ' . $transactions->count());
        if ($transactions->count() > 0) {
            \Log::info('First transaction: ' . json_encode($transactions->first()->toArray()));
        }

        // Check if we have data
        if ($transactions->isEmpty()) {
            return back()->with('error', 'No transactions found matching the selected filters.');
        }

        // Generate PDF document
        $timeMethod = $filters['time_method'] ?? 'office_days';
        $export = new TransactionReportPdfExport($transactions, $timeMethod);
        $html = $export->generateHtml();

        // Generate PDF using DomPDF
        $pdf = Pdf::loadHTML($html);
        $pdf->setPaper('A4', 'landscape');

        // Save the document
        $filename = 'transaction-report-' . system_now()->format('Y-m-d') . '.pdf';

        // Return download response
        return $pdf->download($filename);
    }

    /**
     * Get reviewer statistics for a department (reviews on transactions from this department)
     */
    protected function getDepartmentReviewerStatistics($filters, $departmentId)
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
     * Calculate process status for a transaction
     */
    protected function calculateProcessStatus($transaction)
    {
        if (!$transaction || !$transaction->due_date) {
            return null;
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
     * Calculate overall processing time for a transaction
     */
    protected function calculateOverallProcessingTime($transaction)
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

            // Calculate processing time if completed
            if ($completedAt && $completedAt instanceof \Carbon\Carbon) {
                $totalHours = (int) $startedAt->diffInHours($completedAt);
                $days = (int) floor($totalHours / 24);
                $hours = $totalHours % 24;

                if ($days > 0) {
                    return "{$days} day(s), {$hours} hour(s)";
                } else {
                    return "{$totalHours} hour(s)";
                }
            } else {
                // In progress
                $totalHours = (int) $startedAt->diffInHours(system_now());
                $days = (int) floor($totalHours / 24);
                $hours = $totalHours % 24;

                if ($days > 0) {
                    return "{$days} day(s), {$hours} hour(s) (In Progress)";
                } else {
                    return "{$totalHours} hour(s) (In Progress)";
                }
            }
        } catch (\Exception $e) {
            return 'N/A';
        }
    }

    /**
     * Calculate overall processing time using the specified time method
     *
     * @param mixed $transaction
     * @param string $method 'office_days' or 'calendar_days'
     * @return string
     */
    protected function calculateOverallProcessingTimeWithMethod($transaction, string $method = 'office_days')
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
                $holidays = TimeCalculationService::getDefaultHolidays($startedAt->year);
                if ($endTime->year !== $startedAt->year) {
                    $holidays = array_merge($holidays, TimeCalculationService::getDefaultHolidays($endTime->year));
                }

                $totalMinutes = TimeCalculationService::calculateMinutes(
                    $startedAt,
                    $endTime,
                    'office_days',
                    $holidays,
                    '08:00',
                    '17:00'
                );

                $formatted = TimeCalculationService::formatMinutes($totalMinutes);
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
     * Get processing time data for transactions
     */
    protected function getProcessingTimeData($transactions)
    {
        return $transactions->map(function ($tx) {
            if (!$tx) {
                return null;
            }

            $startedAt = $tx->submitted_at ?? $tx->created_at;
            $completedAt = $tx->completed_at;
            $expectedTime = null;
            $processingTime = null;
            $status = null;

            // Calculate processing time if completed
            if ($startedAt && $completedAt) {
                $hours = $startedAt->diffInHours($completedAt);
                $days = $startedAt->diffInDays($completedAt);

                if ($days > 0) {
                    $processingTime = "{$days} day(s), " . ($hours % 24) . " hour(s)";
                } else {
                    $processingTime = "{$hours} hour(s)";
                }
            } elseif ($startedAt) {
                $hours = $startedAt->diffInHours(system_now());
                $days = $startedAt->diffInDays(system_now());

                if ($days > 0) {
                    $processingTime = "{$days} day(s), " . ($hours % 24) . " hour(s) (In Progress)";
                } else {
                    $processingTime = "{$hours} hour(s) (In Progress)";
                }
            }

            // Calculate expected time from due date
            if ($tx->due_date && $startedAt) {
                $expectedHours = $startedAt->diffInHours($tx->due_date);
                $expectedDays = $startedAt->diffInDays($tx->due_date);

                if ($expectedDays > 0) {
                    $expectedTime = "{$expectedDays} day(s), " . ($expectedHours % 24) . " hour(s)";
                } else {
                    $expectedTime = "{$expectedHours} hour(s)";
                }
            }

            // Determine status
            $status = $this->calculateProcessStatus($tx);

            // Get offices involved
            $officesInvolved = [];
            if ($tx->workflow && $tx->workflow->workflow_config && isset($tx->workflow->workflow_config['steps'])) {
                // Extract department names from workflow_config steps
                foreach ($tx->workflow->workflow_config['steps'] as $step) {
                    if (isset($step['department_name'])) {
                        $officesInvolved[] = $step['department_name'];
                    }
                }
                $officesInvolved = array_unique($officesInvolved);
            }

            return [
                'transaction_code' => $tx->transaction_code,
                'type' => $tx->workflow?->transactionType?->name,
                'origin_department' => $tx->originDepartment?->name ?? $tx->department?->name,
                'started_at' => $startedAt?->format('M d, Y H:i'),
                'completed_at' => $completedAt?->format('M d, Y H:i') ?? 'In Progress',
                'processing_time' => $processingTime,
                'expected_time' => $expectedTime,
                'status' => $status,
            ];
        })->filter()->values();
    }

    /**
     * Get processing metrics summary (uses composite index for efficiency)
     */
    protected function getProcessingMetricsSummary($filters = [])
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

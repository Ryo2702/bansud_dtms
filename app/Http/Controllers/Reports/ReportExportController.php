<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Models\TransactionReviewer;
use App\Exports\TransactionReportPdfExport;
use App\Services\Reports\ReportFilterService;
use App\Services\Reports\TransactionReportQuery;
use App\Services\TimeCalculationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Barryvdh\DomPDF\Facade\Pdf;

class ReportExportController extends Controller
{
    protected $filterService;
    protected $reportQuery;

    public function __construct(
        ReportFilterService $filterService,
        TransactionReportQuery $reportQuery
    ) {
        $this->filterService = $filterService;
        $this->reportQuery = $reportQuery;
    }

    /**
     * Export report to PDF
     */
    public function export(Request $request)
    {
        $user = Auth::user();

        // Build filters using service
        $filters = $this->filterService->buildFiltersFromRequest($request);

        // Enhance filters with display names for PDF
        if (!empty($filters['transaction_type_id'])) {
            $transactionType = \App\Models\TransactionType::find($filters['transaction_type_id']);
            if ($transactionType) {
                $filters['transaction_type_name'] = $transactionType->name;
            }
        }

        if (!empty($filters['department_id'])) {
            $department = \App\Models\Department::find($filters['department_id']);
            if ($department) {
                $filters['department_name'] = $department->name;
            }
        }

        if (!empty($filters['origin_department_id'])) {
            $department = \App\Models\Department::find($filters['origin_department_id']);
            if ($department) {
                $filters['origin_department_name'] = $department->name;
            }
        }

        if (!empty($filters['reviewer_department_id'])) {
            $department = \App\Models\Department::find($filters['reviewer_department_id']);
            if ($department) {
                $filters['reviewer_department_name'] = $department->name;
            }
        }

        // Log filters for debugging
        \Log::info('Export filters: ' . json_encode($filters));

        $reportType = $filters['report_type'] ?? 'created';
        $transactions = collect();
        
        // Determine if this should be treated as a head report.
        // Never trust a client-supplied flag; derive scope exclusively from the
        // server-side role.  Admins see all data; Heads see their department only.
        $isHeadReport = $user->hasRole('Head');

        if ($reportType === 'reviewed') {
            // Build query for reviewed transactions
            $query = TransactionReviewer::with([
                'transaction.creator',
                'transaction.workflow.transactionType',
                'transaction.department',
                'transaction.requestedByStaff',
                'transaction.assignStaff',
                'transaction.originDepartment',
                'reviewer',
                'department'
            ]);

            // Apply role-based filtering for Head
            if ($isHeadReport && $user->department_id) {
                $query->where('department_id', $user->department_id);
            }

            // Apply filters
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

            if (!empty($filters['origin_department_id'])) {
                $query->whereHas('transaction', function ($q) use ($filters) {
                    $q->where('origin_department_id', $filters['origin_department_id']);
                });
            }

            if (!empty($filters['reviewer_department_id'])) {
                $query->where('department_id', $filters['reviewer_department_id']);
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

            // Filter by process status
            if (!empty($filters['process_status'])) {
                $processStatus = $filters['process_status'];
                $now = system_now();

                $query->where(function ($q) use ($processStatus, $now) {
                    if ($processStatus === 'on_time') {
                        $q->where(function ($subQ) use ($now) {
                            $subQ->whereIn('status', ['approved', 'returned'])
                                ->whereNotNull('due_date')
                                ->whereColumn('reviewed_at', '<=', 'due_date');
                        })->orWhere(function ($subQ) use ($now) {
                            $subQ->whereNotIn('status', ['approved', 'returned'])
                                ->whereNotNull('due_date')
                                ->where('due_date', '>=', $now);
                        });
                    } elseif ($processStatus === 'beyond_process') {
                        $q->whereNotIn('status', ['approved', 'returned'])
                            ->whereNotNull('due_date')
                            ->where('due_date', '<', $now)
                            ->where('due_date', '>=', $now->copy()->subDays(2));
                    } elseif ($processStatus === 'overdue') {
                        $q->where(function ($subQ) use ($now) {
                            $subQ->whereIn('status', ['approved', 'returned'])
                                ->whereNotNull('due_date')
                                ->whereColumn('reviewed_at', '>', 'due_date');
                        })->orWhere(function ($subQ) use ($now) {
                            $subQ->whereNotIn('status', ['approved', 'returned'])
                                ->whereNotNull('due_date')
                                ->where('due_date', '<', $now->copy()->subDays(2));
                        });
                    }
                });
            }

            $query->orderBy('transaction_reviewers.created_at', 'desc');

            // Log the SQL query for debugging
            \Log::info('Export Reviewed SQL: ' . $query->toSql());
            \Log::info('Export Reviewed bindings: ' . json_encode($query->getBindings()));

            $reviews = $query->get();
            
            // Map reviews to transactions for PDF export
            $transactions = $reviews->map(function($review) use ($filters) {
                $transaction = $review->transaction;
                if ($transaction) {
                    // Add review-specific fields to transaction
                    $transaction->review_id = $review->id;
                    $transaction->review_status = $review->status;
                    $transaction->reviewed_at = $review->reviewed_at;
                    $transaction->reviewer_name = $review->reviewer?->full_name ?? 'N/A';
                    $transaction->reviewer_department = $review->department?->name ?? 'N/A';
                    $transaction->processing_time_status = $review->processing_time_status;
                    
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
            })->filter(); // Remove nulls
            
        } else {
            // For created transactions, use the original logic
            $query = Transaction::with([
                'creator',
                'workflow.transactionType',
                'department',
                'requestedByStaff',
                'assignStaff',
                'originDepartment',
                'reviewers.department'
            ]);

            // Apply role-based filtering
            if ($isHeadReport && $user->department_id) {
                // For Head: filter by origin department
                $query->where('origin_department_id', $user->department_id);
            }

            // Apply filters using service
            $query = $this->filterService->applyFilters($query, $filters, $isHeadReport);
            $query->orderBy('created_at', 'desc');

            // Log the SQL query for debugging
            \Log::info('Export SQL: ' . $query->toSql());
            \Log::info('Export bindings: ' . json_encode($query->getBindings()));

            $transactions = $query->get();

            // Add offices involved and department processing times to transactions
            if ($transactions->isNotEmpty()) {
                $timeMethod = $filters['time_method'] ?? 'office_days';
                $transactions = $transactions->map(function ($transaction) use ($timeMethod) {
                    $officesInvolved = [];
                    $departmentProcessingTimes = [];

                    // Extract offices from workflow config
                    if ($transaction->workflow && $transaction->workflow->workflow_config && isset($transaction->workflow->workflow_config['steps'])) {
                        foreach ($transaction->workflow->workflow_config['steps'] as $step) {
                            if (isset($step['department_name'])) {
                                $officesInvolved[] = $step['department_name'];
                            }
                        }
                        $officesInvolved = array_unique($officesInvolved);
                    }

                // Calculate actual processing time per department from reviewers
                foreach ($transaction->reviewers as $review) {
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

                    $transaction->offices_involved = $officesInvolved;
                    $transaction->department_processing_times = $departmentProcessingTimes;
                    return $transaction;
                });
            }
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
        $export = new TransactionReportPdfExport($transactions, $timeMethod, $filters);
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
     * Format processing time based on method
     */
    protected function formatProcessingTime(int $minutes, string $method = 'office_days'): string
    {
        if ($method === 'office_days') {
            return TimeCalculationService::formatMinutes($minutes);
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

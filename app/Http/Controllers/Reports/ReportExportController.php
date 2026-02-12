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

        // Log filters for debugging
        \Log::info('Export filters: ' . json_encode($filters));

        $reportType = $filters['report_type'] ?? 'created';
        $transactions = collect();

        if ($reportType === 'reviewed') {
            // For reviewed transactions, use the report query service
            $reportData = $this->reportQuery->getReviewedTransactions($filters);
            
            // Get the actual transaction models for the reviews
            $reviewIds = collect($reportData['reviews'])->pluck('id');
            $reviews = TransactionReviewer::with([
                'transaction.creator',
                'transaction.workflow.transactionType',
                'transaction.department',
                'transaction.requestedByStaff',
                'transaction.assignStaff',
                'transaction.originDepartment',
                'reviewer',
                'department'
            ])->whereIn('id', $reviewIds)->get();
            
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
            if ($user->hasRole('Head') && $user->department_id) {
                // For Head: filter by origin department
                $query->where('origin_department_id', $user->department_id);
            }

            // Apply filters using service
            $query = $this->filterService->applyFilters($query, $filters, $user->hasRole('Head'));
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

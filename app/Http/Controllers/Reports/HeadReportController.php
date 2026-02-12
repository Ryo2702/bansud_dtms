<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Models\TransactionType;
use App\Models\User;
use App\Models\AssignStaff;
use App\Services\Reports\ReportStatisticsService;
use App\Services\Reports\ReportFilterService;
use App\Services\Reports\TransactionReportQuery;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class HeadReportController extends Controller
{
    protected $statisticsService;
    protected $filterService;
    protected $reportQuery;

    public function __construct(
        ReportStatisticsService $statisticsService,
        ReportFilterService $filterService,
        TransactionReportQuery $reportQuery
    ) {
        $this->statisticsService = $statisticsService;
        $this->filterService = $filterService;
        $this->reportQuery = $reportQuery;
    }

    /**
     * Display department-level reports (Head - Origin Department View)
     */
    public function index(Request $request)
    {
        $user = Auth::user();

        // Check if user has department
        if (!$user->department_id) {
            abort(403, 'You are not assigned to any department.');
        }

        // Build filter parameters using service
        $filters = $this->filterService->buildFiltersFromRequest($request);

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

        // Get statistics for this department using service
        $query = Transaction::query()->where('transactions.origin_department_id', $user->department_id);
        $query = $this->filterService->applyFilters($query, $filters, true);
        $stats = $this->statisticsService->getDepartmentStatistics($filters, $user->department_id, $query);

        // Get reviewer statistics for this department using service
        $reviewerStats = $this->statisticsService->getDepartmentReviewerStatistics($filters, $user->department_id);

        // Get years for year filter dropdown
        $availableYears = Transaction::selectRaw('DISTINCT YEAR(created_at) as year')
            ->orderBy('year', 'desc')
            ->pluck('year');

        // Check if AJAX request for dynamic data
        if ($request->wantsJson()) {
            return $this->getReportData($filters, $user->department_id);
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
    protected function getReportData($filters, $departmentId)
    {
        // Get both created and reviewed transactions for this department using service
        $createdTransactions = $this->reportQuery->getCreatedTransactionsForDepartment($filters, $departmentId);
        $reviewedTransactions = $this->reportQuery->getReviewedTransactionsForDepartment($filters, $departmentId);

        return response()->json([
            'created_transactions' => $createdTransactions,
            'reviewed_transactions' => $reviewedTransactions,
        ]);
    }
}

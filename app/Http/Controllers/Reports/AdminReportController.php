<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Models\TransactionType;
use App\Models\User;
use App\Models\Department;
use App\Models\AssignStaff;
use App\Services\Reports\ReportStatisticsService;
use App\Services\Reports\ReportFilterService;
use App\Services\Reports\TransactionReportQuery;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminReportController extends Controller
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
     * Display the admin reports index page (Admin - Global View)
     */
    public function index(Request $request)
    {
        $user = Auth::user();

        // Build filter parameters using service
        $filters = $this->filterService->buildFiltersFromRequest($request);

        // Get all transaction types for filter dropdown
        $transactionTypes = TransactionType::active()->orderBy('name')->get();

        // Get all departments for filter dropdown
        $departments = Department::orderBy('name')->get();

        // Get all users who have created transactions (Global - for Admin)
        $userRequesters = User::whereHas('transactionsCreated')
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get();
            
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

        // Get statistics using service
        $query = Transaction::query();
        $query = $this->filterService->applyFilters($query, $filters, false);
        $stats = $this->statisticsService->getGlobalStatistics($filters, $query);

        // Get global reviewer statistics using service
        $reviewerStats = $this->statisticsService->getGlobalReviewerStatistics($filters);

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
        // Get both created and reviewed transactions using service
        $createdTransactions = $this->reportQuery->getCreatedTransactions($filters);
        $reviewedTransactions = $this->reportQuery->getReviewedTransactions($filters);

        return response()->json([
            'created_transactions' => $createdTransactions,
            'reviewed_transactions' => $reviewedTransactions,
        ]);
    }
}

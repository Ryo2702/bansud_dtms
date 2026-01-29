<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Models\TransactionType;
use App\Models\User;
use App\Models\Department;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\TransactionReportExport;

class ReportController extends Controller
{
    /**
     * Display the reports index page
     */
    public function index(Request $request)
    {
        $user = Auth::user();

        // Get filter parameters
        $filters = [
            'transaction_type_id' => $request->input('transaction_type_id'),
            'department_id' => $request->input('department_id'),
            'status' => $request->input('status'),
            'date_from' => $request->input('date_from'),
            'date_to' => $request->input('date_to'),
            'requested_by' => $request->input('requested_by'),
        ];

        // Get all transaction types for filter dropdown
        $transactionTypes = TransactionType::active()->orderBy('name')->get();

        // Get all departments for filter dropdown
        $departments = Department::orderBy('name')->get();

        // Get all users who have created transactions for filter dropdown
        $requesters = User::whereHas('transactionsCreated')->orderBy('name')->get();

        // Get statistics
        $stats = $this->getStatistics($filters);

        return view('reports.index', compact(
            'transactionTypes',
            'departments',
            'requesters',
            'filters',
            'stats',
            'user'
        ));
    }

    /**
     * Get transaction statistics based on filters
     */
    protected function getStatistics($filters)
    {
        $query = Transaction::query();

        // Apply filters
        $query = $this->applyFilters($query, $filters);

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

        // Get transactions by department
        $departmentCounts = (clone $query)
            ->join('departments', 'transactions.department_id', '=', 'departments.id')
            ->select('departments.name', DB::raw('count(*) as count'))
            ->groupBy('departments.id', 'departments.name')
            ->pluck('count', 'name')
            ->toArray();

        return [
            'total_transactions' => $totalTransactions,
            'status_counts' => $statusCounts,
            'type_counts' => $typeCounts,
            'unique_requesters' => $uniqueRequesters,
            'department_counts' => $departmentCounts,
        ];
    }

    /**
     * Show detailed report for a specific transaction type
     */
    public function show(Request $request, $typeSlug = null)
    {
        $user = Auth::user();

        // Get filter parameters
        $filters = [
            'transaction_type_id' => $request->input('transaction_type_id'),
            'department_id' => $request->input('department_id'),
            'status' => $request->input('status'),
            'date_from' => $request->input('date_from'),
            'date_to' => $request->input('date_to'),
            'requested_by' => $request->input('requested_by'),
        ];

        // If typeSlug is provided, find the transaction type
        $transactionType = null;
        if ($typeSlug) {
            $transactionType = TransactionType::where('slug', $typeSlug)->firstOrFail();
            $filters['transaction_type_id'] = $transactionType->id;
        }

        // Get all transaction types for filter dropdown
        $transactionTypes = TransactionType::active()->orderBy('name')->get();

        // Get all departments for filter dropdown
        $departments = Department::orderBy('name')->get();

        // Get all users who have created transactions for filter dropdown
        $requesters = User::whereHas('transactionsCreated')->orderBy('name')->get();

        // Build query with filters
        $query = Transaction::with(['creator', 'transactionType', 'workflow', 'department'])
            ->orderBy('created_at', 'desc');

        $query = $this->applyFilters($query, $filters);

        // Paginate results
        $transactions = $query->paginate(20)->withQueryString();

        // Get requesters list for this report
        $requestersList = $this->getRequestersList($filters);

        return view('reports.show', compact(
            'transactionType',
            'transactionTypes',
            'departments',
            'requesters',
            'transactions',
            'filters',
            'requestersList',
            'user'
        ));
    }

    /**
     * Get list of all requesters based on filters
     */
    protected function getRequestersList($filters)
    {
        $query = Transaction::query()
            ->with(['creator', 'department'])
            ->select('created_by', DB::raw('count(*) as request_count'))
            ->groupBy('created_by');

        // Apply filters (excluding requested_by filter)
        $filtersCopy = $filters;
        unset($filtersCopy['requested_by']);
        $query = $this->applyFilters($query, $filtersCopy);

        return $query->get()->map(function ($transaction) {
            $user = User::find($transaction->created_by);
            return [
                'user' => $user,
                'request_count' => $transaction->request_count,
                'department' => $user->department ?? null,
            ];
        });
    }

    /**
     * Apply filters to query
     */
    protected function applyFilters($query, $filters)
    {
        // Filter by transaction type
        if (!empty($filters['transaction_type_id'])) {
            $query->whereHas('workflow', function ($q) use ($filters) {
                $q->where('transaction_type_id', $filters['transaction_type_id']);
            });
        }

        // Filter by department
        if (!empty($filters['department_id'])) {
            $query->where('department_id', $filters['department_id']);
        }

        // Filter by status
        if (!empty($filters['status'])) {
            $query->where('transaction_status', $filters['status']);
        }

        // Filter by date range
        if (!empty($filters['date_from'])) {
            $query->where('created_at', '>=', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $query->where('created_at', '<=', $filters['date_to'] . ' 23:59:59');
        }

        // Filter by requester
        if (!empty($filters['requested_by'])) {
            $query->where('created_by', $filters['requested_by']);
        }

        return $query;
    }

    /**
     * Export report to Excel
     */
    public function export(Request $request)
    {
        $filters = [
            'transaction_type_id' => $request->input('transaction_type_id'),
            'department_id' => $request->input('department_id'),
            'status' => $request->input('status'),
            'date_from' => $request->input('date_from'),
            'date_to' => $request->input('date_to'),
            'requested_by' => $request->input('requested_by'),
        ];

        $query = Transaction::with(['creator', 'transactionType', 'workflow', 'department'])
            ->orderBy('created_at', 'desc');

        $query = $this->applyFilters($query, $filters);
        $transactions = $query->get();

        return Excel::download(
            new TransactionReportExport($transactions),
            'transaction-report-' . now()->format('Y-m-d') . '.xlsx'
        );
    }
}

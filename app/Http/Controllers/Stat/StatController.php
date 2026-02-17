<?php

namespace App\Http\Controllers\Stat;

use App\Http\Controllers\Controller;
use App\Models\Workflow;
use App\Models\TransactionType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StatController extends Controller
{

     protected function parseRange(Request $r): array
    {
        // supports ?range=7|30|90 or ?from=YYYY-MM-DD&to=YYYY-MM-DD
        if ($r->filled('from') && $r->filled('to')) {
            $from = $r->input('from').' 00:00:00';
            $to = $r->input('to').' 23:59:59';
        } else {
            $days = (int) $r->input('range', 30);
            $to = system_now()->endOfDay();
            $from = system_now()->subDays($days - 1)->startOfDay();
        }
        return [$from, $to];
    }

     public function workflowUsage(Request $r)
    {
        [$from, $to] = $this->parseRange($r);
        $transactionTypeId = $r->input('transaction_type_id');
        $cacheKey = "stats:workflow-usage:{$from}:{$to}:" . ($transactionTypeId ?? 'all');

        $resp = Cache::remember($cacheKey, 300, function () use ($from, $to, $transactionTypeId) {
            $query = DB::table('transactions')
                ->join('workflows', 'transactions.workflow_id', '=', 'workflows.id')
                ->select('workflows.transaction_type_id', DB::raw('count(*) as total'))
                ->whereNotNull('workflows.transaction_type_id')
                ->whereBetween('transactions.created_at', [$from, $to]);

            // Apply transaction type filter if provided
            if ($transactionTypeId) {
                $query->where('workflows.transaction_type_id', $transactionTypeId);
            }

            $rows = $query->groupBy('workflows.transaction_type_id')
                ->orderByDesc('total')
                ->limit(10)
                ->get();

            $data = $rows->map(function ($r) {
                $type = TransactionType::find($r->transaction_type_id);
                return [
                    'id' => $r->transaction_type_id,
                    'name' => $type?->name ?? 'Unknown',
                    'count' => (int) $r->total,
                ];
            })->values();

            $total_current = $rows->sum('total');

            // previous period
            $days = \Carbon\Carbon::parse($to)->diffInDays(\Carbon\Carbon::parse($from)) + 1;
            $prevTo = \Carbon\Carbon::parse($from)->subDay()->endOfDay();
            $prevFrom = \Carbon\Carbon::parse($prevTo)->subDays($days - 1)->startOfDay();
            $total_prev = DB::table('transactions')->whereBetween('created_at', [$prevFrom, $prevTo])->count();
            $percent_change = $total_prev ? round((($total_current - $total_prev) / $total_prev) * 100, 1) : null;

            // avg completion days (completed within current period)
            $avgSeconds = DB::table('transactions')
                ->whereNotNull('submitted_at')
                ->whereNotNull('completed_at')
                ->whereBetween('completed_at', [$from, $to])
                ->avg(DB::raw('TIMESTAMPDIFF(SECOND, submitted_at, completed_at)'));

            return [
                'data' => $data,
                'kpis' => [
                    'total_current' => (int) $total_current,
                    'total_previous' => (int) $total_prev,
                    'percent_change' => $percent_change,
                    'avg_completion_days' => $avgSeconds ? round($avgSeconds / 86400, 2) : null,
                ],
            ];
        });

        return response()->json($resp);
    }


     public function exportWorkflowUsage(Request $r)
    {
        [$from, $to] = $this->parseRange($r);
        $transactionTypeId = $r->input('transaction_type_id');

        $query = DB::table('transactions')
            ->join('workflows', 'transactions.workflow_id', '=', 'workflows.id')
            ->select('workflows.transaction_type_id', DB::raw('count(*) as total'))
            ->whereNotNull('workflows.transaction_type_id')
            ->whereBetween('transactions.created_at', [$from, $to]);

        if ($transactionTypeId) {
            $query->where('workflows.transaction_type_id', $transactionTypeId);
        }

        $rows = $query->groupBy('workflows.transaction_type_id')
            ->orderByDesc('total')
            ->get();

        $response = new StreamedResponse(function () use ($rows) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['transaction_type_id', 'transaction_type_name', 'count']);
            foreach ($rows as $r) {
                $type = TransactionType::find($r->transaction_type_id);
                fputcsv($handle, [$r->transaction_type_id, $type?->name ?? 'Unknown', $r->total]);
            }
            fclose($handle);
        }, 200);

        $filename = 'transaction-types-usage-'.system_now()->format('Ymd-His').'.csv';
        $response->headers->set('Content-Type','text/csv');
        $response->headers->set('Content-Disposition',"attachment; filename=\"{$filename}\"");
        return $response;
    }

    public function departmentRequests(Request $r)
    {
        $cacheKey = "stats:department-requests";
        $resp = Cache::remember($cacheKey, 300, function () {
            // Get transaction counts by department
            // Option 1: Count by the department_id directly on transactions table
            $rows = DB::table('transactions')
                ->join('departments', 'transactions.department_id', '=', 'departments.id')
                ->select('departments.name as department_name', 'departments.id as department_id', DB::raw('count(*) as total'))
                ->whereNotNull('transactions.department_id')
                ->groupBy('departments.id', 'departments.name')
                ->orderByDesc('total')
                ->get();

            $data = $rows->map(function ($r) {
                return [
                    'department' => $r->department_name,
                    'count' => (int) $r->total,
                ];
            })->values();

            return [
                'data' => $data,
            ];
        });

        return response()->json($resp);
    }

    public function transactionStatus(Request $r)
    {
        $cacheKey = "stats:transaction-status";
        $resp = Cache::remember($cacheKey, 300, function () {
            // Get transaction counts by status, excluding transactions created by admin users
            $rows = DB::table('transactions')
                ->join('users', 'transactions.created_by', '=', 'users.id')
                ->leftJoin('model_has_roles', function($join) {
                    $join->on('users.id', '=', 'model_has_roles.model_id')
                         ->where('model_has_roles.model_type', '=', 'App\\Models\\User');
                })
                ->leftJoin('roles', 'model_has_roles.role_id', '=', 'roles.id')
                ->select('transactions.transaction_status', DB::raw('count(*) as total'))
                ->whereNotNull('transactions.transaction_status')
                ->where(function($query) {
                    $query->whereNull('roles.name')
                          ->orWhere('roles.name', '!=', 'Admin');
                })
                ->groupBy('transactions.transaction_status')
                ->orderByDesc('total')
                ->get();

            $statusMap = [
                'pending' => 'Pending',
                'in_progress' => 'In Progress',
                'completed' => 'Completed',
                'resubmitted' => 'Resubmitted',
                'cancelled' => 'Cancelled',
                'returned' => 'Returned'
            ];

            $data = $rows->map(function ($r) use ($statusMap) {
                return [
                    'status' => $statusMap[$r->transaction_status] ?? ucfirst($r->transaction_status),
                    'count' => (int) $r->total,
                ];
            })->values();

            return [
                'data' => $data,
            ];
        });

        return response()->json($resp);
    }

    public function getTransactionTrends(Request $r)
    {
        $days = (int) $r->input('days', 30);
        $cacheKey = "stats:transaction-trends:{$days}";

        $resp = Cache::remember($cacheKey, 300, function () use ($days) {
            $startDate = system_now()->subDays($days - 1)->startOfDay();

            // Get transaction counts per day
            $rows = DB::table('transactions')
                ->select(
                    DB::raw('DATE(created_at) as date'),
                    DB::raw('count(*) as count')
                )
                ->where('created_at', '>=', $startDate)
                ->groupBy(DB::raw('DATE(created_at)'))
                ->orderBy('date', 'asc')
                ->get();

            // Fill in missing dates with zero counts
            $data = [];
            for ($i = $days - 1; $i >= 0; $i--) {
                $date = system_now()->subDays($i)->format('Y-m-d');
                $row = $rows->firstWhere('date', $date);
                $data[] = [
                    'date' => \Carbon\Carbon::parse($date)->format('M d'),
                    'count' => $row ? (int) $row->count : 0,
                ];
            }

            return [
                'data' => $data,
            ];
        });

        return response()->json($resp);
    }

    public function getProcessingTimeByDepartment(Request $r)
    {
        $cacheKey = "stats:processing-time-by-department";

        $resp = Cache::remember($cacheKey, 300, function () {
            // Get average processing time by department (from submitted to completed)
            $rows = DB::table('transactions')
                ->join('departments', 'transactions.department_id', '=', 'departments.id')
                ->select(
                    'departments.name as department_name',
                    DB::raw('AVG(TIMESTAMPDIFF(SECOND, submitted_at, completed_at)) / 86400 as avg_days')
                )
                ->whereNotNull('transactions.submitted_at')
                ->whereNotNull('transactions.completed_at')
                ->where('transactions.transaction_status', 'completed')
                ->groupBy('departments.id', 'departments.name')
                ->orderBy('avg_days', 'desc')
                ->limit(10)
                ->get();

            $data = $rows->map(function ($r) {
                return [
                    'department' => $r->department_name,
                    'avg_days' => round($r->avg_days, 2),
                ];
            })->values();

            return [
                'data' => $data,
            ];
        });

        return response()->json($resp);
    }

    public function getReviewerPerformance(Request $r)
    {
        $cacheKey = "stats:reviewer-performance";

        $resp = Cache::remember($cacheKey, 300, function () {
            // Get top reviewers by number of reviews completed in the last 30 days
            $rows = DB::table('transaction_reviewers')
                ->join('users', 'transaction_reviewers.reviewer_id', '=', 'users.id')
                ->select(
                    DB::raw("CONCAT(users.first_name, ' ', users.last_name) as reviewer_name"),
                    DB::raw('count(*) as review_count')
                )
                ->whereNotNull('transaction_reviewers.reviewed_at')
                ->where('transaction_reviewers.reviewed_at', '>=', system_now()->subDays(30))
                ->groupBy('transaction_reviewers.reviewer_id', 'users.first_name', 'users.last_name')
                ->orderBy('review_count', 'desc')
                ->limit(10)
                ->get();

            $data = $rows->map(function ($r) {
                return [
                    'reviewer' => $r->reviewer_name,
                    'count' => (int) $r->review_count,
                ];
            })->values();

            return [
                'data' => $data,
            ];
        });

        return response()->json($resp);
    }

}

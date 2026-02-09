<?php

namespace App\Http\Controllers\Head;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class HeadDashboardController extends Controller
{
    /**
     * Get current user's transaction status breakdown
     */
    public function getMyTransactionStatus(Request $request)
    {
        $userId = auth()->id();
        $cacheKey = "head:transaction-status:{$userId}";

        $resp = Cache::remember($cacheKey, 300, function () use ($userId) {
            $rows = DB::table('transactions')
                ->select('transaction_status', DB::raw('count(*) as total'))
                ->where('created_by', $userId)
                ->whereNotNull('transaction_status')
                ->groupBy('transaction_status')
                ->orderByDesc('total')
                ->get();

            $statusMap = [
                'pending' => 'Pending',
                'in_progress' => 'In Progress',
                'completed' => 'Completed',
                'resubmitted' => 'Resubmitted',
                'cancelled' => 'Cancelled'
            ];

            $data = $rows->map(function ($r) use ($statusMap) {
                return [
                    'status' => $statusMap[$r->transaction_status] ?? ucfirst(str_replace('_', ' ', $r->transaction_status)),
                    'count' => (int) $r->total,
                ];
            })->values();

            return [
                'data' => $data,
            ];
        });

        return response()->json($resp);
    }

    /**
     * Get current user's review activity breakdown
     */
    public function getMyReviewActivity(Request $request)
    {
        $userId = auth()->id();
        $cacheKey = "head:review-activity:{$userId}";

        $resp = Cache::remember($cacheKey, 300, function () use ($userId) {
            $rows = DB::table('transaction_reviewers')
                ->select('action', DB::raw('count(*) as total'))
                ->where('reviewer_id', $userId)
                ->whereNotNull('action')
                ->where('updated_at', '>=', system_now()->subDays(30))
                ->groupBy('action')
                ->orderByDesc('total')
                ->get();

            $actionMap = [
                'approved' => 'Approved',
                'rejected' => 'Rejected',
                'returned' => 'Returned'
            ];

            $data = $rows->map(function ($r) use ($actionMap) {
                return [
                    'action' => $actionMap[$r->action] ?? ucfirst($r->action),
                    'count' => (int) $r->total,
                ];
            })->values();

            return [
                'data' => $data,
            ];
        });

        return response()->json($resp);
    }

    /**
     * Get current user's transaction trends over time
     */
    public function getMyTransactionTrends(Request $request)
    {
        $userId = auth()->id();
        $days = (int) $request->input('days', 30);
        $cacheKey = "head:transaction-trends:{$userId}:{$days}";

        $resp = Cache::remember($cacheKey, 300, function () use ($userId, $days) {
            $startDate = system_now()->subDays($days - 1)->startOfDay();

            $rows = DB::table('transactions')
                ->select(
                    DB::raw('DATE(created_at) as date'),
                    DB::raw('count(*) as count')
                )
                ->where('created_by', $userId)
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
}

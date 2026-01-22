<?php

namespace App\Http\Controllers\Stat;

use App\Http\Controllers\Controller;
use App\Models\Workflow;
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
            $to = now()->endOfDay();
            $from = now()->subDays($days - 1)->startOfDay();
        }
        return [$from, $to];
    }

     public function workflowUsage(Request $r)
    {
        [$from, $to] = $this->parseRange($r);
        $cacheKey = "stats:workflow-usage:{$from}:{$to}";
        $resp = Cache::remember($cacheKey, 300, function () use ($from, $to) {
            $rows = DB::table('transactions')
                ->select('workflow_id', DB::raw('count(*) as total'))
                ->whereNotNull('workflow_id')
                ->whereBetween('created_at', [$from, $to])
                ->groupBy('workflow_id')
                ->orderByDesc('total')
                ->limit(10)
                ->get();

            $data = $rows->map(function ($r) {
                $wf = Workflow::find($r->workflow_id);
                return [
                    'id' => $r->workflow_id,
                    'name' => $wf?->transaction_name ?? $r->workflow_id,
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

        $rows = DB::table('transactions')
            ->select('workflow_id', DB::raw('count(*) as total'))
            ->whereNotNull('workflow_id')
            ->whereBetween('created_at', [$from, $to])
            ->groupBy('workflow_id')
            ->orderByDesc('total')
            ->get();

        $response = new StreamedResponse(function () use ($rows) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['workflow_id', 'workflow_name', 'count']);
            foreach ($rows as $r) {
                $wf = Workflow::find($r->workflow_id);
                fputcsv($handle, [$r->workflow_id, $wf?->transaction_name ?? $r->workflow_id, $r->total]);
            }
            fclose($handle);
        }, 200);

        $filename = 'workflow-usage-'.now()->format('Ymd-His').'.csv';
        $response->headers->set('Content-Type','text/csv');
        $response->headers->set('Content-Disposition',"attachment; filename=\"{$filename}\"");
        return $response;
    }
    
}

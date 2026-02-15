<?php

namespace App\Services;

use App\Models\DashboardMetricsCache;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class DashboardMetricsService
{
    /**
     * Cache duration in minutes
     */
    protected const CACHE_DURATION = 5;

    /**
     * Get or calculate a metric with caching
     */
    public function getMetric(string $metricKey, string $scope = 'global', ?int $scopeId = null, string $period = 'current', callable $calculator = null)
    {
        $cacheKey = $this->buildCacheKey($metricKey, $scope, $scopeId, $period);

        return Cache::remember($cacheKey, self::CACHE_DURATION * 60, function () use ($metricKey, $scope, $scopeId, $period, $calculator) {
            // Try to get from database cache first
            $cached = DashboardMetricsCache::where('metric_key', $metricKey)
                ->where('scope', $scope)
                ->where('scope_id', $scopeId)
                ->where('period', $period)
                ->where('expires_at', '>', system_now())
                ->first();

            if ($cached) {
                return $cached->metric_value;
            }

            // Calculate the metric
            $value = $calculator ? $calculator() : null;

            // Store in database cache
            DashboardMetricsCache::updateOrCreate(
                [
                    'metric_key' => $metricKey,
                    'scope' => $scope,
                    'scope_id' => $scopeId,
                    'period' => $period,
                ],
                [
                    'metric_value' => $value,
                    'calculated_at' => system_now(),
                    'expires_at' => system_now()->addMinutes(self::CACHE_DURATION),
                ]
            );

            return $value;
        });
    }

    /**
     * Build cache key
     */
    protected function buildCacheKey(string $metricKey, string $scope, ?int $scopeId, string $period): string
    {
        return sprintf('dashboard_metric:%s:%s:%s:%s', $metricKey, $scope, $scopeId ?? 'null', $period);
    }

    /**
     * Clear all cached metrics
     */
    public function clearAllMetrics(): void
    {
        Cache::tags(['dashboard_metrics'])->flush();
        DashboardMetricsCache::truncate();
    }

    /**
     * Clear specific metric
     */
    public function clearMetric(string $metricKey, string $scope = 'global', ?int $scopeId = null, string $period = 'current'): void
    {
        $cacheKey = $this->buildCacheKey($metricKey, $scope, $scopeId, $period);
        Cache::forget($cacheKey);

        DashboardMetricsCache::where('metric_key', $metricKey)
            ->where('scope', $scope)
            ->where('scope_id', $scopeId)
            ->where('period', $period)
            ->delete();
    }

    /**
     * Get transaction trends
     */
    public function getTransactionTrends(int $days = 30): array
    {
        return $this->getMetric("transaction_trends_{$days}", 'global', null, 'current', function () use ($days) {
            $startDate = system_now()->subDays($days - 1)->startOfDay();

            $rows = DB::table('transactions')
                ->select(
                    DB::raw('DATE(created_at) as date'),
                    DB::raw('count(*) as count')
                )
                ->where('created_at', '>=', $startDate)
                ->groupBy(DB::raw('DATE(created_at)'))
                ->orderBy('date', 'asc')
                ->get();

            $data = [];
            for ($i = $days - 1; $i >= 0; $i--) {
                $date = system_now()->subDays($i)->format('Y-m-d');
                $row = $rows->firstWhere('date', $date);
                $data[] = [
                    'date' => \Carbon\Carbon::parse($date)->format('M d'),
                    'count' => $row ? (int) $row->count : 0,
                ];
            }

            return $data;
        });
    }

    /**
     * Get processing time by department
     */
    public function getProcessingTimeByDepartment(): array
    {
        return $this->getMetric('processing_time_by_dept', 'global', null, 'current', function () {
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

            return $rows->map(function ($r) {
                return [
                    'department' => $r->department_name,
                    'avg_days' => round($r->avg_days, 2),
                ];
            })->values()->toArray();
        });
    }

    /**
     * Get reviewer performance
     */
    public function getReviewerPerformance(): array
    {
        return $this->getMetric('reviewer_performance', 'global', null, 'current', function () {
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

            return $rows->map(function ($r) {
                return [
                    'reviewer' => $r->reviewer_name,
                    'count' => (int) $r->review_count,
                ];
            })->values()->toArray();
        });
    }
}

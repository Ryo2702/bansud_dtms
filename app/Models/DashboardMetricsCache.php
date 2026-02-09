<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DashboardMetricsCache extends Model
{
    protected $table = 'dashboard_metrics_cache';

    protected $fillable = [
        'metric_key',
        'scope',
        'scope_id',
        'period',
        'metric_value',
        'metadata',
        'calculated_at',
        'expires_at',
    ];

    protected $casts = [
        'metric_value' => 'array',
        'metadata' => 'array',
        'calculated_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    /**
     * Scope: Active metrics (not expired)
     */
    public function scopeActive($query)
    {
        return $query->where('expires_at', '>', system_now());
    }

    /**
     * Scope: By metric key
     */
    public function scopeByKey($query, string $key)
    {
        return $query->where('metric_key', $key);
    }

    /**
     * Scope: By scope type
     */
    public function scopeByScope($query, string $scope, ?int $scopeId = null)
    {
        $query->where('scope', $scope);

        if ($scopeId !== null) {
            $query->where('scope_id', $scopeId);
        }

        return $query;
    }

    /**
     * Clean up expired metrics
     */
    public static function cleanupExpired(): int
    {
        return static::where('expires_at', '<=', system_now())->delete();
    }
}

<?php

namespace App\Services;

use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class DailyHourLimitService
{
    /**
     * Maximum daily processing hours (9 hours = 540 minutes)
     */
    const MAX_DAILY_HOURS = 9;
    const MAX_DAILY_MINUTES = 540;

    /**
     * Check if the daily hour limit feature is enabled
     */
    public static function isEnabled(): bool
    {
        return !cache('disable_hour_limit', false);
    }

    /**
     * Get the accumulated processing time for today (in minutes)
     * This includes all transactions created by the user today
     */
    public static function getAccumulatedMinutesToday(User $user): float
    {
        $today = Carbon::today();
        
        // Get all transactions created by this user today
        $transactions = Transaction::where('created_by', $user->id)
            ->whereDate('created_at', $today)
            ->get();

        $totalMinutes = 0;
        
        foreach ($transactions as $transaction) {
            // Get workflow's expected processing time
            $workflowMinutes = $transaction->workflow?->expected_processing_time;

            if (!$workflowMinutes) {
                continue;
            }

            // Only count workflows within the daily limit
            // Multi-day workflows (> 9 hours) should not consume the daily cap
            if ($workflowMinutes <= self::MAX_DAILY_MINUTES) {
                $totalMinutes += $workflowMinutes;
            }
        }

        return $totalMinutes;
    }

    /**
     * Get remaining daily hours (in minutes)
     */
    public static function getRemainingMinutes(User $user): float
    {
        if (!self::isEnabled()) {
            return PHP_FLOAT_MAX; // Unlimited if disabled
        }

        $accumulated = self::getAccumulatedMinutesToday($user);
        $remaining = self::MAX_DAILY_MINUTES - $accumulated;

        return max(0, $remaining);
    }

    /**
     * Check if user can create a transaction with given processing time
     * 
     * @param User $user
     * @param float $processingMinutes Expected processing time in minutes
     * @return array ['allowed' => bool, 'remaining' => float, 'accumulated' => float, 'total_after' => float]
     */
    public static function canCreateTransaction(User $user, float $processingMinutes): array
    {
        if (!self::isEnabled()) {
            return [
                'allowed' => true,
                'remaining' => PHP_FLOAT_MAX,
                'accumulated' => 0,
                'total_after' => 0,
                'message' => 'Hour limit is disabled'
            ];
        }

        $accumulated = self::getAccumulatedMinutesToday($user);
        $remaining = self::MAX_DAILY_MINUTES - $accumulated;

        $isMultiDayWorkflow = $processingMinutes > self::MAX_DAILY_MINUTES;

        // Multi-day workflows should not be blocked or counted against the daily cap
        if ($isMultiDayWorkflow) {
            $allowed = true;
            $totalAfter = $accumulated;
            $message = 'Transaction can be created (multi-day workflow not counted against daily limit)';
        } else {
            $totalAfter = $accumulated + $processingMinutes;
            $allowed = $totalAfter <= self::MAX_DAILY_MINUTES;
            $message = $allowed
                ? 'Transaction can be created'
                : 'Transaction exceeds daily hour limit';
        }

        Log::info('Daily hour limit check', [
            'user_id' => $user->id,
            'accumulated_minutes' => $accumulated,
            'processing_minutes' => $processingMinutes,
            'total_after' => $totalAfter,
            'max_minutes' => self::MAX_DAILY_MINUTES,
            'allowed' => $allowed
        ]);

        return [
            'allowed' => $allowed,
            'remaining' => max(0, $remaining),
            'accumulated' => $accumulated,
            'total_after' => $totalAfter,
            'message' => $message
        ];
    }

    /**
     * Format minutes to human readable format
     */
    public static function formatMinutes(float $minutes): string
    {
        if ($minutes <= 0) {
            return '0m';
        }

        $hours = floor($minutes / 60);
        $mins = floor($minutes % 60);
        $secs = floor(($minutes * 60) % 60);

        $parts = [];
        if ($hours > 0) {
            $parts[] = "{$hours}h";
        }
        if ($mins > 0) {
            $parts[] = "{$mins}m";
        }
        if ($secs > 0 && $hours == 0) {
            $parts[] = "{$secs}s";
        }

        return implode(' ', $parts) ?: '0m';
    }

    /**
     * Get session start time for today
     */
    public static function getSessionStartTime(User $user): ?Carbon
    {
        $today = now()->format('Y-m-d');
        $sessionKey = "daily_session_start_{$user->id}_{$today}";
        
        $startTime = session($sessionKey);
        
        return $startTime ? Carbon::parse($startTime) : null;
    }

    /**
     * Calculate hours elapsed since session start
     */
    public static function getHoursElapsedSinceLogin(User $user): float
    {
        $startTime = self::getSessionStartTime($user);
        
        if (!$startTime) {
            return 0;
        }

        $now = now();
        $diffInMinutes = $startTime->diffInMinutes($now);
        
        return $diffInMinutes / 60;
    }
}

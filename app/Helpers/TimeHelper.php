<?php

/**
 * Time Control Helper Functions
 *
 * These helper functions make it easy to use the TimeController
 * throughout your application without needing to import the class.
 */

use App\Services\TimeController;
use Carbon\Carbon;

if (!function_exists('system_now')) {
    /**
     * Get the current system time (respects time override)
     *
     * @return Carbon
     */
    function system_now(): Carbon
    {
        return TimeController::now();
    }
}

if (!function_exists('is_time_overridden')) {
    /**
     * Check if time is currently overridden
     *
     * @return bool
     */
    function is_time_overridden(): bool
    {
        return TimeController::isOverridden();
    }
}

if (!function_exists('is_office_day')) {
    /**
     * Check if the given date is an office day
     *
     * @param Carbon|null $date
     * @return bool
     */
    function is_office_day(?Carbon $date = null): bool
    {
        return TimeController::isOfficeDay($date);
    }
}

if (!function_exists('next_office_day')) {
    /**
     * Get the next office day
     *
     * @param Carbon|null $date
     * @return Carbon
     */
    function next_office_day(?Carbon $date = null): Carbon
    {
        return TimeController::getNextOfficeDay($date);
    }
}

if (!function_exists('add_office_days')) {
    /**
     * Add office days to a date
     *
     * @param int $days
     * @param Carbon|null $startDate
     * @return Carbon
     */
    function add_office_days(int $days, ?Carbon $startDate = null): Carbon
    {
        return TimeController::addOfficeDays($days, $startDate);
    }
}

if (!function_exists('office_days_between')) {
    /**
     * Calculate office days between two dates
     *
     * @param Carbon $startDate
     * @param Carbon $endDate
     * @return int
     */
    function office_days_between(Carbon $startDate, Carbon $endDate): int
    {
        return TimeController::officeDaysBetween($startDate, $endDate);
    }
}

if (!function_exists('is_past')) {
    /**
     * Check if a date is in the past (respects time override)
     *
     * @param Carbon $date
     * @return bool
     */
    function is_past(Carbon $date): bool
    {
        return $date->isBefore(system_now());
    }
}

if (!function_exists('is_future')) {
    /**
     * Check if a date is in the future (respects time override)
     *
     * @param Carbon $date
     * @return bool
     */
    function is_future(Carbon $date): bool
    {
        return $date->isAfter(system_now());
    }
}

if (!function_exists('is_today')) {
    /**
     * Check if a date is today (respects time override)
     *
     * @param Carbon $date
     * @return bool
     */
    function is_today(Carbon $date): bool
    {
        return $date->isSameDay(system_now());
    }
}

if (!function_exists('formatProcessingTime')) {
    /**
     * Format minutes into a human-readable processing time string.
     *
     * Examples (no $minutesPerDay):
     *   45          → "45m"
     *   130         → "2h 10m"
     *   1500        → "1d 1h"
     *
     * Examples (with $minutesPerDay = 540, i.e. 9-hour office day):
     *   540         → "1d"
     *   600         → "1d 1h"
     *   605         → "1d 1h 5m"
     *
     * @param int      $minutes       Total minutes to format
     * @param int|null $minutesPerDay Minutes per working day (null = calendar-day logic via TimeCalculationService)
     * @return string
     */
    function formatProcessingTime(int $minutes, ?int $minutesPerDay = null): string
    {
        if ($minutesPerDay !== null && $minutesPerDay > 0) {
            $days  = (int) floor($minutes / $minutesPerDay);
            $rem   = $minutes % $minutesPerDay;
            $hours = (int) floor($rem / 60);
            $mins  = (int) ($rem % 60);

            $parts = [];
            if ($days > 0)  $parts[] = "{$days}d";
            if ($hours > 0) $parts[] = "{$hours}h";
            if ($mins > 0 || empty($parts)) $parts[] = "{$mins}m";

            return implode(' ', $parts);
        }

        return \App\Services\TimeCalculationService::formatMinutes($minutes);
    }
}

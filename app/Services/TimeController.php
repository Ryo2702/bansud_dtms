<?php

namespace App\Services;

use App\Models\CustomNonWorkingDay;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;

class TimeController
{
    private const CACHE_KEY = 'system_time_override';
    private const OFFICE_DAYS_KEY = 'office_days_config';

    /**
     * Set a system-wide time override for testing
     *
     * @param Carbon|string|null $datetime
     * @return void
     */
    public static function setTime($datetime = null): void
    {
        if ($datetime === null) {
            Cache::forget(self::CACHE_KEY);
            return;
        }

        $carbonTime = $datetime instanceof Carbon ? $datetime : Carbon::parse($datetime);
        Cache::forever(self::CACHE_KEY, $carbonTime->toDateTimeString());
    }

    /**
     * Get the current time (or overridden time if set)
     *
     * @return Carbon
     */
    public static function now(): Carbon
    {
        $overrideTime = Cache::get(self::CACHE_KEY);

        if ($overrideTime) {
            return Carbon::parse($overrideTime);
        }

        return Carbon::now();
    }

    /**
     * Check if time is currently overridden
     *
     * @return bool
     */
    public static function isOverridden(): bool
    {
        return Cache::has(self::CACHE_KEY);
    }

    /**
     * Get the override time if set
     *
     * @return Carbon|null
     */
    public static function getOverrideTime(): ?Carbon
    {
        $overrideTime = Cache::get(self::CACHE_KEY);
        return $overrideTime ? Carbon::parse($overrideTime) : null;
    }

    /**
     * Clear the time override
     *
     * @return void
     */
    public static function clearOverride(): void
    {
        self::setTime(null);
    }

    /**
     * Get configured office days (0 = Sunday, 6 = Saturday)
     *
     * @return array
     */
    public static function getOfficeDays(): array
    {
        // Check cache first
        $officeDays = Cache::get(self::OFFICE_DAYS_KEY);

        if ($officeDays !== null) {
            return is_array($officeDays) ? $officeDays : json_decode($officeDays, true);
        }

        // Default to Monday-Friday (1-5)
        return [1, 2, 3, 4, 5];
    }

    /**
     * Set office days configuration
     *
     * @param array $days
     * @return void
     */
    public static function setOfficeDays(array $days): void
    {
        // Validate days are 0-6
        $validDays = array_filter($days, fn($day) => is_numeric($day) && $day >= 0 && $day <= 6);
        $uniqueDays = array_values(array_unique(array_map('intval', $validDays)));
        sort($uniqueDays);

        // Clear cache first to ensure clean update
        Cache::forget(self::OFFICE_DAYS_KEY);
        Cache::forever(self::OFFICE_DAYS_KEY, json_encode($uniqueDays));
    }

    /**
     * Check if the given date is an office day
     *
     * @param Carbon|null $date
     * @return bool
     */
    public static function isOfficeDay(?Carbon $date = null): bool
    {
        $date = $date ?? self::now();
        
        // Check if date is marked as custom non-working day
        if (self::isCustomNonWorkingDay($date)) {
            return false;
        }
        
        $officeDays = self::getOfficeDays();
        return in_array($date->dayOfWeek, $officeDays);
    }

    /**
     * Get the next office day from the given date
     *
     * @param Carbon|null $date
     * @return Carbon
     */
    public static function getNextOfficeDay(?Carbon $date = null): Carbon
    {
        $date = $date ? $date->copy() : self::now()->copy();
        $officeDays = self::getOfficeDays();

        do {
            $date->addDay();
        } while (!in_array($date->dayOfWeek, $officeDays) || self::isCustomNonWorkingDay($date));

        return $date;
    }

    /**
     * Get the previous office day from the given date
     *
     * @param Carbon|null $date
     * @return Carbon
     */
    public static function getPreviousOfficeDay(?Carbon $date = null): Carbon
    {
        $date = $date ? $date->copy() : self::now()->copy();
        $officeDays = self::getOfficeDays();

        do {
            $date->subDay();
        } while (!in_array($date->dayOfWeek, $officeDays) || self::isCustomNonWorkingDay($date));

        return $date;
    }

    /**
     * Add office days to the current time
     *
     * @param int $days
     * @param Carbon|null $startDate
     * @return Carbon
     */
    public static function addOfficeDays(int $days, ?Carbon $startDate = null): Carbon
    {
        $date = $startDate ? $startDate->copy() : self::now()->copy();
        $officeDays = self::getOfficeDays();
        $addedDays = 0;

        while ($addedDays < $days) {
            $date->addDay();
            if (in_array($date->dayOfWeek, $officeDays) && !self::isCustomNonWorkingDay($date)) {
                $addedDays++;
            }
        }

        return $date;
    }

    /**
     * Calculate office days between two dates
     *
     * @param Carbon $startDate
     * @param Carbon $endDate
     * @return int
     */
    public static function officeDaysBetween(Carbon $startDate, Carbon $endDate): int
    {
        $officeDays = self::getOfficeDays();
        $days = 0;
        $current = $startDate->copy();

        while ($current->lte($endDate)) {
            if (in_array($current->dayOfWeek, $officeDays) && !self::isCustomNonWorkingDay($current)) {
                $days++;
            }
            $current->addDay();
        }

        return $days;
    }

    /**
     * Get time difference info
     *
     * @return array
     */
    public static function getTimeInfo(): array
    {
        $realTime = Carbon::now();
        $systemTime = self::now();
        $isOverridden = self::isOverridden();

        return [
            'real_time' => $realTime,
            'system_time' => $systemTime,
            'is_overridden' => $isOverridden,
            'difference' => $isOverridden ? $systemTime->diffForHumans($realTime, true) : null,
            'is_office_day' => self::isOfficeDay(),
            'office_days' => self::getOfficeDays(),
            'day_of_week' => $systemTime->dayName,
        ];
    }

    /**
     * Check if a date is a custom non-working day
     *
     * @param Carbon|null $date
     * @return bool
     */
    public static function isCustomNonWorkingDay(?Carbon $date = null): bool
    {
        $date = $date ?? self::now();
        return CustomNonWorkingDay::isNonWorkingDay($date);
    }

    /**
     * Get custom non-working days for a specific month
     *
     * @param int $year
     * @param int $month
     * @return array
     */
    public static function getCustomNonWorkingDaysForMonth(int $year, int $month): array
    {
        return CustomNonWorkingDay::getForMonth($year, $month);
    }

    /**
     * Toggle a custom non-working day
     *
     * @param string $date
     * @param string|null $description
     * @return bool True if added, false if removed
     */
    public static function toggleCustomNonWorkingDay(string $date, ?string $description = null): bool
    {
        $carbonDate = Carbon::parse($date);
        
        if (CustomNonWorkingDay::isNonWorkingDay($carbonDate)) {
            CustomNonWorkingDay::removeDay($date);
            return false;
        } else {
            CustomNonWorkingDay::addDay($date, $description);
            return true;
        }
    }
}

<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;

class TimeCalculationService
{
    /**
     * Calculate time difference based on calculation method
     *
     * @param Carbon $startTime
     * @param Carbon $endTime
     * @param string $method 'office_days' (business days)
     * @param array $excludedDates Array of holiday dates (Y-m-d format)
     * @param string|null $businessHoursStart e.g., '08:00'
     * @param string|null $businessHoursEnd e.g., '17:00'
     * @return int Minutes elapsed
     */
    public static function calculateMinutes(
        Carbon $startTime,
        Carbon $endTime,
        string $method = 'office_days',
        array $excludedDates = [],
        ?string $businessHoursStart = null,
        ?string $businessHoursEnd = null
    ): int {
        if ($method === 'calendar_days') {
            return (int) $startTime->diffInMinutes($endTime);
        }

        return self::calculateBusinessMinutes(
            $startTime,
            $endTime,
            $excludedDates,
            $businessHoursStart ?? '08:00',
            $businessHoursEnd ?? '17:00'
        );
    }

    /**
     * Calculate business minutes (excluding weekends and holidays)
     *
     * @param Carbon $startTime
     * @param Carbon $endTime
     * @param array $excludedDates
     * @param string $businessStart
     * @param string $businessEnd
     * @return int
     */
    protected static function calculateBusinessMinutes(
        Carbon $startTime,
        Carbon $endTime,
        array $excludedDates = [],
        string $businessStart = '08:00',
        string $businessEnd = '17:00'
    ): int {
        $current = $startTime->copy();
        $end = $endTime->copy();
        $totalMinutes = 0;

        // Parse business hours
        [$startHour, $startMinute] = explode(':', $businessStart);
        [$endHour, $endMinute] = explode(':', $businessEnd);

        $businessStartMinutes = ((int)$startHour * 60) + (int)$startMinute;
        $businessEndMinutes = ((int)$endHour * 60) + (int)$endMinute;
        $dailyBusinessMinutes = $businessEndMinutes - $businessStartMinutes;

        while ($current->lessThan($end)) {
            $currentDate = $current->format('Y-m-d');

            // Skip weekends
            if ($current->isWeekend()) {
                $current->addDay()->setTimeFromTimeString($businessStart);
                continue;
            }

            // Skip holidays
            if (in_array($currentDate, $excludedDates)) {
                $current->addDay()->setTimeFromTimeString($businessStart);
                continue;
            }

            // Calculate minutes for this day
            $dayStart = $current->copy()->setTimeFromTimeString($businessStart);
            $dayEnd = $current->copy()->setTimeFromTimeString($businessEnd);

            // Adjust start time if current is after business start
            if ($current->greaterThan($dayStart)) {
                $dayStart = $current->copy();
            }

            // Adjust end time if end is before day end
            $dayEndForCalc = $end->lessThan($dayEnd) ? $end->copy() : $dayEnd;

            // Only count if we're within business hours
            if ($dayStart->lessThan($dayEndForCalc)) {
                // Skip if start is after business hours
                if ($dayStart->greaterThanOrEqualTo($dayEnd)) {
                    $current->addDay()->setTimeFromTimeString($businessStart);
                    continue;
                }

                // Skip if end is before business hours
                if ($dayEndForCalc->lessThanOrEqualTo($dayStart->copy()->setTimeFromTimeString($businessStart))) {
                    $current->addDay()->setTimeFromTimeString($businessStart);
                    continue;
                }

                // Clamp to business hours
                if ($dayStart->hour * 60 + $dayStart->minute < $businessStartMinutes) {
                    $dayStart->setTimeFromTimeString($businessStart);
                }
                if ($dayEndForCalc->hour * 60 + $dayEndForCalc->minute > $businessEndMinutes) {
                    $dayEndForCalc = $current->copy()->setTimeFromTimeString($businessEnd);
                }

                $minutesThisDay = (int) $dayStart->diffInMinutes($dayEndForCalc);
                $totalMinutes += max(0, $minutesThisDay);
            }

            // Move to next day
            $current->addDay()->setTimeFromTimeString($businessStart);

            // Safety break for very long periods
            if ($current->diffInDays($startTime) > 3650) { // 10 years
                break;
            }
        }

        return (int) $totalMinutes;
    }

    /**
     * Determine processing time status
     *
     * @param int $actualMinutes
     * @param int $expectedMinutes
     * @return string 'on_time' or 'overdue'
     */
    public static function determineStatus(int $actualMinutes, int $expectedMinutes): string
    {
        return $actualMinutes <= $expectedMinutes ? 'on_time' : 'overdue';
    }

    /**
     * Get default excluded dates (holidays) for Philippines
     * Can be overridden by workflow-specific holidays
     *
     * @param int $year
     * @return array
     */
    public static function getDefaultHolidays(int $year = null): array
    {
        $year = $year ?? system_now()->year;

        // Cache holidays for 1 day
        return Cache::remember("holidays_{$year}", 86400, function () use ($year) {
            return [
                // Fixed holidays (Philippines)
                "{$year}-01-01", // New Year's Day
                "{$year}-04-09", // Araw ng Kagitingan (Day of Valor)
                "{$year}-05-01", // Labor Day
                "{$year}-06-12", // Independence Day
                "{$year}-08-21", // Ninoy Aquino Day (Last Monday of August - approximate)
                "{$year}-08-30", // National Heroes Day (Last Monday of August - approximate)
                "{$year}-11-01", // All Saints' Day
                "{$year}-11-30", // Bonifacio Day
                "{$year}-12-25", // Christmas Day
                "{$year}-12-30", // Rizal Day
                "{$year}-12-31", // New Year's Eve (if observed)

                // Variable holidays - these need to be updated annually
                // Add more as needed through workflow configuration
            ];
        });
    }

    /**
     * Convert minutes to human-readable format
     *
     * @param int $minutes
     * @return string
     */
    public static function formatMinutes(int $minutes): string
    {
        if ($minutes < 60) {
            return $minutes . 'm';
        }

        $hours = floor($minutes / 60);
        $mins = $minutes % 60;

        if ($hours < 24) {
            return $mins > 0 ? "{$hours}h {$mins}m" : "{$hours}h";
        }

        $days = floor($hours / 24);
        $remainingHours = $hours % 24;

        if ($days < 7) {
            return $remainingHours > 0 ? "{$days}d {$remainingHours}h" : "{$days}d";
        }

        $weeks = floor($days / 7);
        $remainingDays = $days % 7;

        return $remainingDays > 0 ? "{$weeks}w {$remainingDays}d" : "{$weeks}w";
    }

    /**
     * Calculate expected completion time from now
     *
     * @param int $expectedMinutes
     * @param string $method
     * @param array $excludedDates
     * @param string|null $businessHoursStart
     * @param string|null $businessHoursEnd
     * @return Carbon
     */
    public static function calculateExpectedCompletionTime(
        int $expectedMinutes,
        string $method = 'office_days',
        array $excludedDates = [],
        ?string $businessHoursStart = null,
        ?string $businessHoursEnd = null
    ): Carbon {
        $startTime = system_now();

        if ($method === 'calendar_days') {
            return $startTime->copy()->addMinutes($expectedMinutes);
        }

        // Calculate business time completion
        $current = $startTime->copy();
        $remainingMinutes = $expectedMinutes;

        $businessStart = $businessHoursStart ?? '08:00';
        $businessEnd = $businessHoursEnd ?? '17:00';

        [$startHour, $startMinute] = explode(':', $businessStart);
        [$endHour, $endMinute] = explode(':', $businessEnd);

        $businessStartMinutes = ((int)$startHour * 60) + (int)$startMinute;
        $businessEndMinutes = ((int)$endHour * 60) + (int)$endMinute;
        $dailyBusinessMinutes = $businessEndMinutes - $businessStartMinutes;

        $iterations = 0;
        $maxIterations = 3650; // 10 years worth of days

        while ($remainingMinutes > 0 && $iterations < $maxIterations) {
            $iterations++;
            $currentDate = $current->format('Y-m-d');

            // Skip weekends
            if ($current->isWeekend()) {
                $current->addDay()->setTimeFromTimeString($businessStart);
                continue;
            }

            // Skip holidays
            if (in_array($currentDate, $excludedDates)) {
                $current->addDay()->setTimeFromTimeString($businessStart);
                continue;
            }

            // Adjust to business hours if before start
            $currentMinutes = $current->hour * 60 + $current->minute;
            if ($currentMinutes < $businessStartMinutes) {
                $current->setTimeFromTimeString($businessStart);
                $currentMinutes = $businessStartMinutes;
            }

            // If after business hours, move to next day
            if ($currentMinutes >= $businessEndMinutes) {
                $current->addDay()->setTimeFromTimeString($businessStart);
                continue;
            }

            // Calculate available minutes today
            $availableToday = $businessEndMinutes - $currentMinutes;

            if ($remainingMinutes <= $availableToday) {
                // Can finish today
                $current->addMinutes($remainingMinutes);
                $remainingMinutes = 0;
            } else {
                // Use all available time today
                $remainingMinutes -= $availableToday;
                $current->addDay()->setTimeFromTimeString($businessStart);
            }
        }

        return $current;
    }
}

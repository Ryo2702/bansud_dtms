<?php

namespace App\Traits\TransactionReview;

use Carbon\Carbon;

trait CalculatesProcessingTime
{
    /**
     * Calculate due date based on process time
     */
    protected function calculateDueDate(int $value, string $unit, ?Carbon $startDate = null): Carbon
    {
        $date = $startDate ?? now();

        return match($unit) {
            'minutes' => $date->copy()->addMinutes($value),
            'hours' => $date->copy()->addHours($value),
            'days' => $date->copy()->addDays($value),
            'weeks' => $date->copy()->addWeeks($value),
            default => $date->copy()->addDays($value),
        };
    }

    /**
     * Calculate expected processing minutes from time value and unit
     */
    protected function calculateExpectedProcessingMinutes(int $value, string $unit): int
    {
        return match ($unit) {
            'minutes' => $value,
            'hours' => $value * 60,
            'days' => $value * 1440,
            'weeks' => $value * 10080,
            default => $value * 1440, // default to days
        };
    }

    /**
     * Calculate reviewer due date based on workflow's time calculation method
     */
    protected function calculateReviewerDueDate(\App\Models\Transaction $transaction, int $days = 3): Carbon
    {
        $workflow = $transaction->workflow;
        $timeMethod = $workflow ? $workflow->time_calculation_method : 'calendar_days';

        if ($timeMethod === 'office_days') {
            // Use office days calculation
            $expectedMinutes = $days * 8 * 60; // Assuming 8-hour work days
            $holidays = \App\Services\TimeCalculationService::getDefaultHolidays();

            return \App\Services\TimeCalculationService::calculateExpectedCompletionTime(
                $expectedMinutes,
                'office_days',
                $holidays,
                '08:00',
                '17:00'
            );
        } else {
            // Use calendar days calculation (default)
            return now()->addDays($days);
        }
    }
}

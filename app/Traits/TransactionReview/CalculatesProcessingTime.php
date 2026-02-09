<?php

namespace App\Traits\TransactionReview;

use Carbon\Carbon;

trait CalculatesProcessingTime
{
    /**
     * Calculate due date from expected processing minutes
     */
    protected function calculateDueDateFromMinutes(int $minutes, ?Carbon $startDate = null): Carbon
    {
        $date = $startDate ?? system_now();
        return $date->copy()->addMinutes($minutes);
    }

    /**
     * Calculate reviewer due date based on workflow's time calculation method
     */
    protected function calculateReviewerDueDate(\App\Models\Transaction $transaction, int $minutes = 30): Carbon
    {
        $workflow = $transaction->workflow;
        $timeMethod = $workflow ? $workflow->time_calculation_method : 'calendar_days';

        if ($timeMethod === 'office_days') {
            $holidays = \App\Services\TimeCalculationService::getDefaultHolidays();

            return \App\Services\TimeCalculationService::calculateExpectedCompletionTime(
                $minutes,
                'office_days',
                $holidays,
                '08:00',
                '17:00'
            );
        } else {
            return system_now()->addMinutes($minutes);
        }
    }
}

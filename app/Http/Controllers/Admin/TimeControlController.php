<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CustomNonWorkingDay;
use App\Models\GracePeriodConfig;
use App\Services\GracePeriodService;
use App\Services\TimeController;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class TimeControlController extends Controller
{
    /**
     * Display the time control interface
     */
    public function index()
    {
        $timeInfo = TimeController::getTimeInfo();

        // Get default grace period config
        $defaultGracePeriod = 60; // 1 hour default

        // Get current month's custom non-working days
        $currentDate = TimeController::now();
        $customNonWorkingDays = TimeController::getCustomNonWorkingDaysForMonth(
            $currentDate->year,
            $currentDate->month
        );

        return view('admin.time-control.index', [
            'timeInfo' => $timeInfo,
            'defaultGracePeriod' => $defaultGracePeriod,
            'customNonWorkingDays' => $customNonWorkingDays,
            'currentYear' => $currentDate->year,
            'currentMonth' => $currentDate->month,
        ]);
    }

    /**
     * Set a time override
     */
    public function setTime(Request $request)
    {
        $request->validate([
            'date' => 'required|date',
            'time' => 'required|date_format:H:i',
        ]);

        try {
            $datetime = Carbon::parse($request->date . ' ' . $request->time);
            TimeController::setTime($datetime);

            Log::info('Time override set via admin panel', [
                'datetime' => $datetime->toDateTimeString(),
                'user_id' => auth()->id(),
                'user_name' => auth()->user()->name,
            ]);

            return redirect()->route('admin.time-control.index')
                ->with('success', 'Time set to ' . $datetime->format('l, M d, Y \a\t h:i A'));
        } catch (\Exception $e) {
            Log::error('Failed to set time override', [
                'error' => $e->getMessage(),
                'user_id' => auth()->id(),
            ]);

            return redirect()->route('admin.time-control.index')
                ->with('error', 'Failed to set time: ' . $e->getMessage());
        }
    }

    /**
     * Clear time override
     */
    public function clearTime()
    {
        try {
            TimeController::clearOverride();

            Log::info('Time override cleared via admin panel', [
                'user_id' => auth()->id(),
                'user_name' => auth()->user()->name,
            ]);

            return redirect()->route('admin.time-control.index')
                ->with('success', 'System time has been reset to real time.');
        } catch (\Exception $e) {
            Log::error('Failed to clear time override', [
                'error' => $e->getMessage(),
                'user_id' => auth()->id(),
            ]);

            return redirect()->route('admin.time-control.index')
                ->with('error', 'Failed to clear time: ' . $e->getMessage());
        }
    }

    /**
     * Quick set time presets
     */
    public function quickSet(Request $request)
    {
        $request->validate([
            'preset' => 'required|string',
        ]);

        try {
            switch ($request->preset) {
                case 'next_office_day':
                    $datetime = TimeController::getNextOfficeDay();
                    $datetime->setTime(9, 0, 0);
                    break;

                case 'previous_office_day':
                    $datetime = TimeController::getPreviousOfficeDay();
                    $datetime->setTime(9, 0, 0);
                    break;

                case 'add_1_day':
                    $datetime = TimeController::now()->addDay();
                    break;

                case 'add_1_week':
                    $datetime = TimeController::now()->addWeek();
                    break;

                case 'add_1_month':
                    $datetime = TimeController::now()->addMonth();
                    break;

                case 'add_3_office_days':
                    $datetime = TimeController::addOfficeDays(3);
                    $datetime->setTime(9, 0, 0);
                    break;

                case 'add_5_office_days':
                    $datetime = TimeController::addOfficeDays(5);
                    $datetime->setTime(9, 0, 0);
                    break;

                default:
                    return redirect()->route('admin.time-control.index')
                        ->with('error', 'Invalid preset selected.');
            }

            TimeController::setTime($datetime);

            $presetLabels = [
                'next_office_day' => 'Next Office Day',
                'previous_office_day' => 'Previous Office Day',
                'add_1_day' => '+1 Day',
                'add_1_week' => '+1 Week',
                'add_1_month' => '+1 Month',
                'add_3_office_days' => '+3 Office Days',
                'add_5_office_days' => '+5 Office Days',
            ];

            $presetLabel = $presetLabels[$request->preset] ?? $request->preset;

            Log::info('Quick preset time set via admin panel', [
                'preset' => $request->preset,
                'datetime' => $datetime->toDateTimeString(),
                'user_id' => auth()->id(),
            ]);


            return redirect()->route('admin.time-control.index')
                ->with('success', 'Time set to ' . $datetime->format('l, M d, Y \a\t h:i A') . ' (' . $presetLabel . ')');
        } catch (\Exception $e) {
            Log::error('Failed to set quick preset time', [
                'error' => $e->getMessage(),
                'preset' => $request->preset,
                'user_id' => auth()->id(),
            ]);

            return redirect()->route('admin.time-control.index')
                ->with('error', 'Failed to set time: ' . $e->getMessage());
        }
    }

    /**
     * Advance time by specified amount
     */
    public function advanceTime(Request $request)
    {
        $request->validate([
            'amount' => 'required|integer|min:1',
            'unit' => 'required|in:minutes,hours,days,weeks',
        ]);

        try {
            $currentTime = TimeController::now();
            $amount = (int) $request->amount;

            switch ($request->unit) {
                case 'minutes':
                    $newTime = $currentTime->addMinutes($amount);
                    break;
                case 'hours':
                    $newTime = $currentTime->addHours($amount);
                    break;
                case 'days':
                    $newTime = $currentTime->addDays($amount);
                    break;
                case 'weeks':
                    $newTime = $currentTime->addWeeks($amount);
                    break;
            }

            TimeController::setTime($newTime);

            Log::info('Time advanced via admin panel', [
                'amount' => $request->amount,
                'unit' => $request->unit,
                'new_time' => $newTime->toDateTimeString(),
                'user_id' => auth()->id(),
            ]);

            return redirect()->route('admin.time-control.index')
                ->with('success', 'Time advanced by ' . $request->amount . ' ' . $request->unit . '. Now: ' . $newTime->format('l, M d, Y \a\t h:i A'));
        } catch (\Exception $e) {
            Log::error('Failed to advance time', [
                'error' => $e->getMessage(),
                'user_id' => auth()->id(),
            ]);

            return redirect()->route('admin.time-control.index')
                ->with('error', 'Failed to advance time: ' . $e->getMessage());
        }
    }

    /**
     * Update default grace period
     */
    public function updateGracePeriod(Request $request)
    {
        $request->validate([
            'grace_period_minutes' => 'required|integer|min:0',
        ]);

        try {
            $minutes = (int) $request->grace_period_minutes;

            // Store in cache or config for now
            cache()->put('default_grace_period_minutes', $minutes, now()->addYear());

            // Recalculate grace periods for all pending reviewers
            $updatedCount = GracePeriodService::recalculatePendingGracePeriods();

            Log::info('Default grace period updated', [
                'grace_period_minutes' => $minutes,
                'pending_reviewers_updated' => $updatedCount,
                'user_id' => auth()->id(),
            ]);

            $message = "Default grace period set to {$minutes} minutes (" . gmdate('H:i', $minutes * 60) . ")";
            if ($updatedCount > 0) {
                $message .= " and updated {$updatedCount} pending reviewer(s)";
            }

            return redirect()->route('admin.time-control.index')
                ->with('success', $message);
        } catch (\Exception $e) {
            Log::error('Failed to update grace period', [
                'error' => $e->getMessage(),
                'user_id' => auth()->id(),
            ]);

            return redirect()->route('admin.time-control.index')
                ->with('error', 'Failed to update grace period: ' . $e->getMessage());
        }
    }

    /**
     * Process expired grace periods manually
     */
    public function processGracePeriods()
    {
        try {
            $count = GracePeriodService::processExpiredGracePeriods();

            Log::info('Grace periods processed manually', [
                'count' => $count,
                'user_id' => auth()->id(),
            ]);

            return redirect()->route('admin.time-control.index')
                ->with('success', "Processed {$count} expired grace period(s)");
        } catch (\Exception $e) {
            Log::error('Failed to process grace periods', [
                'error' => $e->getMessage(),
                'user_id' => auth()->id(),
            ]);

            return redirect()->route('admin.time-control.index')
                ->with('error', 'Failed to process grace periods: ' . $e->getMessage());
        }
    }

    /**
     * Recalculate pending grace periods manually
     */
    public function recalculateGracePeriods()
    {
        try {
            $count = GracePeriodService::recalculatePendingGracePeriods();

            Log::info('Grace periods recalculated manually', [
                'count' => $count,
                'user_id' => auth()->id(),
            ]);

            return redirect()->route('admin.time-control.index')
                ->with('success', "Recalculated grace periods for {$count} pending reviewer(s)");
        } catch (\Exception $e) {
            Log::error('Failed to recalculate grace periods', [
                'error' => $e->getMessage(),
                'user_id' => auth()->id(),
            ]);

            return redirect()->route('admin.time-control.index')
                ->with('error', 'Failed to recalculate grace periods: ' . $e->getMessage());
        }
    }

    /**
     * Update office days configuration
     */
    public function updateOfficeDays(Request $request)
    {
        $request->validate([
            'office_days' => 'required|array|min:1',
            'office_days.*' => 'integer|min:0|max:6',
        ]);

        try {
            $officeDays = array_map('intval', $request->office_days);
            TimeController::setOfficeDays($officeDays);

            $dayNames = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
            $selectedDayNames = array_map(fn($day) => $dayNames[$day], $officeDays);

            Log::info('Office days configuration updated', [
                'office_days' => $officeDays,
                'day_names' => $selectedDayNames,
                'user_id' => auth()->id(),
            ]);

            return redirect()->route('admin.time-control.index')
                ->with('success', 'Office days updated: ' . implode(', ', $selectedDayNames));
        } catch (\Exception $e) {
            Log::error('Failed to update office days', [
                'error' => $e->getMessage(),
                'user_id' => auth()->id(),
            ]);

            return redirect()->route('admin.time-control.index')
                ->with('error', 'Failed to update office days: ' . $e->getMessage());
        }
    }

    /**
     * Toggle the 9-hour daily limit check
     */
    public function toggleHourLimit(Request $request)
    {
        try {
            $disable = $request->has('disable_hour_limit') && $request->disable_hour_limit == '1';
            
            if ($disable) {
                cache()->put('disable_hour_limit', true, now()->addDays(30));
                $message = '9-hour limit validation DISABLED. Transactions exceeding 9 hours can now be created.';
            } else {
                cache()->forget('disable_hour_limit');
                $message = '9-hour limit validation ENABLED. Transactions exceeding 9 hours will be blocked.';
            }

            Log::info('Hour limit validation toggled', [
                'disabled' => $disable,
                'user_id' => auth()->id(),
                'user_name' => auth()->user()->name,
            ]);

            return redirect()->route('admin.time-control.index')
                ->with('success', $message);
        } catch (\Exception $e) {
            Log::error('Failed to toggle hour limit', [
                'error' => $e->getMessage(),
                'user_id' => auth()->id(),
            ]);

            return redirect()->route('admin.time-control.index')
                ->with('error', 'Failed to toggle hour limit: ' . $e->getMessage());
        }
    }

    /**
     * Get custom non-working days for a specific month (AJAX)
     */
    public function getCustomDays(Request $request)
    {
        $request->validate([
            'year' => 'required|integer|min:2020|max:2100',
            'month' => 'required|integer|min:1|max:12',
        ]);

        try {
            $customDays = TimeController::getCustomNonWorkingDaysForMonth(
                (int) $request->year,
                (int) $request->month
            );

            return response()->json([
                'success' => true,
                'customDays' => $customDays,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Toggle a custom non-working day
     */
    public function toggleCustomDay(Request $request)
    {
        $request->validate([
            'date' => 'required|date',
            'description' => 'nullable|string|max:255',
        ]);

        try {
            $added = TimeController::toggleCustomNonWorkingDay(
                $request->date,
                $request->description
            );

            $date = Carbon::parse($request->date);

            Log::info('Custom non-working day toggled', [
                'date' => $request->date,
                'action' => $added ? 'added' : 'removed',
                'description' => $request->description,
                'user_id' => auth()->id(),
            ]);

            $message = $added
                ? "Added {$date->format('M d, Y')} as non-working day"
                : "Removed {$date->format('M d, Y')} from non-working days";

            return response()->json([
                'success' => true,
                'added' => $added,
                'message' => $message,
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to toggle custom non-working day', [
                'error' => $e->getMessage(),
                'date' => $request->date,
                'user_id' => auth()->id(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to update: ' . $e->getMessage(),
            ], 500);
        }
    }
}

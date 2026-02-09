<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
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

        return view('admin.time-control.index', [
            'timeInfo' => $timeInfo,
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
}

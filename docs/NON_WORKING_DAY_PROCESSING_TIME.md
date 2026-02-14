# Non-Working Day Processing Time Pause

## Overview
Processing time tracking now automatically pauses during non-working days (weekends and holidays) for workflows using the `office_days` time calculation method. This ensures that processing time only counts actual working hours.

## How It Works

### 1. Non-Working Day Detection
- **Weekends**: Saturdays and Sundays are automatically excluded
- **Holidays**: Philippine holidays are automatically excluded (configured in `TimeCalculationService`)
- **Workflow-Specific**: Only applies to workflows with `time_calculation_method = 'office_days'`

### 2. Processing Time Calculation
When calculating processing time, the system now:
1. Calculates total elapsed time (calendar time)
2. Identifies and excludes non-working day periods
3. Subtracts non-working minutes from the total
4. Only counts actual working time

### 3. Key Features

#### Automatic Exclusion
```php
// When recording action taken
$totalElapsedMinutes = $startTime->diffInMinutes($endTime);
$nonWorkingMinutes = $this->calculateNonWorkingMinutes($startTime, $endTime, $reviewer);
$sessionMinutes = max(0, $totalElapsedMinutes - $nonWorkingMinutes);
```

#### Smart Time Tracking
- If processing starts on Friday at 4 PM
- Continues over the weekend
- Resumes Monday at 8 AM
- Only Friday afternoon and Monday work hours are counted
- Weekend hours are completely excluded

#### Real-Time Calculation
The system calculates non-working time in real-time:
- When pausing processing
- When resuming processing
- When recording an action
- When displaying current processing time

## Updated Methods

### `recordActionTaken()`
Now excludes non-working day minutes when calculating session time:
```php
$sessionMinutes = max(0, $totalElapsedMinutes - $nonWorkingMinutes);
$reviewer->accumulated_processing_minutes += $sessionMinutes;
```

### `pauseProcessing()`
Accumulates time before pausing, excluding non-working days:
```php
$nonWorkingMinutes = $this->calculateNonWorkingMinutes($startTime, $now, $reviewer);
$sessionMinutes = max(0, $totalElapsedMinutes - $nonWorkingMinutes);
```

### `getEffectiveProcessingMinutes()`
Returns actual work time excluding both pauses and non-working days:
```php
$nonWorkingMinutes = $this->calculateNonWorkingMinutes($startTime, $now, $reviewer);
$currentSessionMinutes = max(0, $totalElapsedMinutes - $nonWorkingMinutes);
```

## New Helper Methods

### `shouldPauseForNonWorkingDay()`
Checks if processing should be paused based on current day:
```php
public function shouldPauseForNonWorkingDay(TransactionReviewer $reviewer): bool
{
    $workflow = $reviewer->transaction->workflow;
    if (!$workflow || $workflow->time_calculation_method !== 'office_days') {
        return false;
    }
    return isNonWorkingDay();
}
```

### `calculateNonWorkingMinutes()`
Calculates the difference between calendar time and office time:
```php
protected function calculateNonWorkingMinutes(Carbon $startTime, Carbon $endTime, TransactionReviewer $reviewer): int
{
    // Returns: calendar_minutes - office_minutes = non_working_minutes
    return TimeCalculationService::calculateMinutes($startTime, $endTime, 'calendar_days')
         - TimeCalculationService::calculateMinutes($startTime, $endTime, 'office_days', $holidays);
}
```

## Example Scenarios

### Scenario 1: Weekend Processing
- **Started**: Friday, 3:00 PM
- **Action Taken**: Monday, 10:00 AM
- **Elapsed Time**: 67 hours (4,020 minutes)
- **Non-Working Time**: 64 hours (weekend)
- **Counted Time**: 3 hours (Friday afternoon + Monday morning)

### Scenario 2: Holiday Week
- **Started**: Wednesday before holiday Thursday-Friday
- **Action Taken**: Following Monday
- **Elapsed Time**: 5 days
- **Non-Working Time**: 4 days (Thurs holiday, Fri holiday, Sat, Sun)
- **Counted Time**: 1 working day

### Scenario 3: Mixed Calendar Days Workflow
- **Workflow Type**: `calendar_days`
- **Started**: Friday, 3:00 PM
- **Action Taken**: Monday, 10:00 AM
- **Elapsed Time**: 67 hours
- **Non-Working Time**: 0 (not excluded for calendar_days)
- **Counted Time**: 67 hours (all time counts)

## Configuration

### Holiday List
Holidays are configured in [TimeCalculationService.php](../app/Services/TimeCalculationService.php):
```php
public static function getDefaultHolidays(int $year = null): array
{
    return [
        "{$year}-01-01", // New Year's Day
        "{$year}-04-09", // Araw ng Kagitingan
        // ... more holidays
    ];
}
```

### Business Hours
Default business hours are 8:00 AM to 5:00 PM (configurable per workflow).

## UI Integration
The review page already shows a non-working day alert when applicable:
- Review actions are disabled on non-working days
- Clear message explains the office days policy
- Users are prompted to return on the next working day

## Benefits

1. **Fair Processing Time**: Only counts time when staff can actually work
2. **Accurate Metrics**: Processing time metrics reflect actual work effort
3. **Weekend/Holiday Protection**: Staff won't be penalized for time outside working hours
4. **Automatic**: No manual intervention required
5. **Transparent**: Clear calculation and display of time exclusions

## Technical Notes

- Non-working day calculation is performed at the time of each time-related operation
- No scheduled jobs required - calculations are done on-demand
- Cached holiday list improves performance (1-day cache)
- Works seamlessly with existing pause/resume functionality
- Compatible with multi-year processing periods

## See Also
- [Processing Time Tracking](PROCESSING_TIME_TRACKING.md)
- [Office Days Configuration](OFFICE_DAYS_CONFIGURATION.md)
- [Time Control Integration](TIME_CONTROL_INTEGRATION.md)

# Non-Working Day Processing Time Fix

## Problem
Processing time was still running on non-working days (weekends and holidays) in the blade view files, even though the backend `ProcessingTimeService` was updated to exclude non-working days.

## Root Cause
The blade templates were using simple `addMinutes()` to calculate deadlines, which doesn't respect office days. They were calculating:
```php
$deadline = $reviewer->started_processing_at->copy()->addMinutes($expectedMinutes);
```

This calculates calendar time, not office time, so weekends and holidays were being counted.

## Solution
Updated all blade templates to use `TimeCalculationService::calculateExpectedCompletionTime()` and check the workflow's `time_calculation_method` to determine whether to use office days or calendar days calculations.

## Files Changed

### 1. Backend Service (Already Updated)
**File:** `app/Services/ProcessingTimeService.php`
- ✅ Added `shouldPauseForNonWorkingDay()` method
- ✅ Added `calculateNonWorkingMinutes()` method  
- ✅ Updated `recordActionTaken()` to exclude non-working minutes
- ✅ Updated `pauseProcessing()` to exclude non-working minutes
- ✅ Updated `getEffectiveProcessingMinutes()` to exclude non-working minutes
- ✅ Updated `getTotalProcessingMinutes()` to exclude non-working minutes

### 2. Main Review Page
**File:** `resources/views/transactions/reviews/review.blade.php`

**Before:**
```php
$deadline = $reviewer->started_processing_at->copy()->addMinutes($expectedMinutes);
$isProcessOverdue = system_now()->greaterThan($deadline);
```

**After:**
```php
$workflow = $reviewer->transaction->workflow;
$timeMethod = $workflow ? $workflow->time_calculation_method : 'calendar_days';
$holidays = $timeMethod === 'office_days' ? \App\Services\TimeCalculationService::getDefaultHolidays($reviewer->started_processing_at->year) : [];

$deadline = \App\Services\TimeCalculationService::calculateExpectedCompletionTime(
    $expectedMinutes,
    $timeMethod,
    $holidays
);

if ($timeMethod === 'office_days') {
    $processingTimeService = app(\App\Services\ProcessingTimeService::class);
    $effectiveMinutes = $processingTimeService->getEffectiveProcessingMinutes($reviewer) ?? 0;
    $isProcessOverdue = $effectiveMinutes > $expectedMinutes;
} else {
    $isProcessOverdue = system_now()->greaterThan($deadline);
}
```

### 3. Processing Time Badge (Table View)
**File:** `resources/views/transactions/reviews/partials/_processing_time_badge.blade.php`

**Before:**
```php
$stepDueTime = $stepStartTime->copy()->addMinutes($expectedMinutes);
$minutesRemaining = (int) floor($now->diffInMinutes($stepDueTime, false));
$isOverdue = $minutesRemaining < 0;
```

**After:**
```php
$workflow = $review->transaction->workflow;
$timeMethod = $workflow ? $workflow->time_calculation_method : 'calendar_days';

if ($timeMethod === 'office_days') {
    // For office_days, use effective processing time
    $processingTimeService = app(\App\Services\ProcessingTimeService::class);
    $effectiveMinutes = $processingTimeService->getEffectiveProcessingMinutes($review) ?? 0;
    $minutesRemaining = $expectedMinutes - $effectiveMinutes;
    $isOverdue = $effectiveMinutes > $expectedMinutes;
} else {
    // For calendar_days, use simple time calculation
    $stepDueTime = $stepStartTime->copy()->addMinutes($expectedMinutes);
    $minutesRemaining = (int) floor($now->diffInMinutes($stepDueTime, false));
    $isOverdue = $minutesRemaining < 0;
}
```

### 4. Processing Status Card
**File:** `resources/views/transactions/reviews/partials/_processing_status_card.blade.php`

**Before:**
```php
$deadline = $reviewer->started_processing_at->copy()->addMinutes($expectedMinutes);
$isProcessOverdue = system_now()->greaterThan($deadline);
$status = $isProcessOverdue ? 'in_progress_overdue' : 'in_progress_on_time';
```

**After:**
```php
$workflow = $reviewer->transaction->workflow;
$timeMethod = $workflow ? $workflow->time_calculation_method : 'calendar_days';

if ($timeMethod === 'office_days') {
    $processingTimeService = app(\App\Services\ProcessingTimeService::class);
    $effectiveMinutes = $processingTimeService->getEffectiveProcessingMinutes($reviewer) ?? 0;
    $isProcessOverdue = $effectiveMinutes > $expectedMinutes;
} else {
    $deadline = $reviewer->started_processing_at->copy()->addMinutes($expectedMinutes);
    $isProcessOverdue = system_now()->greaterThan($deadline);
}

$status = $isProcessOverdue ? 'in_progress_overdue' : 'in_progress_on_time';
```

### 5. Processing Time Details Panel
**File:** `resources/views/transactions/reviews/partials/_processing_time_details.blade.php`

Updated **two locations** in this file with the same pattern as above.

## How It Works Now

### For `office_days` Workflows:
1. **Deadline Calculation**: Uses `TimeCalculationService::calculateExpectedCompletionTime()` which skips weekends and holidays
2. **Overdue Check**: Compares **effective processing minutes** (excluding non-working time) against expected minutes
3. **Time Display**: Shows only actual working time spent

### For `calendar_days` Workflows:
1. **Deadline Calculation**: Uses simple `addMinutes()` for continuous time
2. **Overdue Check**: Compares current time against deadline
3. **Time Display**: Shows all elapsed time including weekends/holidays

## Example Scenario

**Workflow:** Office Days (Monday-Friday, 8AM-5PM)
**Expected Time:** 480 minutes (1 working day)
**Started:** Friday 4:00 PM
**Current Time:** Monday 10:00 AM

### Old Behavior (WRONG):
- Elapsed: 66 hours = 3,960 minutes
- Status: **Overdue** (3,960 > 480) ❌

### New Behavior (CORRECT):
- Friday work time: 60 minutes (4PM-5PM)
- Weekend: 0 minutes (excluded)
- Monday work time: 120 minutes (8AM-10AM)
- **Total effective time: 180 minutes**
- Status: **On Time** (180 < 480) ✅

## Testing Checklist

- [ ] Processing time excludes weekends for office_days workflows
- [ ] Processing time excludes holidays for office_days workflows
- [ ] Calendar_days workflows still count all time
- [ ] Overdue status correctly reflects working time only
- [ ] Time remaining shows accurate countdown
- [ ] Processing status card shows correct status
- [ ] Table view badges show correct time
- [ ] Non-working day alert still displays when applicable

## Benefits

1. ✅ **Fair Time Tracking**: Only counts actual working hours
2. ✅ **Accurate Deadlines**: Deadlines calculated with office days in mind
3. ✅ **Weekend Protection**: No overdue status for weekend time
4. ✅ **Holiday Protection**: Official holidays don't count against processing time
5. ✅ **Consistent Display**: All views now show the same accurate time
6. ✅ **Workflow Flexibility**: Calendar_days workflows unaffected

## Related Documentation
- [Non-Working Day Processing Time](NON_WORKING_DAY_PROCESSING_TIME.md)
- [Processing Time Tracking](PROCESSING_TIME_TRACKING.md)
- [Office Days Configuration](OFFICE_DAYS_CONFIGURATION.md)

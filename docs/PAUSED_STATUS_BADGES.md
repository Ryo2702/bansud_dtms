# Paused Status Badges Implementation

## Overview
Added prominent status badges to clearly indicate when processing time is paused, either due to non-working days or transaction returns.

## Visual Indicators

### 1. Non-Working Day Pause Badge
**Color:** Orange/Warning  
**Icon:** ⏸️ pause-circle / calendar-off  
**Message:** "Paused (Non-Working Day)"

**Where displayed:**
- Transaction details page (processing time section)
- Processing status card (large prominent display)
- Table view badge (reviews index)

**Appearance:**
```html
<span class="badge badge-warning gap-1">
    <i data-lucide="pause-circle" class="w-3 h-3"></i>
    <span class="font-semibold">⏸️ Paused (Non-Working Day)</span>
</span>
```

### 2. Return Pause Badge
**Color:** Yellow/Warning  
**Icon:** ⏸️ pause-circle  
**Message:** "Paused (Returned)"

**Where displayed:**
- Transaction details page (processing time section)
- Processing status card (large prominent display)
- Table view badge (reviews index)

**Appearance:**
```html
<span class="badge badge-warning gap-1">
    <i data-lucide="pause-circle" class="w-3 h-3"></i>
    <span class="font-semibold">⏸️ Paused (Returned)</span>
</span>
```

## Implementation Details

### File: review.blade.php

**Added pause detection logic:**
```php
// Check if processing is paused
$isPausedForNonWorkingDay = false;
$isPausedForReturn = $reviewer->is_processing_paused ?? false;

if ($reviewer->received_status === 'received' && $reviewer->started_processing_at) {
    $workflow = $reviewer->transaction->workflow;
    $timeMethod = $workflow ? $workflow->time_calculation_method : 'calendar_days';
    
    // Check if paused for non-working day
    if ($timeMethod === 'office_days' && isNonWorkingDay()) {
        $isPausedForNonWorkingDay = true;
    }
}
```

**Badge display:**
```blade
@if ($isPausedForNonWorkingDay)
    <span class="badge badge-warning gap-1">
        <i data-lucide="pause-circle" class="w-3 h-3"></i>
        <span class="font-semibold">⏸️ Paused (Non-Working Day)</span>
    </span>
@elseif ($isPausedForReturn)
    <span class="badge badge-warning gap-1">
        <i data-lucide="pause-circle" class="w-3 h-3"></i>
        <span class="font-semibold">⏸️ Paused (Returned)</span>
    </span>
@elseif ($isProcessOverdue)
    <!-- Overdue badge -->
@else
    <!-- On-time badge -->
@endif
```

### File: _processing_time_badge.blade.php

**Added non-working day pause check:**
```php
// Check if paused for non-working day
$isPausedForNonWorkingDay = false;
if ($isReceivedByReviewer && !$isPaused) {
    $workflow = $review->transaction->workflow;
    $timeMethod = $workflow ? $workflow->time_calculation_method : 'calendar_days';
    if ($timeMethod === 'office_days' && isNonWorkingDay()) {
        $isPausedForNonWorkingDay = true;
    }
}
```

**Badge configuration:**
```php
} elseif ($isPausedForNonWorkingDay) {
    $statusConfig = [
        'bg' => 'bg-orange-100',
        'text' => 'text-orange-800',
        'icon' => 'pause-circle',
        'label' => '⏸️ Paused',
        'detail' => 'Non-Working Day',
        'additionalInfo' => 'Timer stopped'
    ];
} elseif ($isPaused) {
    $statusConfig = [
        'bg' => 'bg-yellow-100',
        'text' => 'text-yellow-800',
        'icon' => 'pause-circle',
        'label' => '⏸️ Paused',
        'detail' => 'Waiting for resubmission',
        'additionalInfo' => $hasBeenReturned ? '(Returned)' : null
    ];
}
```

### File: _processing_status_card.blade.php

**Added new status type:**
```php
// Check if paused for non-working day
$isPausedForNonWorkingDay = false;
if ($reviewer->received_status === 'received' && $reviewer->started_processing_at && !$isPaused) {
    $workflow = $reviewer->transaction->workflow;
    $timeMethod = $workflow ? $workflow->time_calculation_method : 'calendar_days';
    if ($timeMethod === 'office_days' && isNonWorkingDay()) {
        $isPausedForNonWorkingDay = true;
    }
}

// Calculate current status
if ($reviewer->received_status === 'pending') {
    $status = 'not_received';
} elseif ($isPausedForNonWorkingDay) {
    $status = 'paused_non_working_day';
} elseif ($isPaused) {
    $status = 'paused';
}
```

**Large status card display:**
```blade
@elseif($status === 'paused_non_working_day')
    {{-- Processing Paused for Non-Working Day --}}
    <div class="flex items-start gap-4">
        <div class="flex-shrink-0">
            <div class="w-16 h-16 bg-orange-100 rounded-full flex items-center justify-center">
                <i data-lucide="calendar-off" class="w-8 h-8 text-orange-600"></i>
            </div>
        </div>
        <div class="flex-1">
            <h3 class="text-2xl font-bold text-orange-900 mb-2">⏸️ Timer Paused - Non-Working Day</h3>
            <p class="text-gray-600 mb-3">The processing timer is automatically paused because today is {{ now()->isWeekend() ? 'a weekend' : 'a holiday' }}. Only working hours are counted.</p>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <div class="bg-orange-50 border border-orange-200 rounded-lg p-3">
                    <div class="text-xs text-orange-700 mb-1">Effective Work Time</div>
                    <div class="text-xl font-bold text-orange-900">{{ \App\Services\TimeCalculationService::formatMinutes($effectiveMinutes) }}</div>
                </div>
                <div class="bg-orange-50 border border-orange-200 rounded-lg p-3">
                    <div class="text-xs text-orange-700 mb-1">Expected Time</div>
                    <div class="text-xl font-bold text-orange-900">{{ \App\Services\TimeCalculationService::formatMinutes($expectedMinutes) }}</div>
                </div>
            </div>
            <div class="mt-3 flex items-center gap-2 text-sm text-orange-800 bg-orange-50 border border-orange-200 rounded p-2">
                <i data-lucide="info" class="w-4 h-4"></i>
                <span>Timer will automatically resume on the next working day (Mon-Fri, 8AM-5PM)</span>
            </div>
        </div>
    </div>
@endif
```

## Badge Priority Order

1. **Non-Working Day Pause** (highest priority for office_days workflows)
   - Shows when: `office_days` workflow + current day is weekend/holiday
   - Color: Orange
   
2. **Return Pause**
   - Shows when: Transaction returned to originator
   - Color: Yellow
   
3. **Overdue**
   - Shows when: Effective processing time exceeds expected
   - Color: Red
   
4. **On Time** (default)
   - Shows when: Processing normally and within time
   - Color: Green

## User Experience

### On Non-Working Days
1. **Badge appears** showing "⏸️ Paused (Non-Working Day)"
2. **Status card** displays large paused indicator with:
   - Calendar-off icon
   - Clear explanation
   - Current effective work time
   - Auto-resume message
3. **Review actions** remain disabled (existing functionality)

### When Transaction Returned
1. **Badge appears** showing "⏸️ Paused (Returned)"
2. **Status card** displays pause indicator with:
   - Pause-circle icon
   - Time worked before pause
   - Pause count
   - Auto-resume on resubmission message

### Benefits
- ✅ **Clear Visual Feedback** - Users immediately see when timer is paused
- ✅ **Reduced Confusion** - No wondering why time isn't counting
- ✅ **Transparency** - Clear indication of pause reason
- ✅ **Automatic** - No manual action needed
- ✅ **Consistent** - Same badges across all views

## Color Scheme

| Status | Color | Background | Text | Use Case |
|--------|-------|------------|------|----------|
| Non-Working Day Pause | Orange | `bg-orange-100` | `text-orange-800` | Weekend/Holiday |
| Return Pause | Yellow | `bg-yellow-100` | `text-yellow-800` | Returned for corrections |
| Overdue | Red | `bg-red-100` | `text-red-800` | Time exceeded |
| On Time | Green | `bg-green-100` | `text-green-800` | Normal processing |
| Not Received | Purple | `bg-purple-100` | `text-purple-800` | Awaiting receipt |

## Testing

To test the paused badges:

1. **Non-Working Day Test:**
   - Change system date to Saturday/Sunday
   - Or set current date as holiday in TimeCalculationService
   - Open a review with `office_days` workflow
   - Badge should show "⏸️ Paused (Non-Working Day)"

2. **Return Pause Test:**
   - Return a transaction to originator
   - Open the reviewer record
   - Badge should show "⏸️ Paused (Returned)"
   - Status card should show pause details

3. **Calendar Days Test:**
   - Use a workflow with `calendar_days` method
   - Even on weekends, should NOT show non-working day pause
   - Should continue counting time normally

## Related Files
- [review.blade.php](../resources/views/transactions/reviews/review.blade.php)
- [_processing_time_badge.blade.php](../resources/views/transactions/reviews/partials/_processing_time_badge.blade.php)
- [_processing_status_card.blade.php](../resources/views/transactions/reviews/partials/_processing_status_card.blade.php)
- [ProcessingTimeService.php](../app/Services/ProcessingTimeService.php)

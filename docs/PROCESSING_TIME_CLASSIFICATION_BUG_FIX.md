# Processing Time Classification Bug Fix

## Issue Description

**Bug Report**: The Total Processing Time displayed "12d 1.0h" on a Travel Order, but the Workflow classification showed only "5 days complex" instead of the correct classification.

**Root Cause**: The workflow classification calculation was using calendar days (1440 minutes = 24 hours per day) even when the workflow was configured to use `office_days` time calculation method (e.g., 9 hours per day = 540 minutes per day).

## Example Scenario

**Workflow**: TS0001 - Travel Order
- **Time Calculation Method**: `office_days`
- **Business Hours**: 08:00 - 17:00 (9 hours per day)
- **Total Processing Minutes**: 5820 minutes

### Before Fix (INCORRECT):
- **Display**: 4d 1h (calendar time: 5820 ÷ 1440 = 4.04 days)
- **Classification Calculation**: 5820 ÷ 1440 = 4.04 days → **Complex** (4-7 days)
- **Problem**: Used calendar days for classification when workflow uses office days

### After Fix (CORRECT):
- **Display**: 4d 1h (calendar time - unchanged, this is correct)
- **Classification Calculation**: 5820 ÷ (9 hours × 60 min) = 5820 ÷ 540 = 10.78 days → **Highly Technical** (> 7 days)
- **Result**: Classification now correctly uses office days

## Classification Rules

| Category | Office Days Range |
|----------|------------------|
| Simple | ≤ 3 days |
| Complex | 4-7 days |
| Highly Technical | > 7 days |

## Changes Made

### 1. Fixed `getCalculatedClassification()` Method
**File**: `app/Models/Workflow.php` (Lines ~195-208)

**Before**:
```php
public function getCalculatedClassification(): string
{
    $totalMinutes = 0;
    foreach ($this->getWorkflowSteps() as $step) {
        $totalMinutes += $step['expected_processing_minutes'] ?? 0;
    }

    $totalDays = $totalMinutes / 1440; // Always uses calendar days

    if ($totalDays > 7) {
        return 'highly_technical';
    } elseif ($totalDays > 3) {
        return 'complex';
    }
    return 'simple';
}
```

**After**:
```php
public function getCalculatedClassification(): string
{
    $totalMinutes = 0;
    foreach ($this->getWorkflowSteps() as $step) {
        $totalMinutes += $step['expected_processing_minutes'] ?? 0;
    }

    // Calculate days based on time calculation method
    if ($this->time_calculation_method === 'office_days') {
        // Office days: use configured business hours
        $startTime = \Carbon\Carbon::parse($this->getBusinessHoursStart());
        $endTime = \Carbon\Carbon::parse($this->getBusinessHoursEnd());
        $officeHoursPerDay = $startTime->diffInHours($endTime);
        $minutesPerOfficeDay = $officeHoursPerDay * 60;
        $totalDays = $totalMinutes / $minutesPerOfficeDay;
    } else {
        // Calendar days: 24 hours per day
        $totalDays = $totalMinutes / 1440;
    }

    if ($totalDays > 7) {
        return 'highly_technical';
    } elseif ($totalDays > 3) {
        return 'complex';
    }
    return 'simple';
}
```

### 2. Fixed `getTotalEstimatedDays()` Method
**File**: `app/Models/Workflow.php` (Lines ~245-252)

**Before**:
```php
public function getTotalEstimatedDays(): float
{
    $totalMinutes = 0;
    foreach ($this->getWorkflowSteps() as $step) {
        $totalMinutes += $step['expected_processing_minutes'] ?? 0;
    }
    return round($totalMinutes / 1440, 1); // Always uses calendar days
}
```

**After**:
```php
public function getTotalEstimatedDays(): float
{
    $totalMinutes = 0;
    foreach ($this->getWorkflowSteps() as $step) {
        $totalMinutes += $step['expected_processing_minutes'] ?? 0;
    }
    
    // Return days based on time calculation method
    if ($this->time_calculation_method === 'office_days') {
        $startTime = \Carbon\Carbon::parse($this->getBusinessHoursStart());
        $endTime = \Carbon\Carbon::parse($this->getBusinessHoursEnd());
        $officeHoursPerDay = $startTime->diffInHours($endTime);
        $minutesPerOfficeDay = $officeHoursPerDay * 60;
        return round($totalMinutes / $minutesPerOfficeDay, 1);
    }
    
    // Calendar days: 24 hours per day
    return round($totalMinutes / 1440, 1);
}
```

### 3. Updated View Files to Use Model Methods
**Files**: 
- `resources/views/workflows/index.blade.php`
- `resources/views/workflows/archive.blade.php`

**Changed**:
```php
// Before: Hard-coded calendar days calculation
$totalDays = round($totalMinutes / 1440, 1);

// After: Use workflow's method (respects office_days vs calendar_days)
$totalDays = $workflow->getTotalEstimatedDays();
```

## Understanding the Display

### Total Processing Time Display: "4d 1h"
- Shows the **absolute time** in calendar format
- 5820 minutes = 4 days (4 × 1440) + 60 minutes (1 hour)
- This is **intentional and correct** - it shows the raw time span

### Workflow Classification: "Highly Technical"
- Based on **office days** calculation
- 5820 minutes ÷ (9 hours × 60 min/hour) = 10.78 office days
- 10.78 days > 7 days → Highly Technical

## Test Files Created

1. **`tests/test_processing_time_classification_bug.php`**
   - Tests the classification bug with actual workflow data
   - Compares calendar days vs office days calculations
   - Confirms the fix

2. **`tests/test_transaction_display.php`**
   - Comprehensive test showing how processing time is displayed
   - Explains the difference between display format and classification
   - Shows step-by-step calculations

## How to Run Tests

```bash
# Test the classification bug fix
php tests/test_processing_time_classification_bug.php

# Test comprehensive transaction display
php tests/test_transaction_display.php
```

## Impact

### Before Fix:
- ✗ Workflows with `office_days` were misclassified
- ✗ Travel Order (10.8 office days) showed as "Complex" instead of "Highly Technical"
- ✗ Could lead to incorrect SLA expectations and resource allocation

### After Fix:
- ✓ Workflows correctly classified based on their time calculation method
- ✓ Office days workflows use business hours for classification
- ✓ Calendar days workflows continue to use 24-hour days
- ✓ Display format remains unchanged (shows absolute time)

## Notes

- The "Total Processing Time" display (e.g., "4d 1h") shows **calendar time** and is unchanged
- The **classification** now correctly uses office days when configured
- Both displays are correct - they serve different purposes:
  - Display time: Shows absolute duration in calendar format
  - Classification: Determines workflow complexity based on actual working days

## Related Files

- `app/Models/Workflow.php` - Main fix location
- `app/Services/Transaction/WorkflowConfigService.php` - Uses getCalculatedClassification()
- `resources/views/workflows/index.blade.php` - Updated to use getTotalEstimatedDays()
- `resources/views/workflows/archive.blade.php` - Updated to use getTotalEstimatedDays()
- `resources/views/workflows/create.blade.php` - Frontend classification display
- `resources/views/transactions/create.blade.php` - Transaction creation form

## Date Fixed
February 13, 2026

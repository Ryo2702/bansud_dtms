# Office Days Time Calculation Configuration

## Overview

The Document Tracking and Management System (DTMS) now uses **Office Days** as the only time calculation method. This ensures that processing time tracking accurately reflects actual working hours, excluding weekends, holidays, and non-business hours.

## What are Office Days?

Office Days calculation counts only the actual business hours when staff are working:
- **Excludes**: Weekends (Saturday & Sunday)
- **Excludes**: Official holidays and designated non-working days
- **Counts Only**: Time within configured business hours (e.g., 8:00 AM - 5:00 PM)

### Example

If a transaction is received at **2:00 PM on Friday** and approved at **10:00 AM on Monday**:

- **Office Days Calculation**: Only counts 3 hours (Friday 2:00 PM - 5:00 PM)
  - Saturday and Sunday are excluded (weekend)
  - Monday 8:00 AM - 10:00 AM would be counted when work resumes

## Configuration

### Database Schema

The `workflows` table includes the following fields for office days configuration:

```php
// Time calculation method (always 'office_days')
'time_calculation_method' => 'office_days'

// Business hours configuration
'business_hours_start' => '08:00'  // Default: 8:00 AM
'business_hours_end' => '17:00'    // Default: 5:00 PM

// Excluded dates (holidays, special non-working days)
'excluded_dates' => [
    '2026-01-01',  // New Year's Day
    '2026-12-25',  // Christmas
    // Add more as needed
]

// Processing time thresholds (in minutes)
'expected_processing_time' => 30        // Default per step
'beyond_processing_threshold' => 60     // Warning threshold (orange)
'overdue_threshold' => 120              // Critical threshold (red)
```

### Workflow Model Methods

```php
// Get business hours start time
$workflow->getBusinessHoursStart()  // Returns: '08:00'

// Get business hours end time
$workflow->getBusinessHoursEnd()    // Returns: '17:00'

// Get all excluded dates (includes default holidays)
$workflow->getExcludedDates()       // Returns: ['2026-01-01', '2026-12-25', ...]

// Check if using office days (always true)
$workflow->useBusinessDays()        // Returns: true
$workflow->isBusinessDays()         // Returns: true

// Calculate processing time for a specific period
$minutes = $workflow->calculateProcessingMinutes($startTime, $endTime);

// Calculate expected completion time
$completionTime = $workflow->calculateExpectedCompletionTime(960); // 2 office days
```

## Business Hours Configuration

### Setting Business Hours

When creating or updating a workflow, configure the business hours:

```php
Workflow::create([
    'transaction_type_id' => 1,
    'time_calculation_method' => 'office_days',
    'business_hours_start' => '08:00',    // 8:00 AM
    'business_hours_end' => '17:00',      // 5:00 PM
    'expected_processing_time' => 960,    // 2 office days (16 hours)
]);
```

### Common Business Hours Configurations

#### Standard Government Office Hours (8 AM - 5 PM)
```php
'business_hours_start' => '08:00'
'business_hours_end' => '17:00'
// Daily working hours: 9 hours (8 AM - 5 PM with 1 hour lunch)
// Actual office hours: 8 hours
```

#### Extended Hours (7 AM - 6 PM)
```php
'business_hours_start' => '07:00'
'business_hours_end' => '18:00'
// Daily working hours: 11 hours
```

#### Half-Day Schedule (8 AM - 12 PM)
```php
'business_hours_start' => '08:00'
'business_hours_end' => '12:00'
// Daily working hours: 4 hours
```

## Holiday Configuration

### Default Philippine Holidays

The system includes Philippine national holidays by default:

```php
use App\Services\TimeCalculationService;

$holidays = TimeCalculationService::getDefaultHolidays(2026);

// Returns:
[
    '2026-01-01',  // New Year's Day
    '2026-04-09',  // Araw ng Kagitingan (Day of Valor)
    '2026-05-01',  // Labor Day
    '2026-06-12',  // Independence Day
    '2026-08-21',  // Ninoy Aquino Day
    '2026-08-30',  // National Heroes Day
    '2026-11-01',  // All Saints' Day
    '2026-11-30',  // Bonifacio Day
    '2026-12-25',  // Christmas Day
    '2026-12-30',  // Rizal Day
    '2026-12-31',  // New Year's Eve
]
```

### Adding Custom Holidays/Non-Working Days

Add workflow-specific non-working days:

```php
Workflow::create([
    'transaction_type_id' => 1,
    'time_calculation_method' => 'office_days',
    'excluded_dates' => [
        '2026-02-14',  // Special local holiday
        '2026-03-15',  // Office closed for training
        '2026-06-20',  // Department anniversary
    ],
]);
```

### Updating Holidays

To update holidays for an existing workflow:

```php
$workflow->update([
    'excluded_dates' => array_merge(
        $workflow->excluded_dates ?? [],
        ['2026-07-04'] // Add new holiday
    )
]);
```

## Processing Time Calculation

### How Time is Calculated

1. **Start Time**: When reviewer marks transaction as received
2. **End Time**: When reviewer takes action (approve/reject/return)
3. **Calculation**: Only counts minutes within business hours, excluding weekends and holidays

### Example Calculation

**Scenario**: Transaction received Friday at 3:00 PM, approved Monday at 11:00 AM

**Business Hours**: 8:00 AM - 5:00 PM (9 hours daily)

**Excluded**: Saturday, Sunday

**Calculation**:
```
Friday 3:00 PM - 5:00 PM = 2 hours (120 minutes)
Saturday = 0 hours (weekend)
Sunday = 0 hours (weekend)
Monday 8:00 AM - 11:00 AM = 3 hours (180 minutes)

Total: 5 hours (300 minutes)
```

### Using TimeCalculationService

```php
use App\Services\TimeCalculationService;
use Carbon\Carbon;

$startTime = Carbon::parse('2026-02-07 14:00:00'); // Friday 2 PM
$endTime = Carbon::parse('2026-02-10 10:00:00');   // Monday 10 AM

$minutes = TimeCalculationService::calculateMinutes(
    $startTime,
    $endTime,
    'office_days',
    ['2026-02-09'], // Exclude Monday as holiday
    '08:00',        // Business start
    '17:00'         // Business end
);

// Result: Only Friday 2 PM - 5 PM = 180 minutes
// (Weekend and Monday holiday excluded)
```

## Processing Time Status

### Status Indicators

The system uses three status levels based on processing time:

1. **On Time** (Green)
   - Actual time ≤ Expected time
   - Processing is within normal limits

2. **Beyond Processing** (Orange)
   - Actual time > Expected time
   - Actual time ≤ Overdue threshold
   - Warning: Processing is taking longer than expected

3. **Overdue** (Red)
   - Actual time > Overdue threshold
   - Critical: Immediate attention required

### Configuring Thresholds

```php
Workflow::create([
    'expected_processing_time' => 480,        // 1 office day (8 hours)
    'beyond_processing_threshold' => 960,     // 2 office days (warning)
    'overdue_threshold' => 1440,              // 3 office days (critical)
]);
```

### Status Determination

```php
use App\Services\TimeCalculationService;

$actualMinutes = 720;    // 1.5 office days
$expectedMinutes = 480;  // 1 office day

$status = TimeCalculationService::determineStatus($actualMinutes, $expectedMinutes);
// Returns: 'overdue'
```

## UI Integration

### Workflow Configuration Form

The workflow creation/edit forms automatically show office days configuration:

- **Time Calculation Method**: Fixed to "Office Days"
- **Business Hours Start**: Time input (default: 08:00)
- **Business Hours End**: Time input (default: 17:00)
- **Excluded Dates**: JSON array input for holidays

### Transaction Review Display

When viewing a transaction:
- Processing time shows only office hours counted
- Weekends and holidays are automatically excluded
- Status indicators (green/orange/red) based on office days

## Best Practices

### 1. Set Realistic Processing Times

Base your expected processing times on actual office hours:

```php
// BAD: Expecting 24 hours (ignores that 16 hours are non-working)
'expected_processing_time' => 1440

// GOOD: 1 office day = 8 working hours
'expected_processing_time' => 480

// GOOD: 2 office days = 16 working hours
'expected_processing_time' => 960
```

### 2. Keep Holiday List Updated

Review and update excluded dates annually:

```php
// Update at start of each year
$workflow->update([
    'excluded_dates' => TimeCalculationService::getDefaultHolidays(2027)
]);
```

### 3. Consider Department-Specific Schedules

Different departments may have different working hours:

```php
// Finance Department: 8 AM - 4 PM
Workflow::create([
    'business_hours_start' => '08:00',
    'business_hours_end' => '16:00',
]);

// IT Department: 9 AM - 6 PM
Workflow::create([
    'business_hours_start' => '09:00',
    'business_hours_end' => '18:00',
]);
```

### 4. Document Special Cases

Add comments for workflows with unusual schedules:

```php
// Special handling: 24/7 emergency workflow
// Still using office_days but with extended hours
Workflow::create([
    'description' => 'Emergency requests - monitored outside business hours',
    'business_hours_start' => '00:00',
    'business_hours_end' => '23:59',
    'excluded_dates' => [], // No excluded dates for emergencies
]);
```

## Migration from Calendar Days

If you previously used `calendar_days`, note these changes:

### Database Changes

```sql
-- Old schema
time_calculation_method ENUM('calendar_days', 'office_days') DEFAULT 'calendar_days'

-- New schema
time_calculation_method ENUM('office_days') DEFAULT 'office_days'
```

### Code Changes

All workflows now automatically use office days:

```php
// Before: Had to check method
if ($workflow->time_calculation_method === 'office_days') {
    // Special handling
}

// After: Always office days
// No need to check, always uses business hours calculation
$minutes = $workflow->calculateProcessingMinutes($start, $end);
```

### Time Estimation Changes

Update your time estimates to reflect office hours:

```php
// Before (calendar days): 2 days = 2880 minutes (48 hours)
'expected_processing_time' => 2880

// After (office days): 2 days = 960 minutes (16 working hours)
'expected_processing_time' => 960
```

## Helper Functions

### Format Minutes to Human-Readable

```php
use App\Services\TimeCalculationService;

echo TimeCalculationService::formatMinutes(45);    // "45m"
echo TimeCalculationService::formatMinutes(90);    // "1h 30m"
echo TimeCalculationService::formatMinutes(480);   // "8h"
echo TimeCalculationService::formatMinutes(1440);  // "1d"
echo TimeCalculationService::formatMinutes(5040);  // "1w 3d"
```

### Check if Today is a Non-Working Day

```php
use Carbon\Carbon;

function isNonWorkingDay(?Workflow $workflow = null): bool {
    $today = Carbon::today()->format('Y-m-d');
    
    // Check if weekend
    if (Carbon::today()->isWeekend()) {
        return true;
    }
    
    // Check if holiday
    if ($workflow) {
        return in_array($today, $workflow->getExcludedDates());
    }
    
    return in_array($today, TimeCalculationService::getDefaultHolidays());
}
```

## Troubleshooting

### Issue: Processing time seems incorrect

**Check**:
1. Business hours configuration is correct
2. Holidays are properly configured
3. Timezone settings are consistent

### Issue: Transaction shows as overdue but was processed quickly

**Solution**: Adjust thresholds based on office hours:

```php
// If expected is 1 office day (480 min)
// Set overdue threshold appropriately
'expected_processing_time' => 480,
'beyond_processing_threshold' => 600,  // 1.25 days
'overdue_threshold' => 720,            // 1.5 days
```

### Issue: Need to count time outside business hours

**Solution**: Extend business hours for specific workflows:

```php
'business_hours_start' => '00:00',
'business_hours_end' => '23:59',
```

## Summary

- ✅ **Office Days Only**: All workflows now use office days time calculation
- ✅ **Automatic Weekend Exclusion**: Saturday and Sunday never count
- ✅ **Holiday Support**: Default Philippine holidays + custom dates
- ✅ **Flexible Hours**: Configure business hours per workflow
- ✅ **Accurate Tracking**: Only count actual working time
- ✅ **Status Indicators**: Clear visual feedback on processing status

For more information, see:
- [PROCESSING_TIME_TRACKING.md](./PROCESSING_TIME_TRACKING.md) - How processing time is tracked
- [examples/processing_time_examples.php](../examples/processing_time_examples.php) - Usage examples

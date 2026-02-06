# Processing Time Status System - Implementation Guide

## Overview
The processing time status system has been updated to provide clearer, more configurable time tracking with support for both calendar days and business days calculation.

## Key Changes

### 1. Simplified Status System
**Previous System:**
- `on_time` - Within expected time
- `beyond_processing` - Exceeded expected but within threshold
- `overdue` - Exceeded threshold

**New System:**
- `on_time` - Within expected processing time
- `overdue` - Exceeded expected processing time

### 2. Business Day Calculation
Added support for calculating processing time using business days (excluding weekends and holidays).

## Workflow Configuration

Each workflow can now be configured with:

### Time Calculation Method
```php
$workflow->time_calculation_method = 'calendar_days'; // or 'business_days'
```

- **calendar_days**: Counts all days including weekends/holidays (24/7 calculation)
- **business_days**: Only counts working days, excluding weekends and holidays

### Business Hours (for business_days method)
```php
$workflow->business_hours_start = '08:00';
$workflow->business_hours_end = '17:00';
```

Default business hours: 8:00 AM - 5:00 PM

### Excluded Dates (Holidays)
```php
$workflow->excluded_dates = [
    '2026-01-01', // New Year's Day
    '2026-12-25', // Christmas Day
    // Add custom holidays
];
```

The system automatically includes Philippine national holidays when using `business_days` method.

## How It Works

### Scenario 1: Individual Stage Overdue
**Question:** When a document is in a specific stage and stays longer than expected?

**Answer:** YES - Each stage shows "OVERDUE" when it exceeds its `expected_processing_minutes`.

**Example:**
- Stage has `expected_processing_minutes = 4320` (3 days)
- If stage takes 4+ days → **OVERDUE**
- Display shows: "Overdue" badge (red)

### Scenario 2: Overall Processing Time
**Question:** When total time from document creation exceeds expected time?

**Answer:** YES - Transaction shows overall status based on ALL stages.

**Logic:**
- If ANY stage is overdue → Transaction is **OVERDUE**
- If all stages are on time → Transaction is **ON TIME**

### Scenario 3: Priority Display
**Question:** Which status is shown when both apply?

**Answer:** 
- **Individual Stage Status**: Each reviewer sees their own stage status
- **Overall Transaction Status**: Aggregated status from all stages
- **Priority Rule**: Any overdue stage makes entire transaction overdue

### Scenario 4: Time Calculation

#### Calendar Days Method
```php
'time_calculation_method' => 'calendar_days'
```
- Counts: All days, 24/7
- Includes: Weekends and holidays
- Calculation: Continuous time from start to end
- Use case: Urgent processes that don't stop for weekends

#### Business Days Method
```php
'time_calculation_method' => 'business_days'
```
- Counts: Only business hours on working days
- Excludes: Weekends (Saturday, Sunday)
- Excludes: Holidays (configured in `excluded_dates`)
- Business hours: Configurable (default 8:00 AM - 5:00 PM)
- Use case: Standard office processes

## Code Examples

### Setting Up a Workflow

```php
use App\Models\Workflow;

// Create workflow with calendar days
$workflow = Workflow::create([
    'transaction_type_id' => 1,
    'description' => 'Urgent Document Processing',
    'time_calculation_method' => 'calendar_days',
    'expected_processing_time' => 2880, // 2 days in minutes
    'overdue_threshold' => 4320, // 3 days (deprecated but kept for compatibility)
]);

// Create workflow with business days
$workflow = Workflow::create([
    'transaction_type_id' => 2,
    'description' => 'Standard Document Review',
    'time_calculation_method' => 'business_days',
    'business_hours_start' => '08:00',
    'business_hours_end' => '17:00',
    'excluded_dates' => [
        '2026-01-01',
        '2026-12-25',
    ],
    'expected_processing_time' => 2880, // 2 business days
]);
```

### Calculating Processing Time

```php
use App\Services\TimeCalculationService;
use Carbon\Carbon;

// Manual calculation
$startTime = Carbon::parse('2026-02-03 14:30:00'); // Monday 2:30 PM
$endTime = Carbon::parse('2026-02-05 10:00:00'); // Wednesday 10:00 AM

// Using workflow configuration
$workflow = Workflow::find('TS0001');
$actualMinutes = $workflow->calculateProcessingMinutes($startTime, $endTime);

// Calendar days result: ~2,610 minutes (1 day 19.5 hours)
// Business days result: ~735 minutes (12.25 business hours)
```

### Checking Status

```php
use App\Models\TransactionReviewer;

$review = TransactionReviewer::find($id);

// Get current status
$status = $review->processing_time_status; // 'on_time' or 'overdue'

// Get badge class for UI
$badgeClass = $review->getProcessingTimeBadgeClass(); // 'badge-success' or 'badge-error'

// Get label
$label = $review->getProcessingTimeLabel(); // 'On Time' or 'Overdue'

// For ongoing reviews
$currentStatus = $review->getCurrentProcessingTimeStatus();
```

### Transaction Overall Status

```php
use App\Models\Transaction;

$transaction = Transaction::find($id);

// Update overall status (called automatically after reviewer actions)
$transaction->updateOverallProcessingStatus();

// Check status
if ($transaction->isOverdueProcessing()) {
    // Handle overdue transaction
}

// Get UI elements
$label = $transaction->getProcessingStatusLabel(); // 'On Time' or 'Overdue'
$badgeClass = $transaction->getProcessingStatusBadgeClass(); // 'badge-success' or 'badge-error'
```

## Migration Notes

### Automatic Updates
The migration automatically:
1. ✅ Adds time calculation configuration to workflows table
2. ✅ Updates enum values (removes `beyond_processing`)
3. ✅ Converts existing `beyond_processing` records to `overdue`
4. ✅ Sets default values for existing workflows

### Default Behavior
- Existing workflows: Use `calendar_days` method (maintains current behavior)
- New workflows: Default to `calendar_days` unless specified
- Business hours: Default 08:00 - 17:00 if not specified

## TimeCalculationService API

### Main Methods

#### calculateMinutes()
```php
TimeCalculationService::calculateMinutes(
    Carbon $startTime,
    Carbon $endTime,
    string $method = 'calendar_days',
    array $excludedDates = [],
    ?string $businessHoursStart = null,
    ?string $businessHoursEnd = null
): int
```

#### determineStatus()
```php
TimeCalculationService::determineStatus(
    int $actualMinutes,
    int $expectedMinutes
): string // Returns 'on_time' or 'overdue'
```

#### formatMinutes()
```php
TimeCalculationService::formatMinutes(int $minutes): string
// Examples:
// 45 → "45m"
// 120 → "2h"
// 1500 → "1d 1h"
// 10080 → "1w"
```

#### calculateExpectedCompletionTime()
```php
TimeCalculationService::calculateExpectedCompletionTime(
    int $expectedMinutes,
    string $method = 'calendar_days',
    array $excludedDates = [],
    ?string $businessHoursStart = null,
    ?string $businessHoursEnd = null
): Carbon
```

#### getDefaultHolidays()
```php
TimeCalculationService::getDefaultHolidays(int $year = null): array
// Returns Philippine national holidays for the given year
```

## Database Schema

### Workflows Table
```sql
time_calculation_method ENUM('calendar_days', 'business_days') DEFAULT 'calendar_days'
business_hours_start TIME NULL
business_hours_end TIME NULL
excluded_dates JSON NULL
```

### Status Enums (Updated)
```sql
-- transactions.overall_processing_status
ENUM('on_time', 'overdue')

-- transaction_reviewers.processing_time_status
ENUM('on_time', 'overdue')
```

## Best Practices

### 1. Choose Appropriate Calculation Method
- **Use calendar_days for:**
  - Urgent/emergency processes
  - 24/7 operations
  - Time-critical workflows
  
- **Use business_days for:**
  - Standard office workflows
  - Multi-day approvals
  - Regular document processing

### 2. Set Realistic Expected Times
```php
// For business_days, consider only working hours
// Example: 2 business days = 16 hours = 960 minutes
$expectedMinutes = 2 * 8 * 60; // 2 days × 8 hours × 60 minutes

// For calendar_days, use full 24-hour periods
$expectedMinutes = 2 * 24 * 60; // 2 days × 24 hours × 60 minutes
```

### 3. Update Holidays Annually
```php
// Update workflow excluded dates at start of year
$workflow->update([
    'excluded_dates' => array_merge(
        TimeCalculationService::getDefaultHolidays(2027),
        ['2027-03-15'] // Custom holiday
    )
]);
```

### 4. Monitor Processing Status
```php
// Query overdue transactions
$overdueTransactions = Transaction::overdueProcessing()->get();

// Query overdue reviews
$overdueReviews = TransactionReviewer::overdue()->get();
```

## UI Display Examples

### Review Card
```blade
<div class="badge {{ $review->getProcessingTimeBadgeClass() }}">
    {{ $review->getProcessingTimeLabel() }}
</div>

<div class="text-sm">
    Expected: {{ TimeCalculationService::formatMinutes($review->expected_processing_minutes) }}
    Actual: {{ $review->getFormattedProcessingTime() }}
</div>
```

### Transaction Summary
```blade
<div class="badge {{ $transaction->getProcessingStatusBadgeClass() }}">
    {{ $transaction->getProcessingStatusLabel() }}
</div>

<div class="text-sm">
    Total Time: {{ $transaction->getFormattedProcessingTime() }}
    Overdue Steps: {{ $transaction->steps_overdue }}
</div>
```

## Troubleshooting

### Issue: Processing time seems incorrect
**Check:**
1. Workflow's `time_calculation_method` setting
2. Business hours configuration if using business_days
3. Excluded dates (holidays) configuration
4. Time zones (all times use server timezone)

### Issue: Status not updating
**Solution:**
```php
// Manually trigger status update
$transaction->updateOverallProcessingStatus();
```

### Issue: Business days calculation includes weekends
**Check:**
1. Ensure `time_calculation_method` is set to 'business_days'
2. Verify business hours are configured
3. Check if dates fall within business hours

## Summary

| Aspect | Answer |
|--------|--------|
| **Individual Stage Overdue** | Shows "OVERDUE" when exceeding expected time |
| **Overall Processing** | Aggregates all stages; any overdue → transaction overdue |
| **Status Priority** | Overdue status takes precedence |
| **Time Calculation** | Configurable per workflow: calendar or business days |
| **Weekends/Holidays** | Excluded only in business_days mode |
| **Business Hours** | Configurable (default 8 AM - 5 PM) |
| **Display** | Both individual stage and overall status shown |

## Support
For questions or issues, refer to:
- [TimeCalculationService.php](app/Services/TimeCalculationService.php)
- [Workflow Model](app/Models/Workflow.php)
- [Transaction Model](app/Models/Transaction.php)
- [TransactionReviewer Model](app/Models/TransactionReviewer.php)

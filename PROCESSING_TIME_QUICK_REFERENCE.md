# Processing Time Status - Quick Reference Card

## Status Values

| Status | Meaning | Badge Color |
|--------|---------|-------------|
| `on_time` | Within expected processing time | 🟢 Green |
| `overdue` | Exceeded expected processing time | 🔴 Red |

---

## Time Calculation Methods

### Calendar Days (24/7)
```php
'time_calculation_method' => 'calendar_days'
```
- ✅ Includes weekends
- ✅ Includes holidays
- ✅ 24-hour counting
- 📌 Use for: Urgent processes

### Business Days (Working Hours)
```php
'time_calculation_method' => 'business_days'
```
- ❌ Excludes weekends
- ❌ Excludes holidays
- ⏰ Business hours only (8 AM - 5 PM default)
- 📌 Use for: Standard workflows

---

## Quick Code Snippets

### Check Transaction Status
```php
$transaction = Transaction::find($id);

if ($transaction->isOverdueProcessing()) {
    // Handle overdue
}

echo $transaction->getProcessingStatusLabel(); // "On Time" or "Overdue"
```

### Check Review Status
```php
$review = TransactionReviewer::find($id);

if ($review->processing_time_status === 'overdue') {
    // Handle overdue review
}

echo $review->getProcessingTimeLabel(); // "On Time" or "Overdue"
```

### Calculate Time
```php
$workflow = Workflow::find('TS0001');
$minutes = $workflow->calculateProcessingMinutes($startTime, $endTime);
```

### Format Time
```php
use App\Services\TimeCalculationService;

echo TimeCalculationService::formatMinutes(1500); // "1d 1h"
```

---

## Workflow Configuration Templates

### Template 1: Urgent Processing
```php
[
    'time_calculation_method' => 'calendar_days',
    'expected_processing_time' => 1440, // 1 day
]
```

### Template 2: Standard Processing
```php
[
    'time_calculation_method' => 'business_days',
    'business_hours_start' => '08:00',
    'business_hours_end' => '17:00',
    'excluded_dates' => ['2026-01-01', '2026-12-25'],
    'expected_processing_time' => 480, // 1 business day (8 hours)
]
```

### Template 3: Extended Review
```php
[
    'time_calculation_method' => 'business_days',
    'business_hours_start' => '08:00',
    'business_hours_end' => '17:00',
    'excluded_dates' => TimeCalculationService::getDefaultHolidays(),
    'expected_processing_time' => 2400, // 5 business days
]
```

---

## Time Conversions

| Duration | Minutes | Calendar | Business (8hr/day) |
|----------|---------|----------|--------------------|
| 1 hour | 60 | 1h | 1h |
| 4 hours | 240 | 4h | 4h (half day) |
| 8 hours | 480 | 8h | 1 business day |
| 1 day | 1,440 | 1d | 1.8 business days |
| 2 days | 2,880 | 2d | 3.6 business days |
| 1 week | 10,080 | 1w | 12.6 business days |

---

## Database Fields

### workflows table
```
time_calculation_method → 'calendar_days' or 'business_days'
business_hours_start → '08:00'
business_hours_end → '17:00'
excluded_dates → ['2026-01-01', ...]
```

### transactions table
```
overall_processing_status → 'on_time' or 'overdue'
total_processing_minutes → sum of all steps
steps_overdue → count of overdue steps
```

### transaction_reviewers table
```
processing_time_status → 'on_time' or 'overdue'
expected_processing_minutes → workflow step config
actual_processing_minutes → calculated value
started_processing_at → timestamp
action_taken_at → timestamp
```

---

## Common Queries

### Find Overdue Transactions
```php
$overdue = Transaction::overdueProcessing()->get();
```

### Find Overdue Reviews
```php
$overdue = TransactionReviewer::overdue()->get();
```

### Get On-Time Transactions
```php
$onTime = Transaction::onTime()->get();
```

---

## UI Badge Classes

### Transaction Status
```blade
<span class="{{ $transaction->getProcessingStatusBadgeClass() }}">
    {{ $transaction->getProcessingStatusLabel() }}
</span>
```

### Reviewer Status
```blade
<span class="{{ $review->getProcessingTimeBadgeClass() }}">
    {{ $review->getProcessingTimeLabel() }}
</span>
```

---

## Troubleshooting

| Issue | Solution |
|-------|----------|
| Time seems too long | Check if using business_days with weekends/holidays |
| Status not updating | Call `$transaction->updateOverallProcessingStatus()` |
| Wrong calculation method | Check workflow's `time_calculation_method` field |
| Missing holidays | Add to workflow's `excluded_dates` array |

---

## Key Changes from Old System

| Old | New | Reason |
|-----|-----|--------|
| 3 statuses (on_time, beyond_processing, overdue) | 2 statuses (on_time, overdue) | Simplified |
| Fixed calendar calculation | Configurable (calendar or business) | Flexibility |
| No holiday support | Full holiday configuration | Accuracy |
| Threshold comparison | Direct expected vs actual | Clarity |

---

## Resources

- 📚 **Full Guide:** `PROCESSING_TIME_CALCULATION_GUIDE.md`
- 📋 **Update Summary:** `PROCESSING_TIME_STATUS_UPDATE_SUMMARY.md`
- 💻 **Examples:** `examples/processing_time_examples.php`
- 🔧 **Service Code:** `app/Services/TimeCalculationService.php`

---

**Version:** 2.0 | **Updated:** February 5, 2026

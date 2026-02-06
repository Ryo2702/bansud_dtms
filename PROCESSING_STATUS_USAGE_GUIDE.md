# Processing Status Tracking - Usage Guide

This guide explains how to use the new processing status tracking features in the transaction system.

## Quick Reference

### Transaction Model - New Methods

```php
// Check processing status
$transaction->isOnTime();              // Returns true if on_time
$transaction->isBeyondProcessing();    // Returns true if beyond_processing  
$transaction->isOverdueProcessing();   // Returns true if overdue

// Get status information
$transaction->getProcessingStatusLabel();      // "On Time", "Beyond Processing", or "Overdue"
$transaction->getProcessingStatusBadgeClass(); // CSS class: badge-success, badge-warning, badge-error

// Get formatted processing time
$transaction->getFormattedProcessingTime();    // "2h 30m" or "45m"

// Update overall status (called automatically by controller)
$transaction->updateOverallProcessingStatus();

// Access raw values
$transaction->overall_processing_status;  // 'on_time', 'beyond_processing', or 'overdue'
$transaction->total_processing_minutes;   // Total minutes spent processing
$transaction->steps_beyond_processing;    // Count of steps beyond expected time
$transaction->steps_overdue;              // Count of overdue steps
```

### Transaction Model - New Scopes

```php
// Filter by processing status
Transaction::onTime()->get();              // Get all on-time transactions
Transaction::beyondProcessing()->get();    // Get all transactions beyond processing
Transaction::overdueProcessing()->get();   // Get all overdue transactions

// Combine with other scopes
Transaction::inProgress()
    ->beyondProcessing()
    ->where('department_id', $deptId)
    ->get();
```

### TransactionReviewer Model - New Methods

```php
// Processing time status
$reviewer->getProcessingTimeBadgeClass();  // Returns: badge-success, badge-warning, badge-error
$reviewer->getProcessingTimeLabel();       // Returns: "On Time", "Beyond Processing", "Overdue"
$reviewer->getFormattedProcessingTime();   // Returns: "2h 30m"
$reviewer->getCurrentProcessingMinutes();  // Current processing time if still in progress
$reviewer->getCurrentProcessingTimeStatus(); // Current status if still processing

// Pause/Resume functionality
$reviewer->pauseProcessing();              // Pause the processing timer
$reviewer->resumeProcessing();             // Resume the processing timer
$reviewer->getEffectiveProcessingMinutes(); // Get time excluding pauses

// Return tracking
$reviewer->getReturnTypeLabel();           // "Return to Previous Step", etc.
$reviewer->getReturnSourceLabel();         // "From Next Step", etc.

// Skip tracking
$reviewer->isSkipped();                    // Check if step was skipped
$reviewer->wasReturnedAfterSkip();        // Check if returned after being skipped
$reviewer->getSkipCategoryLabel();        // "Urgent Priority", etc.
$reviewer->getSkipCategoryBadgeClass();   // CSS class for skip category

// Access raw values
$reviewer->processing_time_status;         // 'on_time', 'beyond_processing', 'overdue'
$reviewer->actual_processing_minutes;      // Actual time spent
$reviewer->expected_processing_minutes;    // Expected time
$reviewer->is_processing_paused;          // Boolean
$reviewer->total_paused_minutes;          // Total pause duration
$reviewer->pause_count;                   // Number of pauses
$reviewer->pause_history;                 // Array of pause events
```

## Usage Examples

### 1. Display Processing Status in Views

```blade
<!-- Show transaction overall status -->
<span class="badge {{ $transaction->getProcessingStatusBadgeClass() }}">
    {{ $transaction->getProcessingStatusLabel() }}
</span>

<!-- Show processing time -->
<div>
    Processing Time: {{ $transaction->getFormattedProcessingTime() }}
</div>

<!-- Show step metrics -->
<div>
    Steps Beyond Processing: {{ $transaction->steps_beyond_processing }}
    Overdue Steps: {{ $transaction->steps_overdue }}
</div>
```

### 2. Filter Transactions in Controllers

```php
// Get all transactions that are behind schedule
$behindSchedule = Transaction::query()
    ->where(function($q) {
        $q->where('overall_processing_status', 'beyond_processing')
          ->orWhere('overall_processing_status', 'overdue');
    })
    ->inProgress()
    ->get();

// Get on-time completed transactions
$onTimeCompleted = Transaction::completed()
    ->onTime()
    ->get();
```

### 3. Dashboard Statistics

```php
use App\Services\Transaction\TrasactionService;

$service = app(TrasactionService::class);
$stats = $service->getStatistics($departmentId);

// Available stats:
// - $stats['on_time']
// - $stats['beyond_processing']
// - $stats['overdue_processing']
// - $stats['total']
// - $stats['in_progress']
// - $stats['completed']
// - $stats['overdue']
// - $stats['urgent']
```

### 4. Manual Status Update

```php
// After making changes to reviewers, update transaction status
$transaction->reviewers()->where('status', 'approved')->each(function($reviewer) {
    // ... modify reviewer processing data
});

// Recalculate overall status
$transaction->updateOverallProcessingStatus();
```

### 5. Pause/Resume Processing

```php
// When returning a transaction
$reviewer->pauseProcessing();

// When transaction is resubmitted and comes back
$reviewer->resumeProcessing();

// Get effective time (excluding pauses)
$effectiveTime = $reviewer->getEffectiveProcessingMinutes();
```

### 6. Query by Processing Performance

```php
// Find all overdue reviewers for a department
$overdueReviewers = TransactionReviewer::query()
    ->where('department_id', $deptId)
    ->where('processing_time_status', 'overdue')
    ->pending()
    ->get();

// Find transactions with multiple overdue steps
$criticalTransactions = Transaction::query()
    ->where('steps_overdue', '>', 1)
    ->inProgress()
    ->orderByDesc('steps_overdue')
    ->get();
```

## Automatic Updates

The following actions automatically trigger processing status updates:

1. **When a reviewer approves** - `TransactionReviewerController::approve()`
   - Calculates actual_processing_minutes
   - Determines processing_time_status
   - Calls `$transaction->updateOverallProcessingStatus()`

2. **When a reviewer returns for resubmission** - `TransactionReviewerController::returnForResubmission()`
   - Calculates processing metrics
   - Calls `$transaction->updateOverallProcessingStatus()`

3. **When creating a transaction** - `TrasactionService::createTransaction()`
   - Initializes overall_processing_status to 'on_time'
   - Sets all counters to 0

4. **When creating reviewers** - `TrasactionService::createInitialReviewer()` and `createNextReviewer()`
   - Calculates expected_processing_minutes from workflow config
   - Sets it on the reviewer record

## Processing Status Logic

### Status Determination for Reviewers

```
if actual_time <= expected_time:
    status = 'on_time'
elif actual_time <= beyond_processing_threshold:
    status = 'beyond_processing'
else:
    status = 'overdue'
```

### Status Aggregation for Transactions

```
if any_reviewer_overdue:
    overall_status = 'overdue'
elif any_reviewer_beyond_processing:
    overall_status = 'beyond_processing'
else:
    overall_status = 'on_time'
```

## Configuration

Processing thresholds are configured per workflow:

```php
// In Workflow model
$workflow->beyond_processing_threshold; // Default: 60 minutes
```

Expected processing time is configured per step in workflow_config:

```json
{
  "steps": [
    {
      "process_time_value": 3,
      "process_time_unit": "days"
    }
  ]
}
```

## Best Practices

1. **Don't manually set processing_time_status** - Let the system calculate it
2. **Always call updateOverallProcessingStatus()** after modifying reviewer processing data
3. **Use scopes for filtering** instead of raw where clauses
4. **Check processing status** before allowing certain actions
5. **Display status badges** consistently across the UI
6. **Monitor overdue transactions** regularly for intervention

## Troubleshooting

### Status not updating?
- Ensure `updateOverallProcessingStatus()` is called after reviewer changes
- Check that reviewers have actual_processing_minutes set
- Verify workflow threshold configuration

### Processing time incorrect?
- Verify started_processing_at is set when reviewer begins work
- Check that action_taken_at is set when action is taken
- Ensure time units in workflow config are correct (days, hours, minutes)

### Pause/resume not working?
- Verify pause_history is being tracked
- Check that is_processing_paused flag is toggled correctly
- Ensure pauseProcessing() and resumeProcessing() are called at right times

## Related Files

- Migration: `database/migrations/2025_12_15_093021_create_transactions_table.php`
- Transaction Model: `app/Models/Transaction.php`
- TransactionReviewer Model: `app/Models/TransactionReviewer.php`
- Transaction Service: `app/Services/Transaction/TrasactionService.php`
- Reviewer Controller: `app/Http/Controllers/Transaction/TransactionReviewerController.php`

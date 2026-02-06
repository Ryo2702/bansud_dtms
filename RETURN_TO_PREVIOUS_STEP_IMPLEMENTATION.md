# Return to Previous Step Implementation

## Overview
Implemented a comprehensive "Return to Previous Step" feature that allows reviewers to send transactions back to the previous reviewer for further action or correction, with automatic process time pause/resume functionality.

## Features Implemented

### 1. Return to Previous Step Action
- **Location**: Review page ([review.blade.php](resources/views/transactions/reviews/review.blade.php))
- **Functionality**: 
  - Only available if not at the first step (current_workflow_step > 1)
  - Requires return reason and category
  - Categories include: missing_information, requires_clarification, incorrect_documents, needs_correction, additional_review_needed, other

### 2. Process Time Management
- **Automatic Pause**: When a reviewer returns a transaction to the previous step, their processing timer automatically pauses
- **Automatic Resume**: When the transaction is returned and the reviewer marks it as "received", their processing timer resumes
- **Preserved State**: All pause history, processing time, and counts are preserved throughout the return cycle

### 3. Controller Implementation
**New Method**: `returnToPreviousStep()` in [TransactionReviewerController.php](app/Http/Controllers/Transaction/TransactionReviewerController.php)

**Workflow**:
1. Validates that the reviewer can return the transaction (authorized, pending status, received)
2. Pauses the current reviewer's processing timer
3. Updates current reviewer status to "returned"
4. Finds the previous reviewer who processed this transaction
5. Creates a new TransactionReviewer record for the previous reviewer with "pending" status
6. Links the reviewers together (returned_to_reviewer_id and previous_reviewer_id)
7. Updates transaction department to previous department
8. Logs the return action
9. Sends notifications to the previous reviewer and creator

**Return Flow Integration**:
- Modified `approve()` method to detect when a returned transaction is approved
- Automatically creates a new reviewer record for the waiting reviewer
- Restores process timer state (paused, ready to resume on receive)
- Transaction flows back to the reviewer who originally returned it

**Resume on Receive**:
- Modified `receive()` method to detect paused reviewers
- Automatically calls `resumeProcessing()` when a returned transaction is received
- Process timer continues from where it was paused

### 4. Database Fields Used
Utilizes existing fields in `transaction_reviewers` table:
- `status` = 'returned' (new status)
- `return_reason` - Explanation for the return
- `return_type` = 'return_to_previous'
- `return_source` = 'from_next_step' or 'from_previous_step'
- `returned_to_reviewer_id` - Links to the new reviewer record created for return
- `previous_reviewer_id` - Links back to the reviewer who returned it
- `is_processing_paused` - Tracks if timer is paused
- `processing_paused_at` - When timer was paused
- `processing_resumed_at` - When timer was resumed
- `total_paused_minutes` - Accumulated pause time
- `pause_count` - Number of times paused
- `pause_history` - JSON array of pause events

### 5. UI Updates

#### Review Page
- Added "Return to Previous Step" section with yellow/warning styling
- Includes return reason category dropdown
- Textarea for detailed return reason
- Confirmation dialog on submit

#### Review Tables
- Updated status badge to show "Returned to Previous" with purple styling
- Tooltip shows which department it was returned to
- Status includes left-arrow icon for clarity

#### Transaction List
- Existing returned transaction handling covers this case
- Shows "Returned" status with red styling
- Transaction rows highlighted with red border for returned items

### 6. Notifications
**New Helper Method**: `notifyTransactionReturned()` in [NotificationHelper.php](app/Helpers/NotificationHelper.php)

**Notifications Sent**:
1. **To Previous Reviewer**: "Transaction Returned to You" with return reason
2. **To Creator**: "Transaction Update: Returned to Previous Step" with details of both reviewers
3. **Email notifications** sent to both parties

### 7. Route
**New Route**: `POST /transactions/reviews/{reviewer}/return-previous`
- Name: `transactions.reviews.return-previous`
- Controller: `TransactionReviewerController@returnToPreviousStep`

## Usage Example

### Scenario: Department C returns to Department B

1. **Dept C Reviewer** reviews transaction
   - Sees "Return to Previous Step" button
   - Clicks button, enters reason: "Missing information from previous step"
   - Submits return

2. **System Actions**:
   - Dept C's process timer **pauses** at current time
   - Dept C reviewer status = "returned"
   - Creates new pending review for Dept B
   - Transaction department_id changes to Dept B
   - Notifications sent to Dept B and creator

3. **Dept B Reviewer**:
   - Receives notification: "Transaction Returned to You"
   - Sees transaction in "Pending Reviews" tab
   - Must mark as "Received" before reviewing
   - Reviews and approves/processes

4. **Return to Dept C**:
   - System creates new pending review for Dept C
   - Process timer state restored (paused)
   - Dept C marks as "Received"
   - Process timer **resumes** automatically
   - Dept C can now complete their review

## Process Timer Details

### Pause Behavior
```php
// When returning to previous step
$reviewer->pauseProcessing();
// Sets:
// - is_processing_paused = true
// - processing_paused_at = now()
// - pause_count++
// - Adds entry to pause_history array
```

### Resume Behavior
```php
// When receiving returned transaction
if ($reviewer->is_processing_paused) {
    $reviewer->resumeProcessing();
}
// Sets:
// - is_processing_paused = false
// - processing_resumed_at = now()
// - total_paused_minutes += (now - processing_paused_at)
// - Updates pause_history with resume time and duration
```

### Effective Processing Time
The model includes `getEffectiveProcessingMinutes()` method:
```php
return max(0, $actual_processing_minutes - $total_paused_minutes);
```
This ensures paused time is excluded from performance metrics.

## Key Design Decisions

1. **Individual Resubmission**: Each return to previous step is treated as an individual resubmission flow, not affecting the overall iteration_number
2. **Status Preservation**: The returning reviewer maintains "returned" status while waiting for the transaction to come back
3. **Timer Continuity**: Process timer preserves state across the return cycle, providing accurate performance metrics
4. **Notification Strategy**: Both the previous reviewer and creator are notified of returns
5. **No Step Decrement**: Transaction stays at the current step number; only the department_id changes

## Testing Recommendations

1. **Basic Return Flow**:
   - Create transaction through multiple steps
   - Return from step 3 to step 2
   - Verify step 2 reviewer receives notification
   - Verify step 3 timer is paused

2. **Resume Flow**:
   - Complete the returned transaction at step 2
   - Verify it returns to step 3
   - Verify step 3 reviewer gets new pending review
   - Mark as received and verify timer resumes

3. **Process Time Accuracy**:
   - Check that effective_processing_minutes excludes paused time
   - Verify pause_history records are accurate
   - Confirm total_paused_minutes calculation

4. **Edge Cases**:
   - Attempt return at first step (should be blocked)
   - Return transaction multiple times in sequence
   - Cancel transaction during return flow
   - Check permissions (only assigned reviewer can return)

## Files Modified

1. `/resources/views/transactions/reviews/review.blade.php` - Added return to previous step UI
2. `/app/Http/Controllers/Transaction/TransactionReviewerController.php` - Added returnToPreviousStep(), modified approve() and receive()
3. `/routes/auth.php` - Added return-previous route
4. `/resources/views/transactions/reviews/partials/_review_status.blade.php` - Added "returned" status display
5. `/app/Helpers/NotificationHelper.php` - Added notifyTransactionReturned() method

## Database Schema Notes

All necessary fields already exist in the `transaction_reviewers` table. No migration required.

## Future Enhancements

1. **Return to Specific Step**: Allow returning to any previous step, not just the immediate previous
2. **Return with Documents**: Attach corrected documents when returning
3. **Return Metrics**: Dashboard showing most common return reasons by department
4. **Auto-Resume Reminders**: Send reminders if returned transaction sits too long
5. **Batch Returns**: Return multiple transactions at once with same reason

---

**Implementation Date**: February 5, 2026  
**Version**: 1.0  
**Status**: ✅ Complete

# Daily Hour Limit Implementation

## Overview
The daily hour limit feature tracks and enforces a **9-hour (540 minutes) daily limit** on transaction processing time. The limit starts tracking from when a user logs into the system and prevents creating transactions that would exceed the daily allowance.

## Implementation Date
February 14, 2026

## How It Works

### 1. Login Session Tracking
When a user logs in:
- The system records the login timestamp in the session
- Session key format: `daily_session_start_{user_id}_{date}`
- The session persists throughout the day
- Each new login on the same day preserves the original session start time

### 2. Accumulated Time Calculation
The system calculates total processing time by:
- Querying all transactions created by the user today
- Summing the `expected_processing_time` from each transaction's workflow
- Tracking the running total in minutes

### 3. Limit Enforcement
Before creating a new transaction:
- **First transaction of the day:** Always allowed, regardless of size (supports multi-day workflows)
- **Subsequent transactions:** Checks if accumulated + new transaction time ≤ 540 minutes
- Frontend shows real-time progress bar and remaining time
- Submit button is disabled if limit would be exceeded
- Clear error message explains why the transaction is blocked

### 4. Multi-Day Workflow Support
Workflows exceeding 9 hours (like 97 hours) are considered multi-day workflows:
- They can be created as the first transaction of the day
- They represent legitimate business processes spanning multiple days
- The daily limit focuses on preventing cumulative same-day transaction overload

## Key Features

### ✓ Real-Time Tracking
- Live progress bar showing used/remaining time
- Updates dynamically when selecting different workflows
- Color-coded indicators (blue → orange → red as limit approaches)

### ✓ Flexible Control
- Can be enabled/disabled via Admin Time Control settings
- When disabled, unlimited transactions are allowed
- Setting persists for 30 days when disabled

### ✓ Clear User Feedback
- Session start time displayed
- Current usage shown in hours and minutes
- Remaining time prominently displayed
- Detailed error message when limit exceeded

### ✓ Accurate Validation
- Server-side validation in `TransactionRequest`
- Prevents form submission if limit exceeded
- Consistent between frontend and backend

## Technical Components

### Files Created/Modified

#### 1. Service Layer
**`app/Services/DailyHourLimitService.php`** (NEW)
- `getAccumulatedMinutesToday()` - Calculates total time used today
- `getRemainingMinutes()` - Returns available time
- `canCreateTransaction()` - Validates if transaction can be created
- `formatMinutes()` - Formats minutes to human-readable format
- `getSessionStartTime()` - Retrieves login timestamp

#### 2. Authentication
**`app/Http/Controllers/Auth/LoginController.php`** (MODIFIED)
- Added session tracking on successful login
- Stores daily session start time
- Preserves session across page refreshes

#### 3. Validation
**`app/Http/Requests/Transaction/TransactionRequest.php`** (MODIFIED)
- Added `validateDailyHourLimit()` method
- Checks limit before transaction creation
- Provides detailed error messages

#### 4. Controller
**`app/Http/Controllers/Transaction/TransactionController.php`** (MODIFIED)
- Passes `dailyLimitInfo` to create view
- Includes accumulated, remaining, and max minutes
- Sends session start time to frontend

#### 5. Frontend
**`resources/views/transactions/create.blade.php`** (MODIFIED)
- Added daily limit progress display
- Real-time validation in JavaScript
- Dynamic progress bar with color coding
- Enhanced warning messages

## Usage Flow

### Step 1: User Login
```
User logs in at 8:00 AM
→ Session start time recorded: 2026-02-14 08:00:00
→ Daily limit timer begins
```

### Step 2: View Create Transaction Page
```
Page loads with:
- Used Today: 0h 0m
- Remaining: 9h 0m
- Session started: 08:00 AM
```

### Step 3: Select Workflow
```
User selects workflow with 2h processing time
→ Frontend calculates: 0h + 2h = 2h
→ Progress bar updates to 22% (2h / 9h)
→ Remaining: 7h 0m
→ Submit button: ENABLED ✓
```

### Step 4: Create Transactions Throughout Day
```
Transaction 1: 2h (Total: 2h) → ✓ Allowed
Transaction 2: 3h (Total: 5h) → ✓ Allowed
Transaction 3: 2h 30m (Total: 7h 30m) → ✓ Allowed
Transaction 4: 1h 30m (Total: 9h) → ✓ Allowed
Transaction 5: 1h (Total: 10h) → ✗ BLOCKED
```

### Special Case: Large Multi-Day Workflows
```
First transaction: 97h (multi-day) → ✓ ALLOWED
Explanation: This is the first transaction of the day.
Multi-day workflows (>9h) are legitimate business processes.
```

### Step 5: Limit Reached
```
Error displayed:
"Daily hour limit exceeded. You have already used 9h today,
and this would total 10h. The daily limit is 9h."

Submit button: DISABLED ✗
```

## Configuration

### Enable/Disable Hour Limit
Admin can toggle via: **Admin → Time Control → Daily Hour Limit Control**

When disabled:
```php
cache()->put('disable_hour_limit', true, now()->addDays(30));
```

When enabled:
```php
cache()->forget('disable_hour_limit');
```

### Modify Daily Limit
Edit constants in `app/Services/DailyHourLimitService.php`:
```php
const MAX_DAILY_HOURS = 9;      // Change to desired hours
const MAX_DAILY_MINUTES = 540;  // Change to hours * 60
```

## API Reference

### `DailyHourLimitService::getAccumulatedMinutesToday(User $user)`
Returns total minutes of processing time used today by the user.

**Returns:** `float` - Minutes accumulated

**Example:**
```php
$accumulated = DailyHourLimitService::getAccumulatedMinutesToday($user);
// Returns: 120.0 (2 hours)
```

### `DailyHourLimitService::getRemainingMinutes(User $user)`
Returns remaining available minutes for today.

**Returns:** `float` - Minutes remaining

**Example:**
```php
$remaining = DailyHourLimitService::getRemainingMinutes($user);
// Returns: 420.0 (7 hours)
```

### `DailyHourLimitService::canCreateTransaction(User $user, float $processingMinutes)`
Checks if a transaction can be created without exceeding the limit.

**Returns:** `array` with keys:
- `allowed` (bool) - Whether transaction is allowed
- `remaining` (float) - Minutes remaining
- `accumulated` (float) - Current minutes used
- `total_after` (float) - Total if transaction created
- `message` (string) - Human-readable message

**Example:**
```php
$check = DailyHourLimitService::canCreateTransaction($user, 120);
if ($check['allowed']) {
    // Create transaction
} else {
    // Show error: $check['message']
}
```

### `DailyHourLimitService::formatMinutes(float $minutes)`
Formats minutes into human-readable format.

**Returns:** `string` - Formatted time

**Examples:**
```php
formatMinutes(0)    → "0m"
formatMinutes(30)   → "30m"
formatMinutes(90)   → "1h 30m"
formatMinutes(540)  → "9h"
```

## Testing

### Run Unit Tests
```bash
php tests/test_daily_hour_limit.php
```

### Run Integration Tests
```bash
php tests/test_daily_hour_limit_integration.php
```

### Manual Testing Checklist
- [ ] Login creates session timestamp
- [ ] Create transaction updates accumulated time
- [ ] Progress bar reflects current usage
- [ ] Submit button disabled when limit exceeded
- [ ] Error message displays correctly
- [ ] Can enable/disable via Time Control
- [ ] When disabled, all transactions allowed
- [ ] Session persists across page refreshes
- [ ] Limit resets at midnight (new day)

## Edge Cases Handled

### ✓ Exactly at Limit
- Transaction totaling exactly 9h is **allowed**
- Transaction exceeding by 1 minute is **blocked**

### ✓ Multiple Logins Same Day
- First login sets session start time
- Subsequent logins preserve original time
- Accumulated time continues from morning total

### ✓ Feature Disabled
- All validations skipped
- Infinite remaining time returned
- No limits enforced

### ✓ Zero Processing Time Workflows
- Handled gracefully
- Doesn't affect accumulated total
- Always allowed

### ✓ Large Workflows
- Workflows exceeding 9h blocked immediately
- Clear message shown before selection
- Prevents wasted user time

## Database Impact
**No database schema changes required.**

The feature uses:
- Existing `transactions.created_by` field
- Existing `transactions.created_at` timestamp
- Existing `workflows.expected_processing_time` field
- Session storage for daily tracking
- Cache for enable/disable setting

## Performance Considerations

### Optimized Queries
```php
// Efficient: Single query per check
Transaction::where('created_by', $userId)
    ->whereDate('created_at', today())
    ->get();
```

### Caching
- Enable/disable setting cached for 30 days
- Session data stored in PHP session (fast access)
- No database hit for repeated checks on same page

### Frontend
- JavaScript calculations prevent unnecessary server requests
- Real-time feedback without AJAX calls
- Minimal DOM updates

## Troubleshooting

### Issue: Limit not enforcing
**Solution:** Check if hour limit is disabled in Time Control

### Issue: Session time not showing
**Solution:** Ensure user has logged in today (not carried from yesterday)

### Issue: Accumulated time incorrect
**Solution:** Verify transactions have valid workflow with `expected_processing_time`

### Issue: Frontend shows different value than backend
**Solution:** Refresh page to sync `dailyLimitInfo` from server

## Future Enhancements

### Potential Improvements
1. **Grace Period:** Allow 5-10 minutes buffer before hard limit
2. **Notifications:** Warn user at 75%, 90%, 95% usage
3. **Reports:** Daily usage reports for department heads
4. **Adjustable Limits:** Per-user or per-role limits
5. **Rollover:** Allow unused time to roll over (within limits)
6. **Analytics:** Track limit-hit frequency for capacity planning

## Related Documentation
- [TIME_CONTROL_INTEGRATION.md](TIME_CONTROL_INTEGRATION.md)
- [PROCESSING_TIME_TRACKING.md](PROCESSING_TIME_TRACKING.md)
- [OFFICE_DAYS_CONFIGURATION.md](OFFICE_DAYS_CONFIGURATION.md)

## Support
For issues or questions, refer to the test files:
- `tests/test_daily_hour_limit.php` - Unit tests
- `tests/test_daily_hour_limit_integration.php` - Integration tests

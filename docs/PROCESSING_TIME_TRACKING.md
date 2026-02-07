# Processing Time Tracking System

## Overview

This system tracks the actual time reviewers spend processing transactions, excluding time spent waiting for resubmissions or returns.

## Key Principles

### 1. Never Reset Original Start Time
- `original_started_processing_at` is set ONCE when the reviewer first starts processing
- This field is NEVER changed, even if the transaction is returned and resubmitted
- It represents the absolute first time this reviewer touched the transaction

### 2. Accumulate Work Time
- `accumulated_processing_minutes` tracks all actual work done
- When a reviewer takes action (approve/reject), their session time is added to accumulated time
- This value persists across returns and resubmissions

### 3. Pause During Returns
- When a transaction is returned for resubmission, processing time is PAUSED
- Time spent waiting for corrections does NOT count toward processing time
- `total_paused_minutes` tracks all pause duration

### 4. Resume Properly
- When a transaction is resubmitted, processing resumes from the accumulated time
- `started_processing_at` is reset to track the new session
- But `accumulated_processing_minutes` continues from where it left off

## Implementation Flow

### Scenario: Transaction Returned and Resubmitted

#### Step 1: Initial Processing
```php
// Reviewer receives transaction
$reviewerActionService->markAsReceived($reviewer, $user);

// System automatically starts processing timer:
// - original_started_processing_at = 2026-02-07 10:00:00
// - started_processing_at = 2026-02-07 10:00:00
// - accumulated_processing_minutes = 0
```

#### Step 2: Reviewer Works (30 minutes)
```php
// Reviewer is actively working on the transaction
// Time: 10:30:00 (30 minutes elapsed)
// - started_processing_at = 2026-02-07 10:00:00 (unchanged)
// - accumulated_processing_minutes = 0 (not updated yet)
```

#### Step 3: Reviewer Rejects/Returns (at 30 minutes)
```php
// Reviewer returns transaction for corrections
$processingTimeService->recordActionTaken($reviewer, 'reject');
$processingTimeService->pauseProcessing($reviewer, 'returned_for_resubmission');

// Result:
// - original_started_processing_at = 2026-02-07 10:00:00 (NEVER CHANGES)
// - started_processing_at = 2026-02-07 10:00:00
// - action_taken_at = 2026-02-07 10:30:00
// - accumulated_processing_minutes = 30 (session time added)
// - actual_processing_minutes = 30
// - processing_time_status = 'on_time' (if expected was >= 30)
// - is_processing_paused = true
// - processing_paused_at = 2026-02-07 10:30:00
```

#### Step 4: Waiting Period (2 hours)
```php
// Originator makes corrections
// Time: 12:30:00 (2 hours of waiting)
// - accumulated_processing_minutes = 30 (NOT counting wait time)
// - is_processing_paused = true
```

#### Step 5: Transaction Resubmitted
```php
// Transaction comes back to reviewer
$reviewerActionService->handleResubmission($reviewer);

// Result:
// - original_started_processing_at = 2026-02-07 10:00:00 (STILL original time)
// - started_processing_at = 2026-02-07 12:30:00 (NEW session start)
// - accumulated_processing_minutes = 30 (preserved from before)
// - total_paused_minutes = 120 (2 hours pause recorded)
// - is_processing_paused = false
// - processing_resumed_at = 2026-02-07 12:30:00
```

#### Step 6: Reviewer Works Again (15 minutes)
```php
// Reviewer reviews corrections and continues working
// Time: 12:45:00 (15 minutes elapsed in this session)
// Current processing time = 30 (accumulated) + 15 (current session) = 45 minutes effective
```

#### Step 7: Reviewer Approves (at 45 minutes total work)
```php
// Reviewer approves the transaction
$processingTimeService->recordActionTaken($reviewer, 'approve');

// Result:
// - original_started_processing_at = 2026-02-07 10:00:00 (NEVER CHANGED)
// - started_processing_at = 2026-02-07 12:30:00
// - action_taken_at = 2026-02-07 12:45:00
// - accumulated_processing_minutes = 30 + 15 = 45
// - total_paused_minutes = 120
// - actual_processing_minutes = 45 (effective work time, excluding pauses)
// - processing_time_status = 'on_time' or 'overdue' (based on expected time)
```

## Key Fields Explained

### `original_started_processing_at`
- **Type:** timestamp
- **Purpose:** Records the FIRST time reviewer started processing
- **Rules:** Set once, NEVER changed
- **Use Case:** Track total elapsed time from first touch

### `started_processing_at`
- **Type:** timestamp
- **Purpose:** Tracks current session start time
- **Rules:** Reset when resuming after pause
- **Use Case:** Calculate current session duration

### `accumulated_processing_minutes`
- **Type:** integer
- **Purpose:** Sum of ALL work sessions
- **Rules:** Increases each time action is taken or processing is paused
- **Use Case:** Track total work time across all sessions

### `total_paused_minutes`
- **Type:** integer
- **Purpose:** Total time spent in paused state
- **Rules:** Increases when resuming from pause
- **Use Case:** Exclude wait time from processing metrics

### `actual_processing_minutes`
- **Type:** integer
- **Purpose:** Final effective processing time
- **Calculation:** `accumulated_processing_minutes - total_paused_minutes`
- **Use Case:** Performance metrics and reporting

## Service Usage

### ProcessingTimeService

```php
use App\Services\ProcessingTimeService;

// Inject the service
public function __construct(ProcessingTimeService $processingTimeService)
{
    $this->processingTimeService = $processingTimeService;
}

// Start processing (when reviewer receives transaction)
$this->processingTimeService->startProcessing($reviewer);

// Record action taken (approve/reject)
$this->processingTimeService->recordActionTaken($reviewer, 'approve');

// Pause processing (when returning transaction)
$this->processingTimeService->pauseProcessing($reviewer, 'returned_for_resubmission');

// Resume processing (when transaction resubmitted)
$this->processingTimeService->resumeProcessing($reviewer);

// Get effective processing time
$effectiveMinutes = $this->processingTimeService->getEffectiveProcessingMinutes($reviewer);

// Update transaction's overall processing metrics
$this->processingTimeService->updateTransactionProcessingTime($transaction);
```

### ReviewerActionService

```php
use App\Services\Transaction\ReviewerActionService;

// Inject the service
public function __construct(ReviewerActionService $reviewerActionService)
{
    $this->reviewerActionService = $reviewerActionService;
}

// Mark as received (automatically starts processing)
$this->reviewerActionService->markAsReceived($reviewer, $user);

// Mark as not received
$this->reviewerActionService->markAsNotReceived($reviewer, $user, $reason);

// Handle resubmission (automatically resumes processing)
$this->reviewerActionService->handleResubmission($reviewer);

// Skip reviewer
$this->reviewerActionService->skipReviewer($reviewer, $user, $skipCategory, $reason);

// Return to skipped step
$this->reviewerActionService->returnToSkippedStep($skippedReviewer, $user, $returnSource, $reason);

// Get processing time details
$details = $this->reviewerActionService->getProcessingTimeDetails($reviewer);
```

## Database Migration Fields

The migration includes all necessary fields:

```php
// Original start time (never reset)
$table->timestamp('original_started_processing_at')->nullable();

// Accumulated work time
$table->integer('accumulated_processing_minutes')->default(0);

// Track if this step has been returned
$table->boolean('has_been_returned')->default(false);

// Current session fields
$table->timestamp('started_processing_at')->nullable();
$table->timestamp('action_taken_at')->nullable();
$table->integer('actual_processing_minutes')->nullable();

// Pause tracking
$table->boolean('is_processing_paused')->default(false);
$table->timestamp('processing_paused_at')->nullable();
$table->timestamp('processing_resumed_at')->nullable();
$table->integer('total_paused_minutes')->default(0);
$table->integer('pause_count')->default(0);
$table->json('pause_history')->nullable();
```

## Testing the Implementation

### Test Case 1: Simple Approve (No Returns)
```php
// 1. Receive transaction (10:00)
// 2. Work for 30 minutes
// 3. Approve (10:30)
// Expected: actual_processing_minutes = 30
```

### Test Case 2: Return and Resubmit
```php
// 1. Receive transaction (10:00)
// 2. Work for 30 minutes
// 3. Return for corrections (10:30)
// 4. Wait 2 hours
// 5. Receive resubmission (12:30)
// 6. Work for 15 minutes
// 7. Approve (12:45)
// Expected: actual_processing_minutes = 45, total_paused_minutes = 120
```

### Test Case 3: Multiple Returns
```php
// 1. Receive (10:00)
// 2. Work 20 min, return (10:20)
// 3. Wait 1 hour
// 4. Receive (11:20)
// 5. Work 10 min, return (11:30)
// 6. Wait 30 min
// 7. Receive (12:00)
// 8. Work 15 min, approve (12:15)
// Expected: actual_processing_minutes = 45, total_paused_minutes = 90
```

## Performance Metrics

The system calculates:
- **Effective Processing Time:** Time actually spent working
- **Total Elapsed Time:** From first start to final action
- **Pause Duration:** Time spent waiting for resubmissions
- **Processing Status:** 'on_time' or 'overdue' based on expected time

## Benefits

1. **Accurate Metrics:** Track actual work time, not wait time
2. **Fair Performance Review:** Reviewers aren't penalized for others' delays
3. **Process Improvement:** Identify bottlenecks in the workflow
4. **Compliance:** Maintain audit trail of all processing activities
5. **Transparency:** Clear visibility into where time is spent

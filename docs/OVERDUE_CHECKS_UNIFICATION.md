# Overdue Checks Unification

## Issue Found

Two different methods were checking "overdue" status with **different logic**:

### 1. `isOverdue()` - Deadline-Based Check
**Location**: `TransactionReviewer::isOverdue()` (line 159)

```php
public function isOverdue(): bool
{
    if ($this->received_status !== 'received') {
        return false;
    }
    return $this->is_overdue || ($this->due_date && is_past($this->due_date));
}
```

**What it checks:**
- Deadline passed based on `due_date`
- OR `is_overdue` flag explicitly set

**Used in:**
- `_review_info.blade.php` (3 places) - Main review detail display
- `_review_row.blade.php` - Transaction list row styling
- `review.blade.php` - JavaScript variable
- `TransactionReviewerController::index()` - Filtering reviewers

### 2. `isProcessingTimeOverdue()` - Processing Time-Based Check
**Location**: `TransactionReviewer::isProcessingTimeOverdue()` (line 192)

```php
public function isProcessingTimeOverdue(): bool
{
    if ($this->received_status !== 'received') {
        return false;
    }
    if (!$this->started_processing_at) {
        return false;
    }
    
    if ($this->actual_processing_minutes) {
        $expectedMinutes = $this->expected_processing_minutes ?? 30;
        return $this->actual_processing_minutes > $expectedMinutes;
    }
    
    $currentMinutes = (int) $this->started_processing_at->diffInMinutes(system_now());
    $expectedMinutes = $this->expected_processing_minutes ?? 30;
    return $currentMinutes > $expectedMinutes;
}
```

**What it checks:**
- Processing time exceeded based on `expected_processing_minutes`
- Compares actual vs expected processing time
- Requires `started_processing_at` to be set

**Used in:**
- `_due_date.blade.php` (2 places) - Due date display

## Problem

**Different results possible:**
- A reviewer could be overdue on deadline but still within processing time
- A reviewer could exceed processing time but deadline hasn't passed yet
- This inconsistency causes confusing UI where the same "overdue" badge appears differently

## Solution: Unified Approach

The two concepts are actually **complementary**:
- **`isOverdue()`** = Deadline exceeded (what the user committed to)
- **`isProcessingTimeOverdue()`** = Processing SLA exceeded (internal metric)

**Recommendation:**
- Use `isOverdue()` for **deadline/commitment** checks (user-facing)
- Use `isProcessingTimeOverdue()` for **performance metrics** (internal reporting)
- Ensure consistent naming to avoid confusion

## Implementation

Replace `isProcessingTimeOverdue()` call in `_due_date.blade.php` with `isOverdue()` for consistency in UI display of deadline status.

Both methods already check `received_status !== 'received'` first, so the received check is consistent.

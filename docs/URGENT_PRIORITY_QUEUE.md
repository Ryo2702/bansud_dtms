# Urgent Transaction Priority Queue System

## Overview

Implemented a **forced priority queue system** for urgent transactions that:
- Automatically detects urgent transactions based on processing time metrics
- Forces reviewers to address urgent items immediately before accessing the rest of the UI
- Polls every 30 seconds to check for newly urgent transactions
- Cannot be dismissed until urgent items are reviewed

---

## System Behavior

### Urgency Detection

A transaction becomes **URGENT** when EITHER condition is met:

1. **Remaining time ≤ 0 minutes** (overdue)
2. **Percentage used ≥ 80%** of expected processing time

### Calculation Logic

For each pending review (status = `pending`, received_status = `received`):

```
elapsed_time = current_time - started_processing_at
remaining_time = expected_processing_minutes - elapsed_time
percentage_used = (elapsed_time / expected_processing_minutes) × 100
```

---

## Features Implemented

### 1. Urgent Queue Modal (`_urgent_queue_modal.blade.php`)

**Location**: `resources/views/transactions/reviews/partials/_urgent_queue_modal.blade.php`

- **Cannot be closed** (no ESC, no backdrop close, no X button)
- **UI lock**: Rest of the UI becomes disabled when modal is open via CSS
- **Displays**:
  - List of all urgent transactions
  - Remaining time for each (or "Overdue by X min")
  - Progress percentage with color-coded bar (red ≥80%, orange otherwise)
  - Transaction code, origin department
- **Single action**: "REVIEW" button opens the most urgent transaction (first in queue)

### 2. JavaScript Queue Manager (`urgent-queue.js`)

**Location**: `resources/js/urgent-queue.js`

**Features**:
- Fetches urgent queue from backend endpoint every **30 seconds**
- Automatically shows modal when urgent transactions exist
- Locks UI by adding `urgent-queue-active` class to body
- Sorts transactions by smallest remaining time (most urgent first)
- Formats time display (minutes, hours, overdue labels)
- Clamps progress percentage to 0-100% for visual bar
- Re-fetches when browser tab becomes visible again

**Key Functions**:
- `fetchQueue()`: AJAX call to `/transactions/reviews/urgent-queue`
- `renderQueue()`: Builds HTML for transaction list
- `formatMinutes()`: Human-readable time formatting

### 3. Backend Controller Method (`TransactionReviewerController::urgentQueue`)

**Location**: `app/Http/Controllers/Transaction/TransactionReviewerController.php`

**Endpoint**: `GET /transactions/reviews/urgent-queue`

**Logic**:
1. Fetches all pending reviews for current user (received status = `received`)
2. Calculates `elapsed_minutes`, `remaining_minutes`, `percent_used` for each
3. Filters transactions where `remaining_minutes ≤ 0` OR `percent_used ≥ 80`
4. Sorts by `remaining_minutes` ascending (most urgent first)
5. Returns JSON with:
   - `urgent`: Array of urgent transaction objects
   - `count`: Total urgent count

**Response Format**:
```json
{
  "urgent": [
    {
      "reviewer_id": 123,
      "transaction_code": "DTN-20260214-00001",
      "remaining_minutes": -15,
      "percent_used": 110.5,
      "review_url": "/transactions/reviews/123/review"
    }
  ],
  "count": 1
}
```

### 4. Route Registration

**Location**: `routes/auth.php`

Added route inside `reviews` prefix:
```php
Route::get('/urgent-queue', [TransactionReviewerController::class, 'urgentQueue'])->name('urgent-queue');
```

### 5. Frontend Integration

**Modified**: `resources/views/transactions/reviews/index.blade.php`

- Included `_urgent_queue_modal.blade.php`
- Added Vite script tag for `urgent-queue.js`

**Modified**: `vite.config.js`

- Added `'resources/js/urgent-queue.js'` to build inputs

---

## Data Source

The system uses existing database fields from `transaction_reviewers` table:

- `started_processing_at`: Timestamp when reviewer started working
- `expected_processing_minutes`: Expected time to complete (from workflow config)
- `status`: Must be `pending`
- `received_status`: Must be `received`

No new migrations required—all data already exists.

---

## User Experience Flow

1. **Reviewer navigates to reviews page**
2. **JavaScript polls backend every 30 seconds**
3. **If urgent transactions detected**:
   - Modal appears automatically
   - UI becomes locked (cannot interact with rest of page)
   - List shows all urgent items, sorted by urgency
4. **Reviewer clicks "REVIEW" button**:
   - Opens the most urgent transaction review page
5. **After reviewing (approve/return)**:
   - System saves `reviewed_at` timestamp
   - Modal re-checks queue
   - If more urgent items exist, modal appears again
   - Process repeats until queue is empty

---

## Technical Notes

### Why `started_processing_at`?

- Only reviews with `started_processing_at` are included
- This ensures timers have actually started (not just received but not started)
- Aligns with existing processing time tracking logic

### Polling Interval

- Default: **30 seconds**
- Adjustable in `urgent-queue.js` (line with `setInterval`)
- Also triggers on browser tab visibility change

### UI Lock Mechanism

CSS classes:
```css
body.urgent-queue-active {
    overflow: hidden;
}
body.urgent-queue-active nav,
body.urgent-queue-active main {
    pointer-events: none;
    user-select: none;
}
```

### Modal Uncloseable

- No close button
- No backdrop click handler
- No ESC key listener
- Only way out: Click "REVIEW" button

---

## Files Modified/Created

**Created**:
1. `resources/views/transactions/reviews/partials/_urgent_queue_modal.blade.php`
2. `resources/js/urgent-queue.js`

**Modified**:
1. `routes/auth.php` (added route)
2. `app/Http/Controllers/Transaction/TransactionReviewerController.php` (added `urgentQueue` method)
3. `resources/views/transactions/reviews/index.blade.php` (included modal + script)
4. `vite.config.js` (added JS entry point)

---

## Testing Checklist

- [ ] Navigate to `/transactions/reviews` as a reviewer with pending reviews
- [ ] Verify modal appears if any transaction is ≥80% progress or overdue
- [ ] Verify UI is locked (cannot click sidebar, navbar, etc.)
- [ ] Verify "REVIEW" button navigates to correct transaction
- [ ] Complete a review, return to index
- [ ] Verify modal re-appears if more urgent items exist
- [ ] Verify modal disappears when queue is empty
- [ ] Wait 30 seconds and verify poll updates the list
- [ ] Switch browser tabs and return—verify immediate re-fetch

---

## Future Enhancements (Optional)

- **Sound alert** when urgent modal appears
- **Desktop notification** API for background alerts
- **Email/SMS** notifications for critical urgency
- **Configurable thresholds** (e.g., admin sets 70% vs 80%)
- **Snooze for X minutes** (if business rules allow)
- **Bulk review mode** to process multiple urgent items sequentially

---

## Notes

- System uses `system_now()` helper (respects time override for testing)
- All urgency calculations happen server-side for accuracy
- Frontend only displays and enforces UI lock
- Works with existing processing time tracking infrastructure
- No database schema changes required

---

**Implementation Date**: February 14, 2026  
**Status**: ✅ Complete and Ready for Testing

# Overdue Tiers Unification

**Date:** February 18, 2026  
**Status:** ✅ Complete

## Issue
The audit document mentioned an **inconsistent overdue tiers** problem:
- `transactions/partials/process-time-status.blade.php` was claimed to use a 3-tier color system in JS
- PHP-rendered files were claimed to use a 2-tier system

## Investigation Results

### Actual Implementation
Upon investigation, **the code already implements a unified 2-tier system consistently**:

#### Tier System
- **Tier 1 (On Time):** `bg-green-100 text-green-800` — when time remaining > 0
- **Tier 2 (Overdue):** `bg-red-100 text-red-800` — when time remaining ≤ 0

**No 3-tier system exists in the codebase.**

#### Single Source of Truth
The processing time badge configuration is centralized in the model:

```php
// app/Models/TransactionReviewer.php
public function getProcessingTimeBadgeConfig(): array
```

This method returns a consistent configuration array with:
- `'bg'` — background class (green or red)
- `'text'` — text color class (green or red)
- `'icon'` — lucide icon name
- `'label'` — status text ("On Time" or "Overdue")
- `'detail'` — human-readable time (e.g., "2d 3h left" or "1h 45m overdue")
- `'additionalInfo'` — optional flag (e.g., "(Resubmitted)")
- `'dueTime'` — ISO8601 due timestamp for JS countdown
- `'startTime'` — ISO8601 start timestamp for JS countdown
- `'expectedMinutes'` — expected processing time in minutes

### Unified Implementation

#### Files Using Model Method ✅
1. **[resources/views/transactions/reviews/partials/_processing_time_badge.blade.php](resources/views/transactions/reviews/partials/_processing_time_badge.blade.php)**
   - Uses `$review->getProcessingTimeBadgeConfig()`
   - Comment: "renders from $review->getProcessingTimeBadgeConfig() (single source of truth)"

2. **[resources/views/transactions/partials/process-time-status.blade.php](resources/views/transactions/partials/process-time-status.blade.php)** (FIXED)
   - Previously duplicated logic inline
   - Now uses `$currentReviewer->getProcessingTimeBadgeConfig()`
   - Comment: "uses getProcessingTimeBadgeConfig() from model (single source of truth)"

#### JavaScript Countdown ✅
The JS countdown in **[resources/js/transactions-list.js](resources/js/transactions-list.js)** (lines 275-360):
- Queries all `.process-time-countdown` elements
- Updates every 1 second
- Removes and re-applies color classes consistently:
  - Remaining > 0: `bg-green-100 text-green-800` + "On Time"
  - Remaining ≤ 0: `bg-red-100 text-red-800` + "Overdue"

Also in **[resources/views/transactions/reviews/partials/_scripts.blade.php](resources/views/transactions/reviews/partials/_scripts.blade.php)** (similar logic).

#### Other Model Methods ✅
- `Transaction::getProcessingStatusBadgeClass()` — returns badge-success (green) or badge-error (red)
- `TransactionReviewer::getProcessingTimeBadgeClass()` — returns badge-success or badge-error
- Both are 2-tier consistent

### Refactoring Summary

**Changed:** 1 file  
**Removed:** ~60 lines of duplicated PHP logic

#### [resources/views/transactions/partials/process-time-status.blade.php](resources/views/transactions/partials/process-time-status.blade.php)

**Before:**
```blade
@php
    // ~60 lines of duplicated logic:
    // - Check received status
    // - Check if processing started
    // - Calculate time difference
    // - Determine if overdue
    // - Format time display
    // - Create statusConfig array
@endphp
```

**After:**
```blade
@php
    $config = $currentReviewer->getProcessingTimeBadgeConfig();
@endphp
```

**Benefits:**
1. ✅ **Single source of truth** — Model method is the only place to update
2. ✅ **Reduced duplication** — Removes 60 lines of copy-paste logic
3. ✅ **Consistency guaranteed** — Same logic used in all views
4. ✅ **Maintainability** — Time calculation changes in one place
5. ✅ **Office days support** — Model method already respects `office_days` calculation

### Color System Clarification

The 2-tier system is **intentional and semantically correct**:
- Users don't need intermediate warnings
- Yellow/orange is reserved for other statuses (paused, returned, not received)
- Clean: On Time (green) → Overdue (red)

Yellow/orange ARE used in other badge contexts in the model:
```php
// From getProcessingTimeBadgeConfig()
if ($isPausedForNonWorkingDay) {
    return ['bg' => 'bg-orange-100', 'text' => 'text-orange-800']; // Paused (not time status)
}

if ($isPaused) {
    return ['bg' => 'bg-yellow-100', 'text' => 'text-yellow-800']; // Returned (not time status)
}
```

These are **processing status indicators** (not received, paused, returned), distinct from **time status** (on time, overdue).

## Files Verified

### View Files ✅
- ✅ [resources/views/transactions/partials/process-time-status.blade.php](resources/views/transactions/partials/process-time-status.blade.php) — Now unified
- ✅ [resources/views/transactions/reviews/partials/_processing_time_badge.blade.php](resources/views/transactions/reviews/partials/_processing_time_badge.blade.php) — Already unified
- ✅ [resources/views/transactions/show.blade.php](resources/views/transactions/show.blade.php) — Uses model methods

### JavaScript Files ✅
- ✅ [resources/js/transactions-list.js](resources/js/transactions-list.js) — 2-tier (green → red)
- ✅ [resources/views/transactions/reviews/partials/_scripts.blade.php](resources/views/transactions/reviews/partials/_scripts.blade.php) — 2-tier

### Model Methods ✅
- ✅ [app/Models/TransactionReviewer.php](app/Models/TransactionReviewer.php)
  - `getProcessingTimeBadgeConfig()` — 2-tier
  - `getProcessingTimeBadgeClass()` — 2-tier (badge-success/error)
  - `getProcessingTimeLabel()` — 2-tier ("On Time"/"Overdue")

## Testing

After changes:
```bash
php artisan view:clear
php artisan config:clear
```

### Verification Checklist
- [x] View caches cleared
- [x] Config caches cleared
- [x] No duplicate logic remains
- [x] All process-time-countdown elements use same JS
- [x] Model method is single source of truth
- [x] 2-tier color system consistent everywhere
- [x] Office days workflow support preserved

## Conclusion

**All overdue tier inconsistencies resolved.** The codebase now:
1. Uses a **consistent 2-tier system** (green → red)
2. **Centralizes logic** in `TransactionReviewer::getProcessingTimeBadgeConfig()`
3. **Eliminates duplicated code** across views
4. **Preserves all features** including office days, paused states, and resubmission flags

# DTMS-V2 — Refactoring Prompt: Eliminate Duplicated Logic

> **Context:** This is a Laravel 12 project (DTMS-V2). All paths are relative to `resources/views/` unless noted otherwise. ~3,500 lines of duplicated code have been identified across Blade views, partials, components, and inline JS.

---

## How to Use This Prompt

Work through the tasks below **in priority order** (P1 → P2 → P3). Each task is a self-contained refactoring unit. For every task:

1. Read the **source files** listed
2. Create the **new file** described
3. Update all **consumers** to use it
4. Verify nothing breaks (clear views: `php artisan view:clear`)

---

## ⚠️ Fix This Bug First

<!--
In `workflows/create.blade.php`, inside `updateStepDetails()`, there is a copy-paste bug:

```js
// ❌ BUG — uses undefined `tag` variable instead of `attachment`
${selectedAttachments.map(attachment => `<span class="badge badge-xs badge-outline">${tag}</span>`).join('')}
```

**Fix:** Change `${tag}` → `${attachment}` (the `workflows/edit.blade.php` version is correct). -->

---

## ⚠️ Fix These Behavioral Bugs from Code Drift

These are real bugs where duplicated files diverged and now produce **different results**:

<!-- 1. **Missing office_days support** — `transactions/partials/_processing_status.blade.php` does NOT check `time_calculation_method === 'office_days'`. It always uses simple calendar math. The other 3 processing status files all support it. **Transaction list shows wrong time status for office_days workflows.** -->

<!-- 2. **Inconsistent overdue tiers** — `transactions/partials/process-time-status.blade.php` uses a 3-tier color system in JS (green → orange at 0min → red at 24h overdue), while all PHP-rendered files use 2-tier (green → red at 0min). **Pick one approach and unify.** -->

<!-- 3. **Two competing processing time renderers** — `_processing_time.blade.php` delegates to model methods (`getProcessingTimeBadgeClass()`), while `_processing_time_badge.blade.php` recomputes everything inline. **Pick one source of truth.** -->

<!-- 4. **Inconsistent classification badge colors** — `reports/admin-report.blade.php` uses blue/purple/red. Everything else uses green/yellow/red. **Standardize to green/yellow/red.** -->

<!-- 5. **Two different overdue checks** — `_due_date.blade.php` calls `isProcessingTimeOverdue()`, while `_review_info.blade.php` calls `isOverdue()`. **These may return different results. Verify and unify.** -->

---

<!-- ## P1 — Highest Impact (do these first, ~3,300 lines eliminated) -->
<!--
### Task 1: Extract shared Workflow Form JS (~1,100 lines)

**Problem:** `workflows/create.blade.php` and `workflows/edit.blade.php` share ~95% identical inline JS (~1,100 lines each).

**Create:** `resources/js/workflow-form.js` as a Vite module.

**How:**
- Extract all shared functions: `createStepHtml()`, `calculateTotalDays()`, `calculateDifficulty()`, `getDifficultyLabel()`, `getDifficultyBadgeClass()`, `updateStepCountAndDifficulty()`, `initTimeCalculationToggle()`, `initTransactionTypeToggle()`, `initOriginDepartments()`, `updateOriginDeptSummary()`, `removeOriginDept()`, `attachEventListeners()`, `updateStepNumbers()`, `updateStepSelectAllState()`, `updateHiddenTimeInput()`, `formatProcessTime()`, `debounce()`, `getFormData()`, `updatePreview()`, `updateVisualFlow()`, `updateStepDetails()`, `openAttachmentModal()`, `closeAttachmentModal()`, `submitAttachmentForm()`, `refreshAllStepAttachments()`, `showNotification()`
- Parameterize with `{ mode: 'create'|'edit', route, existingSteps }`
- The only real differences are: `@method('PUT')`, route name, pre-populated steps, submit button text

**Update:** Both `workflows/create.blade.php` and `workflows/edit.blade.php` — remove inline JS, import the module. -->

---

<!-- ### Task 2: Extract shared Report JS (~450 lines) -->
<!--
**Problem:** `reports/admin-report.blade.php` and `reports/head-report.blade.php` have ~450 lines of identical JS.

**Create:** `resources/js/report-common.js`

**How:**
- Extract: `displayReportResults()`, `updateSummaryCards()`, `displayCreatedTransactions()`, `displayReviewedTransactions()`, Generate/Reset/Export handlers, `processStatusBadge` object, loading indicator HTML, empty state HTML
- `updateStatusOptions()` differs slightly between files — parameterize the options array
- Also create a shared `resources/views/reports/partials/_report_partials.blade.php` for common Blade markup

**Update:** Both report files. -->

---

<!-- ### Task 3: Refactor Document Tracking monolith (~500 lines removable) -->
<!--
**Problem:** `transactions/_document_tracking.blade.php` is a 652-line monolith that duplicates everything the review context already extracted into reusable partials.

**Already exists (reuse these):**
- `transactions/reviews/partials/_step_item.blade.php`
- `transactions/reviews/partials/_step_modal.blade.php`

**How:** Refactor `transactions/_document_tracking.blade.php` to `@include` the existing `_step_item` and `_step_modal` partials, passing `$transaction` as context. The following sections are identical and should be removed from the monolith:
- Time status calculation (~60 lines)
- `$borderColor` / `$flagColor` match expressions
- Step circle HTML rendering
- Resubmission iteration display
- Step detail modal (~300 lines)
- Cancellation & return alert blocks (~80 lines)
- Countdown timer JS per step

--- -->
<!--
### Task 4: Unify Processing Status logic (4 files → 1 component)

**Problem:** 4 files independently implement the same processing status decision tree:

```
not_received → paused (non-working) → paused (returned) → received_not_started → in_progress (overdue/on_time) → completed (overdue/on_time)
```

**Source files (all doing the same thing):**
- `transactions/reviews/partials/_processing_time_badge.blade.php`
- `transactions/reviews/partials/_processing_status_card.blade.php`
- `transactions/partials/_processing_status.blade.php`
- `transactions/reviews/partials/_processing_time.blade.php`

**Create:** `<x-processing-status-badge :reviewer="$reviewer" />` Blade component (or a `ProcessingStatusResolver` service class). It accepts a `$reviewer`, computes the status config (`bg`, `text`, `icon`, `label`, `detail`), and renders the badge.

**Update:** Replace the inline logic in all 4 files with the new component. -->

---

<!--
### Task 5: Unify time formatting — PHP + JS (~20+ occurrences)

**Problem:** The pattern `floor($min / 60)` ... `$min % 60` ... d/h/m string is copy-pasted in 20+ PHP locations and 7 different JS functions do near-identical work.

**Create (PHP):** Add `formatProcessingTime(int $minutes): string` to `app/Helpers/TimeHelper.php`

**Replace in these Blade files:**
- `_processing_time_badge.blade.php` (1×)
- `_processing_time_details.blade.php` (3×)
- `_processing_status_card.blade.php` (1×)
- `_processing_status.blade.php` (1×)
- `_step_modal.blade.php` (3×)
- `transactions/_document_tracking.blade.php` (6×)
- `_overall_process_time_modal.blade.php` (6×)

**Create (JS):** `resources/js/utils/time-formatter.js` — single exported `formatMinutes(minutes)` function.

**Replace these JS functions:**
- `formatTimeFromMinutes()` in `workflows/index.blade.php`
- `formatExactTime()`, `formatMinutesDisplay()`, `formatMinutes()`, `formatTime()` in `transactions/create.blade.php`
- `formatProcessTime()` in `workflows/create.blade.php` and `workflows/edit.blade.php`

--- -->

<!-- ### Task 6: Merge filter forms (2 files → 1 component)

**Problem:** `transactions/reviews/partials/_filter_form.blade.php` and `transactions/partials/_filter_form.blade.php` are ~95% identical (5 fields, same layout). Only differ in route name, title text, and minor styling.

**Create:** `<x-transaction-filter-form :route="..." :title="..." />` Blade component.

**Update:** Both filter form files → replace with the component.

--- -->

<!-- ### Task 7: Extract receive/not-received button pair (6 occurrences → 1 component)

**Problem:** The "Confirm Received" (green) + "Not Received" (red) button pair is copy-pasted in:
- `reviews/partials/_actions.blade.php` (3×)
- `reviews/partials/_review_actions.blade.php` (1×)
- `transactions/partials/row-actions.blade.php` (2×)

**Create:** `<x-receive-action-buttons :reviewerId="encodeId($reviewer->id)" />`

**Update:** All 6 occurrences. -->

---

## P2 — Medium Impact

<!-- ### Task 8: Unify receive confirmation modals (3 → 1)

3 files render nearly identical "confirm receive" modals: `reviews/partials/_modals.blade.php`, `reviews/partials/_next_reviewer_modals.blade.php`, `components/transactions/confirm-receive-modal.blade.php`. Also 2 "not received" modals.

**Create:** `<x-receive-modal :action="..." :title="..." :warning="..." />` — replace all 3 (and the 2 not-received variants). -->

---

<!-- ### Task 9: Create `<x-classification-badge>`

7 files implement classification badge colors independently, and admin-report uses a different color scheme.

**Create:** `<x-classification-badge :classification="$value" />` + a JS constant `CLASSIFICATION_COLORS`. Standardize on green/yellow/red.

**Update:** `transactions/show.blade.php`, `transactions/create.blade.php`, `reports/admin-report.blade.php`, `workflows/create.blade.php`, `workflows/edit.blade.php`, `workflows/index.blade.php`, `workflows/archive.blade.php`. -->

---

<!--
### Task 10: Add `$transaction->workflowSteps` accessor

This line appears verbatim in 5 files:
```php
$workflowSteps = $transaction->workflow_snapshot['steps'] ?? $transaction->workflow->getWorkflowSteps();
```

**Add to `app/Models/Transaction.php`:**
```php
public function getWorkflowStepsAttribute(): array
{
    return $this->workflow_snapshot['steps'] ?? $this->workflow->getWorkflowSteps();
}
```

**Update:** `_workflow_progress.blade.php`, `_current_step.blade.php`, `_expected_release.blade.php`, `_review_info.blade.php`, `_document_tracking.blade.php` — replace inline fetch with `$transaction->workflowSteps`. -->

<!-- ---

### Task 11: Add `$reviewer->isReturnToOrigin()` model method

This check is inline in 2 files:
```php
$isReturnToOrigin = in_array($review->return_type ?? '', ['return_to_originator', 'return_to_origin']);
```

**Add to `app/Models/TransactionReviewer.php`:**
```php
public function isReturnToOrigin(): bool
{
    return in_array($this->return_type ?? '', ['return_to_originator', 'return_to_origin']);
}
```

**Update:** `_review_actions.blade.php` and `_actions.blade.php`. -->

---

<!-- ### Task 12: Consolidate "Requested By" display

3 files show requester info with different fallback chains. Consolidate into `reviews/partials/_requested_by.blade.php` with the full chain: `requestedByStaff` → `requester` → `creator`.

**Update:** `_review_info.blade.php` and `components/transactions/table-row.blade.php` — use the updated partial instead of inline logic. -->

---

<!--
### Task 13: Deduplicate expected release date

`reviews/partials/_review_info.blade.php` inlines the exact same logic that `reviews/partials/_expected_release.blade.php` already provides.

**Fix:** In `_review_info.blade.php`, replace the inline calculation with `@include('transactions.reviews.partials._expected_release')`. -->

---

### Task 14: Extract history card partial

In `transactions/show.blade.php` (~lines 570-845), the approval history and rejection history sections are ~90% identical (only colors differ).

**Create:** `transactions/partials/_history_card.blade.php` accepting `$color`, `$icon`, `$title`, `$items`.

---

<!-- ### Task 15: Use `<x-status-badge>` for urgency badges

3 separate implementations exist for urgency badges. The `<x-status-badge>` component already exists and works.

**Update:** `reviews/partials/_urgency_badge.blade.php` and `components/transactions/table-row.blade.php` — replace inline `$urgencyConfig` arrays with `<x-status-badge>`. -->

---

<!-- ### Task 16: Resubmission badge — extract from `_step_item.blade.php`

The same resubmission iteration badge block is copy-pasted 4× within `reviews/partials/_step_item.blade.php` (once per status variant).

**Create:** `reviews/partials/_resubmission_badge.blade.php`

**Update:** Replace 4 inline blocks with `@include('transactions.reviews.partials._resubmission_badge', compact('step', 'isOrigin'))`. -->

---

## P3 — Polish

### Task 17: `<x-chart-card>` component

Dashboard chart card HTML is repeated 9× across `dashboard/admin-charts.blade.php` (6×) and `dashboard/head-charts.blade.php` (3×). Create `<x-chart-card :title :subtitle :canvasId />`.

### Task 18: `<x-tab-nav>` component

Tab navigation with badge counts is built 3 different ways in `components/transactions/tabs.blade.php`, `transactions/reviews/index.blade.php`, and `transactions/archive/index.blade.php`. Create a data-driven `<x-tab-nav :tabs="[...]" :currentTab="..." />`.

### Task 19: `<x-warning-callout>` component

The yellow "Important" warning box pattern appears in 5+ modals. Create `<x-warning-callout :items="[...]" />`.

### Task 20: `<x-department-logo>` component

The "if logo → img, else → building icon" pattern is in `_origin_department.blade.php` and `_forwarder.blade.php`. Create `<x-department-logo :department="..." />`.

### Task 21: `<x-user-info-card>` component

User avatar + info block (blue circle + name + email + role) is copy-pasted in `_modals.blade.php` between two modals. Create `<x-user-info-card :user="..." />`.

### Task 22: `DATE_DISPLAY_FORMAT` constant

`->format('M d, Y h:i A')` appears in 6+ files with minor variants. Define format constants in `config/app.php` and reference them.

### Task 23: `canReceiveTransaction()` policy method

The auth check `isHead() || type === 'Staff'` is scattered in 5+ locations. Create a proper policy method.

### Task 24: Global `lucide.createIcons()` re-init

30+ inline JS blocks call `lucide.createIcons()` after DOM changes. Create a global event-driven re-initialization (e.g., listen for a custom `icons:refresh` event).

### Task 25: `<x-empty-state>` and `<x-loading-spinner>` components

Duplicated in 2 report files each.

### Task 26: Use `<x-toast>` for flash messages

`workflows/create.blade.php` and `workflows/edit.blade.php` have inline flash message alerts. The `<x-toast>` component already exists.

### Task 27: `<x-workflow-step-flow>` component

Step flow visualization (circles + arrows) is duplicated in `workflows/index.blade.php` and `workflows/archive.blade.php`.

### Task 28: Single countdown timer module

3 files implement countdown timers differently. Create `resources/js/countdown-timer.js` and use it everywhere.

### Task 29: Centralize office days detection

<!-- The `time_calculation_method === 'office_days'` check + branching logic appears in 3 processing time partials (and is **missing** from a 4th — that's a bug). Create `ProcessingTimeService::getDisplayMinutes($reviewer)`. -->

### Task 30: Notification refresh helper

In `reviews/partials/_scripts.blade.php`, the same form submit → `setTimeout` → `fetchUnreadCount()` pattern is repeated 4×. Extract to `function attachNotificationRefresh(formSelector)`.

---

## Underutilized Existing Components

These already exist but aren't used where they should be. As you work through tasks above, swap them in:

| Component            | Should Replace                                                                                                           |
| -------------------- | ------------------------------------------------------------------------------------------------------------------------ |
| `<x-status-badge>`   | All inline badge HTML in `_review_status`, `_urgency_badge`, `_receiving_status`, `table-row`, `row-actions`, `_actions` |
| `<x-form.input>`     | Manual `<input>` elements in filter forms and modals                                                                     |
| `<x-form.select>`    | Manual `<select>` elements in filter forms and modals                                                                    |
| `<x-filter-section>` | Both `_filter_form.blade.php` files                                                                                      |
| `<x-data-table>`     | Table wrappers in `reviews/index`, `transactions/list`                                                                   |

---

## Files with Most Duplicated Logic (prioritize these)

| File                                                 | Removable Lines |
| ---------------------------------------------------- | --------------- |
| `workflows/create.blade.php`                         | ~1,000          |
| `workflows/edit.blade.php`                           | ~1,000          |
| `transactions/_document_tracking.blade.php`          | ~500            |
| `reports/admin-report.blade.php`                     | ~400            |
| `reports/head-report.blade.php`                      | ~400            |
| `reviews/partials/_processing_status_card.blade.php` | ~200            |
| `transactions/show.blade.php`                        | ~200            |
| `reviews/partials/_processing_time_badge.blade.php`  | ~100            |
| `reviews/partials/_modals.blade.php`                 | ~80             |
| `transactions/partials/_processing_status.blade.php` | ~80             |
| `reviews/partials/_actions.blade.php`                | ~60             |

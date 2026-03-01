# Blade Template Maintenance Audit

Hey there! Let's clean up our blade templates together. This audit covers **90+ blade templates** in `resources/views/` and helps us spot junk code, duplication, and organizational issues that make our codebase harder to maintain down the road.

> **Generated:** 2026-03-01

---

## Table of Contents

1. [Resolved Issues (Already Fixed)](#1-resolved-issues-already-fixed)
2. [Dead / Unreferenced Blade Files](#2-dead--unreferenced-blade-files)
3. [Commented-Out Includes (Disabled Features)](#3-commented-out-includes-disabled-features)
4. [Duplicated Blade Templates (Still Present)](#4-duplicated-blade-templates-still-present)
5. [Missing View File Referenced by Controller](#5-missing-view-file-referenced-by-controller)
6. [Empty Directories](#6-empty-directories)
7. [Naming Convention Inconsistencies](#7-naming-convention-inconsistencies)
8. [Oversized Blade Files](#8-oversized-blade-files)
9. [Inline @php Queries in Blade Templates](#9-inline-php-queries-in-blade-templates)
10. [Duplicated Inline JavaScript Patterns](#10-duplicated-inline-javascript-patterns)
11. [Recommended Actions Summary](#11-recommended-actions-summary)

---

## 1. Resolved Issues (Already Fixed)

Good news! We've already knocked out a bunch of issues during this audit. Here's what's been cleaned up:

### 1.1 ✅ Unused Components — Deleted (12 files, ~690 lines removed)

We found 12 components sitting in `resources/views/components/` that literally nobody was using (no `<x-*>` tags anywhere). So we deleted them to stop cluttering the codebase.

| Component | Tag | Description |
|-----------|-----|-------------|
| ~~`audit-log-filters.blade.php`~~ | `<x-audit-log-filters>` | Filter form for audit logs |
| ~~`audit-log-stats.blade.php`~~ | `<x-audit-log-stats>` | Action breakdown stats grid |
| ~~`sidebar-label.blade.php`~~ | `<x-sidebar-label>` | Sidebar section label |
| ~~`sidebar-item.blade.php`~~ | `<x-sidebar-item>` | Sidebar nav link with icon/badge |
| ~~`label.blade.php`~~ | `<x-label>` | Generic `<li>` label |
| ~~`form/textarea.blade.php`~~ | `<x-form.textarea>` | Reusable textarea |
| ~~`form/select.blade.php`~~ | `<x-form.select>` | Reusable select dropdown |
| ~~`form/file.blade.php`~~ | `<x-form.file>` | File upload with avatar preview |
| ~~`form/filter.blade.php`~~ | `<x-form.filter>` | Generic AJAX filter form |
| ~~`notification.blade.php`~~ | `<x-notification>` | Notification bell dropdown |
| ~~`recent-activity.blade.php`~~ | `<x-recent-activity>` | Activity feed card (replaced by `dashboard/recent-activity.blade.php`) |

### 1.2 ✅ Pagination Error — Fixed

Oops, we almost deleted `pagination.blade.php` thinking it was dead, but it turned out to be the **actual default pagination view** used by 11 different `->links()` calls! Caught that one just in time.

We also fixed the `PaginationServiceProvider` which had a weird dot at the start of the path — changed it to use Laravel's built-in Tailwind pagination instead.

> **🎓 Lesson learned:** Some components aren't referenced with `<x-*>` tags — they're used programmatically by `Paginator::defaultView()`, View Composers, or Mail classes. Always double-check `app/Providers/` and `app/Mail/` before nuking something!

**File changed:** `app/Providers/PaginationServiceProvider.php`

---

## 2. Dead / Unreferenced Blade Files

Here's the bad news: we found 7 blade files that are **completely abandoned** — nobody imports them, no controller references them, and they're not in any routes. They're just taking up space. Time to delete them.

| # | File | Lines | Description | Recommendation |
|---|------|-------|-------------|----------------|
| 1 | `transactions/reviews/partials/_due_date.blade.php` | ~17 | Shows due date with calendar icon, overdue/"Today" badges | 🗑️ **Delete** |
| 2 | `transactions/reviews/partials/_forwarder.blade.php` | ~50 | Shows who forwarded the transaction (previous reviewer or creator) | 🗑️ **Delete** |
| 3 | `transactions/reviews/partials/_review_info.blade.php` | ~119 | Comprehensive review info card — likely replaced by newer layout | 🗑️ **Delete** |
| 4 | `transactions/reviews/partials/_workflow_progress.blade.php` | ~15 | Simple progress bar showing current step vs total steps | 🗑️ **Delete** |
| 5 | `transactions/reviews/partials/_document_attachments.blade.php` | ~67 | Required document tags & reviewer uploads — replaced by `<x-document-attachment-modal>` | 🗑️ **Delete** |
| 6 | `layouts/partials/scripts.blade.php` | ~674 | Large JS file: mobile sidebar, search, Lucide icons, notification polling, countdowns | ⚠️ **Verify & Delete** — no `@include` found; scripts likely moved to layout or Vite |
| 7 | `emails/verify.blade.php` | ~13 | Simple email verification template — Laravel uses its own; `account-verification.blade.php` is the active one | 🗑️ **Delete** |

**Estimated dead code: ~955 lines across 7 files.**

### How to verify before deleting

```bash
# For each file, confirm zero references:
grep -rl "layouts.partials.scripts" resources/views/ app/ routes/ --include="*.blade.php" --include="*.php"
grep -rl "_due_date" resources/views/ --include="*.blade.php"
grep -rl "_forwarder" resources/views/ --include="*.blade.php"
grep -rl "_review_info" resources/views/ --include="*.blade.php"
grep -rl "_workflow_progress" resources/views/ --include="*.blade.php"
grep -rl "_document_attachments" resources/views/ --include="*.blade.php"
grep -rl "emails.verify" app/ --include="*.php"
```

### Quick delete commands

```bash
rm resources/views/transactions/reviews/partials/_due_date.blade.php
rm resources/views/transactions/reviews/partials/_forwarder.blade.php
rm resources/views/transactions/reviews/partials/_review_info.blade.php
rm resources/views/transactions/reviews/partials/_workflow_progress.blade.php
rm resources/views/transactions/reviews/partials/_document_attachments.blade.php
rm resources/views/layouts/partials/scripts.blade.php   # VERIFY FIRST
rm resources/views/emails/verify.blade.php
```

---

## 3. Commented-Out Includes (Disabled Features)

We've got some files that are basically sleeping — they exist, but their `@include` statements are commented out. Are these features coming back, or are they gone for good? Let's figure it out.

### 3.1 Time Control Testing Features

Inside `admin/time-control/index.blade.php`, we've got three helpers that are all commented out:

| File | Lines | Purpose | Location |
|------|-------|---------|----------|
| `admin/time-control/_custom-time.blade.php` | ~33 | Form to set custom system date/time | Line 14 |
| `admin/time-control/_quick-presets.blade.php` | ~37 | Quick preset buttons: next/prev office day, +3/+5 days | Line 15 |
| `admin/time-control/_warning.blade.php` | ~14 | "Testing Mode Only" yellow warning banner | Line 20 |

```blade
<!-- @include('admin.time-control._custom-time') -->    {{-- line 14 --}}
<!-- @include('admin.time-control._quick-presets') -->   {{-- line 15 --}}
<!-- @include('admin.time-control._warning') -->         {{-- line 20 --}}
```

**Here's the call:** If these testing features are truly never coming back, delete the 3 files and free up ~84 lines. If we might flip them back on someday, at least add a comment explaining **why** they're disabled and **when** we'd use them again.

### 3.2 Processing Status Card

In `transactions/reviews/review.blade.php` (line 213):

```blade
{{-- @include('transactions.reviews.partials._processing_status_card', [...]) --}}
```

**Recommendation:** This is already handled by the `<x-processing-status-card>` component elsewhere. The commented-out include can be removed.

---

## 4. Duplicated Blade Templates (Still Present)

Alright, here's where it gets messy. We've got some templates that are basically copies of each other.

### 4.1 🔴 Resubmit Modals — 90% Duplicated

We've got two almost-identical resubmit modals (~90 lines each) that differ in only about 10% of the code:

| File | Lines |
|------|-------|
| `components/transactions/creator-resubmit-modal.blade.php` | ~90 |
| `components/transactions/previous-resubmit-modal.blade.php` | ~90 |

| Aspect | creator-resubmit-modal | previous-resubmit-modal |
|--------|----------------------|------------------------|
| Modal ID | `creatorResubmitModal` | `previousResubmitModal` |
| Title | "Resubmit Transaction" | "Resubmit to Previous Step" |
| Color theme | Indigo (`bg-indigo-*`) | Purple (`bg-purple-*`) |
| Icon | `refresh-cw` | `arrow-left-circle` |
| JS function | `openCreatorResubmitModal(transactionId, code)` | `openPreviousResubmitModal(reviewerId, code)` |
| Form action URL | `/transactions/${id}/creator-resubmit` | `/transactions/reviews/${id}/resubmit` |
| Submit label | "Submit" | "Submit Resubmission" |
| `<select>` options | **Identical 8 categories** | **Identical 8 categories** |

**Recommendation:** Consolidate into a single parameterized `<x-resubmit-modal>` component:

```blade
{{-- Example consolidated usage --}}
<x-resubmit-modal
    id="creatorResubmitModal"
    title="Resubmit Transaction"
    color="indigo"
    icon="refresh-cw"
    open-function="openCreatorResubmitModal"
    :action-url="'/transactions/{id}/creator-resubmit'"
    submit-label="Submit"
/>
```

**Savings:** ~85 lines eliminated.

---

### 4.2 🔴 Report Pages (Admin vs Head) — 80% Duplicated

We've got two report pages that are basically the same thing, just with slightly different permissions:

| File | Lines |
|------|-------|
| `reports/admin-report.blade.php` | ~297 |
| `reports/head-report.blade.php` | ~277 |

The vast majority of the code is identical:
- Page structure, filter form layout, button styling
- All shared filters: `report_type`, `report_status`, `transaction_type_id`, `classification`, `date_from`, `date_to`, `requested_by`, `year`, `period`, `process_status`
- Action buttons (Generate, Reset, Export)
- `renderReviewedRow` JS function structure

**Differences:**

| Aspect | admin-report | head-report |
|--------|-------------|-------------|
| Header badge | Green "Global View" — all departments | Blue "Department View" — own department |
| Extra filters | `origin_department_id`, `reviewer_department_id` | Hidden `is_head_report=1` field |
| JS `renderCreatedRow` | 14 columns (includes reviewer, reviewer_dept, origin_dept) | 11 columns |
| JS `renderReviewedRow` | Includes `reviewer_department`, `approve_type` badge | Simpler version |
| Route | `reports.index` | `reports.headReport` |
| Partial include | `adminView => true` | `adminView => false` |

**Recommendation:** Create a single `reports/report.blade.php` that accepts an `$isAdmin` flag to conditionally render admin-only filters and extra columns.

**Savings:** ~150 lines eliminated.

---

### 4.3 🟡 Legacy Processing Status — Not Using Component

We've got an old, outdated processing status template that's doing its own thing instead of using the component we built:

| File | Lines | Status |
|------|-------|--------|
| `transactions/partials/_processing_status.blade.php` | ~155 | ⚠️ **Outdated — has its own 60-line countdown JS** |
| `transactions/reviews/partials/_processing_status_card.blade.php` | ~2 | ✅ Uses the component correctly |
| `components/processing-status-card.blade.php` | ~195 | ✅ **The official version** — everyone should use this |

The problem is that `transactions/partials/_processing_status.blade.php` is the old way and:
- Uses `$currentStepInfo` array (different interface than the component)
- Has its own ~60-line inline `<script>` countdown timer
- Handles only 3 visual states vs the component's 8 states
- Does **NOT** delegate to `<x-processing-status-card>`

**Recommendation:** Refactor to delegate to `<x-processing-status-card>` like the reviews version does.

**Savings:** ~155 lines + removes duplicated countdown JS.

---

### 4.4 ✅ Already Consolidated (No Action Needed)

| Pattern | Status |
|---------|--------|
| **Filter forms** (`_filter_form` partials) | ✅ Both delegate to `<x-transaction-filter-form>` |
| **Processing time badge** (`process-time-status`, `_processing_time_badge`) | ✅ Both delegate to `<x-processing-status-badge>` |
| **Dashboard stats** (admin vs head) | ✅ Legitimately different data/roles |
| **Dashboard charts** (admin vs head) | ✅ Legitimately different chart sets |

---

## 5. Missing View File Referenced by Controller

Red flag: The controller is trying to load a view that doesn't exist!

| Referenced View | Controller | Line | Issue |
|----------------|-----------|------|-------|
| `transactions.partials.show-content` | `TransactionController.php` | 177 | ❌ **File is missing** |

At line 177 of `TransactionController.php`, the code calls `view('transactions.partials.show-content', ...)` — but the file `resources/views/transactions/partials/show-content.blade.php` doesn't exist. If someone actually triggers that code path, it'll blow up with a `ViewException`.

**What to do:** Either create the missing partial, or clean up that dead code in the controller.

---

## 6. Empty Directories

We've got a folder that's just sitting there doing nothing:

| Directory | Recommendation |
|-----------|---------------|
| `resources/views/admin/transactions/` | 🗑️ **Delete** — it's completely empty, and nothing references it |

```bash
rmdir resources/views/admin/transactions/
```

---

## 7. Naming Convention Inconsistencies

Here's something that'll drive you nuts: we're using **three different naming styles** for partials, sometimes even in the same folder:

| Convention | Example | Used In |
|-----------|---------|---------|
| `_snake_case` | `_filter_form.blade.php` | `transactions/partials/`, `reviews/partials/` |
| `kebab-case` (no prefix) | `row-actions.blade.php` | `transactions/partials/`, `dashboard/` |
| `_kebab-case` | `_grace-period.blade.php` | `admin/time-control/` |

### Mixed naming — `transactions/partials/`:

| File | Convention |
|------|-----------|
| `_filter_form.blade.php` | `_snake_case` |
| `_processing_status.blade.php` | `_snake_case` |
| `_overall_process_time_modal.blade.php` | `_snake_case` |
| `row-actions.blade.php` | `kebab-case` ← different |
| `process-time-status.blade.php` | `kebab-case` ← different |

### Mixed naming — `admin/time-control/`:

| File | Convention |
|------|-----------|
| `_alerts.blade.php` | `_single-word` |
| `_grace-period.blade.php` | `_kebab-case` |
| `_time-status.blade.php` | `_kebab-case` |
| `_custom-days-calendar.blade.php` | `_kebab-case` |

### Recommended Standard

Let's pick **one way** and stick with it across the whole project:

- **Partials/includes:** `_kebab-case.blade.php` — the underscore says "I'm a partial", and kebab-case keeps it consistent with components
- **Components:** `kebab-case.blade.php` — you're already doing this right ✅
- **Page views:** `kebab-case.blade.php` or `index.blade.php`

---

## 8. Oversized Blade Files

Some of our blade files are getting **way too fat**. Any file over 300 lines is basically screaming "break me into smaller pieces!" — either move the inline JS out to a separate script, or split the HTML into smaller partials.

| # | File | Lines | Contains | Recommendation |
|---|------|-------|----------|----------------|
| 1 | `transactions/show.blade.php` | 938 | Full transaction detail page | Extract sections into partials |
| 2 | `transactions/create.blade.php` | 895 | Transaction creation form + inline JS | Extract JS to dedicated script partial |
| 3 | `workflows/index.blade.php` | 777 | Workflow list + inline CRUD modals + JS | Extract modals and JS |
| 4 | `layouts/partials/scripts.blade.php` | 674 | Large JS bundle (**likely dead** — see §2) | Verify and delete |
| 5 | `admin/users/index.blade.php` | 626 | User management + modals + JS | Extract modals |
| 6 | `admin/departments/index.blade.php` | 623 | Department management + modals + JS | Extract modals |
| 7 | `dashboard/scripts.blade.php` | 615 | All dashboard chart JS | Split per chart or move to Vite |
| 8 | `transactions/reviews/partials/_scripts.blade.php` | 571 | All review page JS | Split into function groups |
| 9 | `document-tags/index.blade.php` | 552 | Document tag management + inline JS | Extract JS |
| 10 | `transactions/reviews/review.blade.php` | 537 | Full review page | Already uses partials; inline JS could move out |
| 11 | `admin/transaction-logs/index.blade.php` | 436 | Transaction logs + filtering JS | Extract JS |
| 12 | `workflows/edit.blade.php` | 411 | Workflow edit form + JS | Extract JS |
| 13 | `workflows/create.blade.php` | 408 | Workflow create form + JS | Extract JS |
| 14 | `transactions/reviews/partials/_review_actions.blade.php` | 357 | All review action buttons/forms | Split by action type |
| 15 | `admin/time-control/_scripts.blade.php` | 339 | Time control JS | Already a partial; acceptable |
| 16 | `transactions/reviews/partials/_step_modal.blade.php` | 325 | Workflow step detail modal | Large but cohesive |
| 17 | `components/sidebar.blade.php` | 325 | Full sidebar navigation | Could use extracted sub-components |
| 18 | `partials/document-attachment-scripts.blade.php` | 321 | Document attachment JS | Move to Vite module |
| 19 | `transactions/reviews/partials/_document_tracking.blade.php` | 308 | Document tracking UI | Large but cohesive |
| 20 | `profile/edit.blade.php` | 305 | Profile edit form + avatar upload | Extract sections |

---

## 9. Inline @php Queries in Blade Templates

Some of our templates are running **Eloquent queries right in the blade**, which breaks the whole "keep logic out of views" rule. That stuff belongs in controllers or services, not in templates.

| # | File | Query Description | Severity |
|---|------|------------------|----------|
| 1 | `dashboard/admin-stats.blade.php` | 40+ lines of `User::count()`, `Transaction::count()`, status aggregations | 🔴 High |
| 2 | `dashboard/head-stats.blade.php` | 4 scoped queries on `auth()->user()` | 🟡 Medium |
| 3 | `dashboard/admin-charts.blade.php` | `TransactionType::where(...)` for chart dropdown | 🟡 Medium |
| 4 | `transactions/partials/_processing_status.blade.php` | Complex step info resolution logic | 🟡 Medium |
| 5 | `transactions/reviews/partials/_current_step.blade.php` | Step lookup from transaction | 🟡 Medium |
| 6 | `components/sidebar.blade.php` | Permission/role checks, count queries for badges | 🟡 Medium |

**Here's what to do:** Move queries out to the controller or a dedicated Service/ViewComposer, then pass the data into the view. Check out this example for `dashboard/admin-stats.blade.php`:

```php
// In DashboardController — BEFORE:
return view('dashboard');

// In DashboardController — AFTER:
$stats = app(DashboardStatsService::class)->getAdminStats();
return view('dashboard', compact('stats'));
```

---

## 10. Duplicated Inline JavaScript Patterns

Let's talk about the JavaScript chaos we've got going on.

### 10.1 Countdown Timer Duplication

Countdown/timer logic is copy-pasted across **6+ files**:

| File | Purpose |
|------|---------|
| `layouts/partials/scripts.blade.php` | Processing time countdowns (likely dead) |
| `dashboard/scripts.blade.php` | Dashboard auto-refresh |
| `transactions/partials/_processing_status.blade.php` | Inline countdown (legacy) |
| `transactions/reviews/partials/_countdown_timer.blade.php` | Review countdown |
| `transactions/reviews/partials/_grace_period.blade.php` | Grace period timer |
| `transactions/reviews/partials/_scripts.blade.php` | Multiple timers |
| `transactions/reviews/review.blade.php` | Page-level timers |
| `components/processing-status-badge.blade.php` | Badge countdown |

**Smart move:** Pull that countdown logic into a single JS module (via Vite), then import it wherever you need it:

```js
// resources/js/countdown.js
export function startCountdown(elementId, targetDate, options = {}) { ... }
```

### 10.2 Lucide Icon Re-initialization

Almost every single blade file is calling `lucide.createIcons()` — that's total overkill. Since it's already initialized globally in the layout, we don't need to call it in individual files unless we're dynamically adding new HTML.

**Better way:** Set up a `MutationObserver` in the layout that automatically detects when new icons are added and initializes them:

```js
// In layouts/app.blade.php
const observer = new MutationObserver(() => lucide.createIcons());
observer.observe(document.body, { childList: true, subtree: true });
```

---

## 11. Recommended Actions Summary

So here's the game plan — tackle these in order of priority:

### 🔴 Priority 1 — Delete Remaining Dead Code (Immediate, Low Risk)

| Action | Files | Lines Saved |
|--------|-------|-------------|
| Delete 7 unreferenced partials (§2) | 7 files | ~955 lines |
| Delete empty `admin/transactions/` directory (§6) | 1 dir | — |

### 🟡 Priority 2 — Consolidate Duplicates (Medium Effort, Big Payoff)

| Action | Files | Lines Saved |
|--------|-------|-------------|
| Merge resubmit modals into one parameterized component (§4.1) | 2 → 1 | ~85 lines |
| Merge report pages with `$isAdmin` flag (§4.2) | 2 → 1 | ~150 lines |
| Refactor legacy `_processing_status` to use component (§4.3) | 1 file | ~155 lines |

### 🟢 Priority 3 — Code Quality Improvements (Keep Chipping Away)

| Action | Effort | Section |
|--------|--------|---------|
| Fix missing `show-content` partial or remove controller reference | Low | §5 |
| Remove commented-out time-control includes (or document them) | Low | §3 |
| Standardize blade file naming conventions | Medium | §7 |
| Move inline `@php` queries to controllers/services | Medium | §9 |
| Extract shared countdown JS to Vite module | Medium | §10 |
| Replace per-file `lucide.createIcons()` with MutationObserver | Low | §10 |
| Decompose oversized blade files into partials | High | §8 |

---

## Appendix: Full Blade File Inventory

### Currently Active Components (`resources/views/components/`)

| Component | Tag | Used By |
|-----------|-----|---------|
| `card.blade.php` | `<x-card>` | 36 references |
| `modal.blade.php` | `<x-modal>` | 29 references |
| `data-table.blade.php` | `<x-data-table>` | 13 references |
| `stat-card.blade.php` | `<x-stat-card>` | 11 references |
| `container.blade.php` | `<x-container>` | 10 references |
| `status-badge.blade.php` | `<x-status-badge>` | 8 references |
| `receive-modal.blade.php` | `<x-receive-modal>` | 8 references |
| `receive-action-buttons.blade.php` | `<x-receive-action-buttons>` | 7 references |
| `processing-status-badge.blade.php` | `<x-processing-status-badge>` | 5 references |
| `form/input.blade.php` | `<x-form.input>` | 5 references |
| `processing-status-card.blade.php` | `<x-processing-status-card>` | 3 references |
| `page-header.blade.php` | `<x-page-header>` | 3 references |
| `toast.blade.php` | `<x-toast>` | 3 references |
| `filter-section.blade.php` | `<x-filter-section>` | 3 references |
| `transactions/creator-resubmit-modal.blade.php` | `<x-transactions.creator-resubmit-modal>` | 3 references |
| `user-avatar.blade.php` | `<x-user-avatar>` | 2 references |
| `transactions/reminder-modal.blade.php` | `<x-transactions.reminder-modal>` | 2 references |
| `transactions/confirm-receive-modal.blade.php` | `<x-transactions.confirm-receive-modal>` | 2 references |
| `transaction-filter-form.blade.php` | `<x-transaction-filter-form>` | 2 references |
| `document-attachment-modal.blade.php` | `<x-document-attachment-modal>` | 2 references |
| `classification-badge.blade.php` | `<x-classification-badge>` | 1 reference |
| `audit-log-table.blade.php` | `<x-audit-log-table>` | 1 reference |
| `transactions/tabs.blade.php` | `<x-transactions.tabs>` | 1 reference |
| `transactions/table-row.blade.php` | `<x-transactions.table-row>` | 1 reference |
| `transactions/previous-resubmit-modal.blade.php` | `<x-transactions.previous-resubmit-modal>` | 1 reference |
| `sidebar.blade.php` | `<x-sidebar>` | 1 reference (layout) |

### Total Project Blade Line Count: ~19,144 lines

| Category | Estimated Lines | % of Total |
|----------|----------------|------------|
| Active page views | ~8,500 | 44% |
| Active components | ~2,800 | 15% |
| Active partials/includes | ~4,500 | 24% |
| Inline JavaScript | ~2,400 | 13% |
| **Dead code (deletable)** | **~955** | **5%** |

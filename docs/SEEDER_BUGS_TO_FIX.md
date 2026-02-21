# Seeder Bugs To Fix

> **Files affected:** `database/seeders/TransactionSeeder.php` and `database/seeders/TransactionReviewerSeeder.php`

Alright, so after running diagnostics on the seeded data, I found a bunch of misalignments between what the seeders produce and what the actual application logic expects. Most of these will cause silent failures — things won't crash but the data will behave incorrectly when you actually click through the UI or call any of the service/action layer methods. Here's everything that needs fixing, in order of severity.

---

## Bug 1 — Returning Reviewer Has Wrong `status` (Critical)

**Where:** `TransactionSeeder` → `createReturnedToOriginTransactions()` and `createReturnedToPreviousTransactions()`

**The Problem:**

In both return-type transaction methods, the reviewer that *initiated* the return is seeded with `status = 'approved'` and `has_been_returned = true`. That's contradictory. The real `ReturnTransactionAction` always sets the returning reviewer's status to `'returned'`, not `'approved'`.

```php
// ❌ What the seeder does now
TransactionReviewer::create([
    'status' => 'approved',           // WRONG
    'has_been_returned' => true,
    'return_type' => 'return_to_originator',
    ...
]);

// ✅ What it should be
TransactionReviewer::create([
    'status' => 'returned',           // matches ReturnTransactionAction
    'has_been_returned' => true,
    'return_type' => 'return_to_originator',
    ...
]);
```

**Why it matters:**

`isResubmissionFromRejection()` on `TransactionReviewer` specifically looks for a previous revision with `status IN ('returned', 're_submit')`. Since the seeder uses `'approved'`, this method **always returns `false`** for all seeded returned transactions — completely breaking return-flow UI logic and any conditional that depends on it.

---

## Bug 2 — Re-submission Reviewer Has Wrong `status` (Critical)

**Where:** `TransactionSeeder` → both return-type methods (the second `TransactionReviewer::create()` in each)

**The Problem:**

The newly created reviewer (the one waiting for re-submission at revision 2) is seeded with `status = 're_submit'`. But the `currentReviewer()` relationship on `Transaction` exclusively filters for `status = 'pending'`:

```php
// Transaction.php
public function currentReviewer() {
    return $this->hasOne(TransactionReviewer::class)
        ->where('status', 'pending')   // <-- only looks for 'pending'
        ->where('revision_number', $this->revision_number ?: 1)
        ->latest('created_at');
}
```

So a re-submission reviewer seeded with `status = 're_submit'` is **invisible to `currentReviewer()`** — it will never be picked up.

```php
// ❌ Wrong
TransactionReviewer::create([
    'status' => 're_submit',    // currentReviewer() will never find this
    'revision_number' => 2,
    ...
]);

// ✅ Correct
TransactionReviewer::create([
    'status' => 'pending',      // this is what the real system creates
    'revision_number' => 2,
    ...
]);
```

> **Note:** `'re_submit'` is a *transaction-level* status used on the **old** returning reviewer to mark it was sent back. It's not the status for the new re-submission record.

---

## Bug 3 — `Transaction.revision_number` Not Incremented for Returned Transactions (Critical)

**Where:** `TransactionSeeder` → both return-type methods

**The Problem:**

Both return-type methods create the transaction with `revision_number = 1`, but then create a new reviewer with `revision_number = 2`. The `currentReviewer()` relationship uses `$transaction->revision_number` to scope its query — so it looks for `revision_number = 1`, completely ignoring the re-submission reviewer at revision 2, and instead picks up a random stale `pending` reviewer.

```php
// ❌ Wrong — transaction stays at revision 1, but reviewer is at revision 2
Transaction::create([
    'revision_number' => 1,   // WRONG for a returned transaction
    ...
]);

TransactionReviewer::create([
    'revision_number' => 2,   // correctly reflects the return cycle...
    ...                        // but transaction won't find it
]);

// ✅ Correct — transaction revision must match the active reviewer's revision
Transaction::create([
    'revision_number' => 2,   // incremented to match the re-submission reviewer
    ...
]);
```

---

## Bug 4 — `current_state` Uses Invented Values Instead of Real Pattern (High)

**Where:** `TransactionSeeder` → `createReturnedToOriginTransactions()` and `createReturnedToPreviousTransactions()`

**The Problem:**

The seeder sets hardcoded, made-up state values:
- `'returned_to_origin'`
- `'returned_to_previous_step'`

But the real system — specifically `ReturnTransactionAction` and `getCurrentState()` — always generates the state by sanitizing the **actual department name**:

```php
// How the real system builds the state
$sanitized = strtolower(str_replace([' ', '/', '-', '&', ',', '.', '(', ')'], '_', trim($deptName)));
$targetState = "returned_to_{$sanitized}";

// Example output:
// "Human Resources Management Office" → "returned_to_human_resources_management_office"
// "Office of the Municipal Mayor"     → "returned_to_office_of_the_municipal_mayor"
```

These fake state names won't match any workflow transition keys, any `isReturnedState()` checks that rely on actual dept names, or any state-based routing logic.

**Fix:** Use the same sanitization helper `getCurrentState()` already has, adapted for return states, or pull the department name from the reviewer's department and sanitize it properly.

---

## Bug 5 — Cancelled Transactions Get Pending Reviewers (High)

**Where:** `TransactionReviewerSeeder` → `run()`

**The Problem:**

The seeder calls `addPendingReviewers()` for every transaction with `transaction_status = 'cancelled'`. This creates 60 phantom `pending` reviewer records attached to dead/cancelled transactions.

```php
// ❌ Current logic — branches on 'cancelled' and adds MORE pending reviewers
if ($transaction->transaction_status === 'in_progress') {
    $reviewerCount += $this->addPendingReviewers($transaction, $users, $departments, 2);
} elseif ($transaction->transaction_status === 'completed') {
    $reviewerCount += $this->addApprovedReviewers($transaction, $users, $departments, 1);
} elseif ($transaction->transaction_status === 'cancelled') {
    // Already has 1 cancelled reviewer, add 1 more pending before cancellation
    $reviewerCount += $this->addPendingReviewers($transaction, $users, $departments, 1); // ← WRONG
}
```

A cancelled transaction is done. It shouldn't have open pending reviewers — that corrupts any count queries, dashboard metrics, and "pending reviews" lists.

**Fix:** Simply remove that `elseif ('cancelled')` branch entirely, or if you want to simulate a partially-progressed cancellation, add a `pending` reviewer *before* creating the transaction then set it to `cancelled` as part of the same flow.

---

## Bug 6 — In-Progress Transactions End Up With 5 Pending Reviewers (Medium)

**Where:** Both seeders combined

**The Problem:**

`createInProgressTransactions()` creates 1 `pending` reviewer. Then `TransactionReviewerSeeder` piles on 2 more via `addPendingReviewers()`, and sometimes a `re_submit` via `addReturnToOriginReviewers()`. A single in-progress transaction ends up with **5 reviewers all `pending` at the same time** — which is not a valid state in a sequential workflow.

`currentReviewer()` uses `->latest('created_at')` as a tiebreaker, so it resolves to whichever `pending` reviewer was inserted last — which is a random one from `TransactionReviewerSeeder`, not the one intentionally set in `TransactionSeeder`.

**Fix:** `TransactionReviewerSeeder` should not add extra pending reviewers to `in_progress` transactions. If you want multi-step flow data, build it intentionally with approved reviewers for earlier steps and one pending reviewer for the current step.

---

## Bug 7 — `transaction.department_id` Doesn't Match Current Reviewer's Department (Medium)

**Where:** Both seeders combined

**The Problem:**

`transaction.department_id` is supposed to reflect where the document currently sits — i.e., the department of the active (`currentReviewer`) reviewer. The extra reviewers injected by `TransactionReviewerSeeder` use random departments that don't match the transaction's `department_id`, and since `currentReviewer()` picks up the *last created* pending reviewer, the mismatch propagates everywhere.

Verified: **9 out of 10** sampled in-progress transactions had a mismatch between `transaction.department_id` and `currentReviewer.department_id`.

**Fix:** Either stop `TransactionReviewerSeeder` from appending random pending reviewers, or if you add approved "previous step" reviewers, ensure `transaction.department_id` is updated to match the final pending reviewer's department.

---

## Bug 8 — `createApprovedTransactions()` Actually Creates Completed Transactions (Medium)

**Where:** `TransactionSeeder` → `createApprovedTransactions()`

**The Problem:**

Despite being named "approved", this method seeds transactions with `transaction_status = 'completed'` and `current_state = 'completed'`, making it **identical** to `createCompletedTransactions()`. There's zero test data for a real multi-step mid-workflow scenario (step 1 approved, step 2 currently pending).

```php
// ❌ This is what the method currently does
Transaction::create([
    'transaction_status' => 'completed',   // same as createCompletedTransactions
    'current_state' => 'completed',
    'current_workflow_step' => 2,
    ...
]);

// ✅ What it should do for true "mid-workflow" test data
Transaction::create([
    'transaction_status' => 'in_progress',  // still going
    'current_state' => 'pending_{dept2}_review',
    'current_workflow_step' => 2,
    ...
]);
// ...with reviewer 1 as 'approved' and reviewer 2 as 'pending'
```

**Fix:** Rebuild this method to properly create a 2-step in-progress transaction where the first step's reviewer is `approved` and the second step's reviewer is `pending`, with `transaction.department_id` pointing to step 2's department.

---

## Bug 9 — `addReturnToOriginReviewers()` Corrupts Normal In-Progress Transactions (Medium)

**Where:** `TransactionReviewerSeeder` → `addReturnToOriginReviewers()`

**The Problem:**

This method grabs any 2 `in_progress` transactions (including plain non-returned ones from `createInProgressTransactions`) and injects a `re_submit` reviewer with `has_been_returned = true`. These transactions were never meant to be in a returned state — they now have inconsistent return metadata without a matching `'returned'` status reviewer in the chain.

```php
// ❌ Picks random in-progress transactions regardless of their intended scenario
$inProgressTransactions = $transactions->where('transaction_status', 'in_progress')->take($count);
```

**Fix:** This helper should either be removed (since `TransactionSeeder` already seeds proper returned transactions via `createReturnedToOriginTransactions`) or scoped explicitly to transactions that have `current_state LIKE 'returned_to_%'`.

---

## Summary

| # | File | Method | Bug | Priority |
|---|---|---|---|---|
| 1 | `TransactionSeeder` | `createReturned*Transactions()` | Returning reviewer `status = 'approved'` instead of `'returned'` | 🔴 Critical |
| 2 | `TransactionSeeder` | `createReturned*Transactions()` | New re-submission reviewer `status = 're_submit'` instead of `'pending'` | 🔴 Critical |
| 3 | `TransactionSeeder` | `createReturned*Transactions()` | `transaction.revision_number` stays at `1` instead of `2` | 🔴 Critical |
| 4 | `TransactionSeeder` | `createReturned*Transactions()` | `current_state` uses fake values, not real dept-name pattern | 🟠 High |
| 5 | `TransactionReviewerSeeder` | `run()` | Cancelled transactions get extra `pending` reviewers | 🟠 High |
| 6 | Both seeders | Multiple | 5 pending reviewers per in-progress transaction | 🟡 Medium |
| 7 | Both seeders | Multiple | `transaction.department_id` mismatches `currentReviewer.department_id` | 🟡 Medium |
| 8 | `TransactionSeeder` | `createApprovedTransactions()` | Creates `completed` records instead of mid-workflow in-progress | 🟡 Medium |
| 9 | `TransactionReviewerSeeder` | `addReturnToOriginReviewers()` | Injects return reviewers into non-returned transactions | 🟡 Medium |

Bugs 1–3 all happen together in the same two methods and are closely related — fixing them as a group makes sense. Start there since they break the most critical part of the workflow (the return/re-submission flow). The rest can follow.

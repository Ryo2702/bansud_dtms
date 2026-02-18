# Return to Previous Step Fix - DTN-20260214-00004

## Issue Summary
The return modal was not showing the "return to previous step" option when trying to return a transaction. Specifically, for transaction DTN-20260214-00004 at step 2 (Municipal Mayor), the dropdown was not showing the previous approved reviewer from step 1 (HR Manager).

## Root Cause
The issue had two problems:

### Problem 1: View Query Logic
In `resources/views/transactions/reviews/partials/_review_actions.blade.php`, the query was filtering reviewers using:
```php
->where('revision_number', '<', $reviewer->revision_number)
```

This filter excluded reviewers in the **same revision**, which is incorrect because:
- When a transaction progresses through steps (e.g., Step 1 → Step 2), both reviewers are in the same revision (revision 1)
- The query should check if the reviewer was **created before** the current reviewer, not just if they're in a lower revision number

### Problem 2: Validation Logic
In `app/Actions/TransactionReview/ReturnTransactionAction.php`, the validation was checking:
```php
if ($targetReviewer->revision_number >= $reviewer->revision_number) {
    throw new \Exception('Cannot return to a reviewer with equal or higher revision number.');
}
```

This prevented returning to a previous step within the same revision, which is a valid use case.

## Solution

### Fix 1: Updated View Query
**File:** `resources/views/transactions/reviews/partials/_review_actions.blade.php`

**Changed:**
```php
@php
    // Get all approved reviewers before current step
    $availableReviewers = $reviewer->transaction->reviewers()
        ->where('status', 'approved')
        ->where('revision_number', '<', $reviewer->revision_number)
        ->with(['reviewer', 'department'])
        ->orderBy('created_at', 'desc')
        ->get();
@endphp
```

**To:**
```php
@php
    // Get all approved reviewers before current reviewer
    // This includes:
    // 1. Reviewers with lower revision numbers (from previous iterations)
    // 2. Reviewers in the same revision but created before current reviewer (previous steps in same iteration)
    $availableReviewers = $reviewer->transaction->reviewers()
        ->where('status', 'approved')
        ->where(function($query) use ($reviewer) {
            $query->where('revision_number', '<', $reviewer->revision_number)
                  ->orWhere(function($q) use ($reviewer) {
                      $q->where('revision_number', '=', $reviewer->revision_number)
                        ->where('created_at', '<', $reviewer->created_at);
                  });
        })
        ->where('id', '!=', $reviewer->id) // Exclude current reviewer
        ->with(['reviewer', 'department'])
        ->orderBy('created_at', 'desc')
        ->get();
@endphp
```

### Fix 2: Updated Validation Logic
**File:** `app/Actions/TransactionReview/ReturnTransactionAction.php`

**Changed:**
```php
// Validate target reviewer's revision number
if ($targetReviewer->revision_number >= $reviewer->revision_number) {
    throw new \Exception('Cannot return to a reviewer with equal or higher revision number.');
}
```

**To:**
```php
// Validate target reviewer is actually before current reviewer
// Allow returns within the same revision if target was created before current
// OR target is from a previous revision
$isValidTarget = ($targetReviewer->revision_number < $reviewer->revision_number) ||
                ($targetReviewer->revision_number === $reviewer->revision_number && 
                 $targetReviewer->created_at < $reviewer->created_at);

if (!$isValidTarget) {
    throw new \Exception('Cannot return to a reviewer that is not before the current reviewer.');
}
```

## How It Works Now

### Normal Forward Flow (Same Revision)
```
Step 1 (HR Manager) → Approves → Step 2 (Municipal Mayor)
Revision: 1                      Revision: 1
Created: 21:47:33               Created: 21:58:43
```

When Municipal Mayor wants to return:
- ✅ The dropdown shows: "HR Manager - Human Resources Management Office (Rev. #1)"
- ✅ Validation passes because created_at(HR) < created_at(Mayor) within same revision
- ✅ Transaction returns to Step 1 with new revision #2

### Resubmission Flow (Different Revisions)
```
Step 1 (Rev 1) → Step 2 (Rev 1) → Returns → Step 1 (Rev 2) → Step 2 (Rev 2)
```

When Step 2 (Rev 2) wants to return:
- ✅ Shows both Rev 1 reviewers AND Rev 2 Step 1 reviewer
- ✅ Can return to any previous approved reviewer

## Testing

Created test file: `tests/test_return_to_previous_step_DTN_20260214_00004.php`

Test results:
```
✓ Dropdown shows previous reviewers correctly
✓ Validation allows return within same revision  
✓ Return logic would work correctly
✅ All tests passed!
```

## Browser Testing Steps

1. Login as Municipal Mayor user
2. Navigate to: `/transactions/reviews/10/review`
3. Click "Select Your Decision" dropdown and choose "Return"
4. In the "Return To" dropdown, you should now see:
   - Return to Origin - Office of the Municipal Accountant
   - **HR Manager - Human Resources Management Office (Rev. #1)** ← This now appears!
5. Select HR Manager, fill in return reason, and submit
6. Transaction should return to HR Manager at Step 1

## Impact

This fix ensures that:
- ✅ Reviewers can return transactions to previous steps within the same iteration
- ✅ Reviewers can return transactions to previous revisions
- ✅ The dropdown correctly shows all valid return targets
- ✅ Validation properly allows legitimate returns while blocking invalid ones

## Related Files
- `resources/views/transactions/reviews/partials/_review_actions.blade.php` - Fixed dropdown query
- `app/Actions/TransactionReview/ReturnTransactionAction.php` - Fixed validation logic
- `tests/test_return_to_previous_step_DTN_20260214_00004.php` - Test verification

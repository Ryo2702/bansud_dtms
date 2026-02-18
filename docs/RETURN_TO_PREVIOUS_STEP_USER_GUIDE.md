# Return to Previous Step - User Guide

## Before the Fix ❌

When reviewing transaction DTN-20260214-00004 at Step 2 (Municipal Mayor), the return dropdown only showed:

```
Return To *
┌────────────────────────────────────────────────┐
│ Select where to return...                      │
│ Return to Origin - Office of the Municipal    │
│ Accountant                                     │
└────────────────────────────────────────────────┘
```

**Problem:** No option to return to the previous reviewer (HR Manager)!

---

## After the Fix ✅

Now the return dropdown shows:

```
Return To *
┌────────────────────────────────────────────────┐
│ Select where to return...                      │
│ Return to Origin - Office of the Municipal    │
│ Accountant                                     │
│ ──────────── Previous Reviewers ──────────────│
│ HR Manager - Human Resources Management       │
│ Office (Rev. #1)                               │
└────────────────────────────────────────────────┘
```

**Success:** You can now return to previous reviewers! ✨

---

## How to Use

### Step 1: Select Your Decision
1. Go to the review page for the transaction
2. Find the "Select Your Decision" dropdown
3. Choose **"Return"**

### Step 2: Choose Return Target
In the "Return To" dropdown, you'll see:

**Option 1: Return to Origin**
- Returns to the original submitting department
- Transaction starts from the beginning (Step 1)
- All progress is reset

**Option 2: Return to Previous Reviewer(s)**
- Shows all reviewers who approved before you
- Transaction goes back to that specific step
- Previous reviewer gets a notification
- Creates a new revision number

### Step 3: Provide Reason
1. Select a **Category** (required):
   - Incomplete Documents
   - Incorrect Information
   - Missing Signatures
   - Compliance Issues
   - Budget Concerns
   - Policy Violation
   - Technical Errors
   - Other

2. Write a **Reason for Return**:
   - Explain what needs to be corrected
   - Be specific and clear
   - This will be sent to the reviewer

### Step 4: Submit
Click the **"Return Transaction"** button to complete the action.

---

## What Happens After Submit

### Current Reviewer (You)
- ✅ Status changes to "returned"
- ✅ Processing time is paused
- ✅ Marked as completed in your review list

### Target Reviewer
- 📬 Receives notification about the return
- 📋 Transaction appears in their "Pending" tab
- 🔄 Shown as "Resubmission" with new revision number
- ⏱️ Processing time starts when they receive it

### Transaction
- 🔙 Moves back to the target step
- 📍 Department changes to target reviewer's department
- 🔢 Revision number increments
- 📊 Status updates accordingly

---

## Example Scenario

**Current Situation:**
```
DTN-20260214-00004
├─ Step 1: HR Manager ✅ Approved (Rev #1)
└─ Step 2: Municipal Mayor 🔴 You are here (Rev #1)
```

**After Returning to HR Manager:**
```
DTN-20260214-00004
├─ Step 1: HR Manager ✅ Approved (Rev #1)
├─ Step 2: Municipal Mayor ↩️ Returned (Rev #1)
└─ Step 1: HR Manager 🔄 Pending Review (Rev #2) ← Back here!
```

---

## Important Notes

✅ **You can only return to:**
- Reviewers who have **already approved** the transaction
- Reviewers who came **before you** in the workflow
- The **origin department** (always available)

❌ **You cannot return to:**
- Reviewers who haven't reviewed yet (future steps)
- Reviewers who are at the same or later step
- Yourself

🔔 **The previous reviewer will be notified:**
- They'll receive an email notification
- The notification includes your return reason
- They can see it's a resubmission with the revision number

⏰ **Processing time:**
- Your processing time is paused when you return
- Target reviewer's time starts when they receive it
- System tracks effective processing minutes

---

## Testing the Fix

**Test Transaction:** DTN-20260214-00004

**Test Steps:**
1. Login as **Municipal Mayor**
2. Navigate to: `/transactions/reviews/10/review`
3. Select Decision: **Return**
4. Verify dropdown shows:
   - ✅ Return to Origin option
   - ✅ HR Manager option (this was missing before!)
5. Select HR Manager
6. Fill in return reason
7. Submit and verify success

**Expected Result:** ✅ Transaction returns to HR Manager successfully!

---

## Technical Details

### For Developers

**Files Modified:**
1. `resources/views/transactions/reviews/partials/_review_actions.blade.php`
   - Updated query to include reviewers from same revision
   - Added check for `created_at` to determine previous reviewers

2. `app/Actions/TransactionReview/ReturnTransactionAction.php`
   - Updated validation to allow returns within same revision
   - Added `created_at` comparison for same-revision returns

**Query Logic:**
```php
$availableReviewers = $transaction->reviewers()
    ->where('status', 'approved')
    ->where(function($query) use ($reviewer) {
        // Previous revisions
        $query->where('revision_number', '<', $reviewer->revision_number)
              // OR same revision but created earlier
              ->orWhere(function($q) use ($reviewer) {
                  $q->where('revision_number', '=', $reviewer->revision_number)
                    ->where('created_at', '<', $reviewer->created_at);
              });
    })
    ->get();
```

**Validation Logic:**
```php
$isValidTarget = ($targetReviewer->revision_number < $reviewer->revision_number) ||
                ($targetReviewer->revision_number === $reviewer->revision_number && 
                 $targetReviewer->created_at < $reviewer->created_at);
```

---

## Need Help?

If you encounter any issues:
1. Check the test file: `tests/test_return_to_previous_step_DTN_20260214_00004.php`
2. Review the documentation: `docs/RETURN_TO_PREVIOUS_STEP_FIX.md`
3. Contact your system administrator

---

**Last Updated:** February 17, 2026  
**Fix Version:** 1.0  
**Status:** ✅ Verified and Working

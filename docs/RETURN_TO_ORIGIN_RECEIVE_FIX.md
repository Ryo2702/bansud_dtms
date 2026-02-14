# Return to Origin - Receive/Not Received Button Logic Fix

## Date
February 13, 2026

## Transaction
**DTN-20260213-00001**

## Issue Reported
User reported that when a transaction is returned to origin and shows receive/not received buttons, there was an issue with the logic.

## Investigation Summary

### Initial State
- Transaction Code: DTN-20260213-00001
- State: `pending_human_resources_management_office_review`
- Revision Number: 2 (indicating it was returned and resubmitted)
- Current Reviewer: HR Manager (Department ID: 10)
- Reviewer Status: `pending` / Received Status: `pending`
- Iteration Number: 2

### Root Cause Analysis

The receive/not received buttons are controlled by two conditions in `resources/views/transactions/partials/row-actions.blade.php`:

1. **Condition 1 (Line 55)**: For transactions in `returned_to_*` state
2. **Condition 2 (Lines 105-111)**: For resubmitted transactions with pending received_status

### Issue Found

The button conditions were missing department validation. The code allowed ANY Head or Staff from ANY department to confirm receipt, which is a security issue. 

**Original Code (Lines 55-73 and 105-117):**
```blade
@if (str_starts_with($transaction->current_state, 'returned_to_') && (auth()->user()->isHead() || auth()->user()->type === 'Staff') && $currentReviewer)
    {{-- Show buttons --}}
@endif

@if ((auth()->user()->isHead() || auth()->user()->type === 'Staff') && $currentReviewer && $currentReviewer->received_status === 'pending' && $transaction->transaction_status === 'in_progress')
    {{-- Show buttons --}}
@endif
```

This allowed users from ANY department to confirm receipt for ANY transaction.

## Fix Applied

Added department validation to BOTH conditions to ensure only users from the reviewer's department can confirm receipt.

**Fixed Code:**
```blade
@if (str_starts_with($transaction->current_state, 'returned_to_') && (auth()->user()->isHead() || auth()->user()->type === 'Staff') && $currentReviewer && auth()->user()->department_id === $currentReviewer->department_id)
    {{-- Show buttons --}}
@endif

@if ((auth()->user()->isHead() || auth()->user()->type === 'Staff') && $currentReviewer && $currentReviewer->received_status === 'pending' && $transaction->transaction_status === 'in_progress' && auth()->user()->department_id === $currentReviewer->department_id)
    {{-- Show buttons --}}
@endif
```

## Changes Made

### File: `resources/views/transactions/partials/row-actions.blade.php`

**Line 55 - Added department check:**
- Added: `auth()->user()->department_id === $currentReviewer->department_id`

**Line 105 - Added department check:**
- Added: `auth()->user()->department_id === $currentReviewer->department_id`

## Workflow Explanation

### Return to Origin Flow

1. **Transaction Returned to Origin**
   - State changes to: `returned_to_<department>`
   - Creator sees: `[Resubmit]` button
   - Condition 1 triggers: `[Confirm Received]` `[Not Received]` buttons show to reviewer

2. **Creator Resubmits**
   - State changes to: `pending_<department>_review`
   - Revision number incremented
   - New reviewer created with `iteration_number > 1`
   - Reviewer `received_status: 'pending'`

3. **Reviewer Confirms Receipt**
   - Condition 2 triggers: `[Confirm Received]` `[Not Received]` buttons show
   - After clicking `[Confirm Received]`:
     - `received_status` → `'received'`
     - Review timer starts
     - Reviewer can now approve/return the transaction

## Button Visibility Rules

The `[Confirm Received]` and `[Not Received]` buttons are visible when:

✅ User Type: Head OR Staff
✅ User Department: SAME as reviewer's department
✅ User is NOT Admin
✅ Transaction is NOT cancelled
✅ AND either:
  - Transaction state starts with `'returned_to_'` (before resubmission)
  - OR reviewer `received_status === 'pending'` AND transaction `status === 'in_progress'` (after resubmission)

## Security Improvement

**Before Fix:**
- ANY Head/Staff from ANY department could confirm receipt for ANY transaction
- Security risk: Users could interfere with other departments' workflows

**After Fix:**
- ONLY Head/Staff from the REVIEWER'S department can confirm receipt
- Secure: Each department controls only their own workflow steps

## Test Results

All tests passed successfully:

✅ **Test 1**: Button visibility in `returned_to_*` state
✅ **Test 2**: Button visibility after resubmission (`pending_*_review` state)
✅ **Test 3**: Department validation (blocks users from other departments)
✅ **Test 4**: Complete return-to-origin flow simulation

### For Transaction DTN-20260213-00001:
- **Eligible User**: HR Manager (hrmo@example.com) from Human Resources Management Office
- **Buttons Show**: ✅ YES (Condition 2 is TRUE)
- **Security**: ✅ Only users from Department ID 10 can see buttons

## Verification

To verify the fix is working:

1. Log in as **HR Manager** (hrmo@example.com)
2. Navigate to Transactions List
3. Find transaction **DTN-20260213-00001**
4. You should see: `[Confirm Received]` and `[Not Received]` buttons

To verify security:

1. Log in as a Head/Staff from a DIFFERENT department
2. Navigate to Transactions List
3. Find transaction **DTN-20260213-00001**
4. You should NOT see the receive buttons

## Related Files

- `resources/views/transactions/partials/row-actions.blade.php` (Fixed)
- `app/Models/Transaction.php`
- `app/Models/TransactionReviewer.php`
- `app/Http/Controllers/Transaction/TransactionStatusController.php`

## Test Files Created

1. `tests/test_return_origin_logic.php` - Simulates full return-to-origin flow
2. `tests/verify_button_visibility.php` - Validates button visibility for different users
3. `tests/final_return_origin_test.php` - Comprehensive flow verification

## Conclusion

The receive/not received button logic for return-to-origin scenarios is now working correctly with proper department validation. The security issue has been fixed, ensuring that only users from the reviewer's department can confirm receipt of transactions.

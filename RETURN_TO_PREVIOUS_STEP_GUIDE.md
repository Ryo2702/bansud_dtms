# Quick Guide: Return to Previous Step Feature

## For Reviewers

### When to Use
Use "Return to Previous Step" when:
- You need clarification from the previous reviewer
- The previous step's output is incomplete or incorrect
- You discover issues that should have been caught in the previous step
- Additional information is needed from the previous department

### How to Use

1. **Open the transaction for review**
   - Navigate to "My Reviews" tab
   - Click "Review" on the transaction

2. **Scroll to "Return to Previous Step" section**
   - Section has yellow/warning border
   - Only visible if not at first step

3. **Select Return Category**
   Required categories:
   - Missing Information
   - Requires Clarification
   - Incorrect Documents
   - Needs Correction
   - Additional Review Needed
   - Other

4. **Enter Return Reason**
   - Be specific and clear
   - Explain what needs to be addressed
   - Help the previous reviewer understand the issue

5. **Click "Return to Previous Step"**
   - Confirm the action
   - Your process timer will automatically pause
   - Previous reviewer will be notified

### What Happens Next

1. **Your Status**: Changed to "Returned to Previous"
2. **Your Timer**: Paused until transaction returns to you
3. **Previous Reviewer**: Gets notification and new pending review
4. **Transaction Flow**: 
   - Previous reviewer receives → reviews → processes
   - Transaction comes back to you
   - You receive notification
   - You must mark as "Received"
   - Your timer automatically resumes
   - You can complete your review

## For Administrators

### Monitoring Returns

**Check Return Statistics**:
```sql
SELECT 
    d.name as department,
    COUNT(*) as return_count,
    tr.return_reason_category,
    COUNT(*) as category_count
FROM transaction_reviewers tr
JOIN departments d ON tr.department_id = d.id
WHERE tr.status = 'returned'
AND tr.return_type = 'return_to_previous'
GROUP BY d.name, tr.return_reason_category
ORDER BY return_count DESC;
```

**Find Transactions in Return Loop**:
```sql
SELECT 
    t.transaction_code,
    t.workflow_id,
    tr.reviewer_id,
    tr.status,
    tr.return_reason,
    tr.created_at
FROM transactions t
JOIN transaction_reviewers tr ON t.id = tr.transaction_id
WHERE tr.status IN ('returned', 'pending')
AND tr.return_type = 'return_to_previous'
ORDER BY t.id, tr.created_at DESC;
```

### Process Timer Analysis

**Check Effective Processing Time**:
- View `actual_processing_minutes` - Total time including pauses
- View `total_paused_minutes` - Time paused during returns
- Calculate: `effective_time = actual_processing_minutes - total_paused_minutes`

**Pause History**:
```json
[
  {
    "paused_at": "2026-02-05 10:30:00",
    "resumed_at": "2026-02-05 14:45:00",
    "duration_minutes": 255,
    "reason": "returned"
  }
]
```

## Status Reference

| Status | Meaning | Can Review? | Timer State |
|--------|---------|-------------|-------------|
| pending | Awaiting review | Yes (after receive) | Not started |
| returned | Waiting for previous step | No | Paused |
| approved | Completed approval | No | Stopped |

## Notifications

### Previous Reviewer Receives:
- **Subject**: "Transaction Returned to You"
- **Content**: Transaction code, returner name/department, return reason
- **Action**: Review → Mark Received → Process → Approve/Reject

### Transaction Creator Receives:
- **Subject**: "Transaction Update: Returned to Previous Step"
- **Content**: Transaction code, which departments involved
- **Action**: Monitor progress (no action required)

## Troubleshooting

### "Cannot return to previous step" Error
**Cause**: You're at the first step  
**Solution**: Use "Rejection/Resubmission" path instead to return to creator

### "Must be marked as received before you can return it" Error
**Cause**: You haven't marked the transaction as received yet  
**Solution**: Go to transaction, mark as "Received", then return

### Timer not resuming
**Cause**: Transaction not marked as received after return  
**Solution**: Mark transaction as "Received" - timer will auto-resume

### Previous reviewer not notified
**Check**: 
1. Previous reviewer has valid email
2. Notification settings enabled
3. Check notification logs in database

## Best Practices

### For Reviewers
1. **Be Specific**: Clearly explain what's needed in return reason
2. **Early Detection**: Return early if you spot issues
3. **Communication**: Consider contacting the previous reviewer directly
4. **Documentation**: Reference specific documents or sections needed

### For Departments
1. **Standard Checklists**: Create department-specific checklists
2. **Common Issues**: Document frequent return reasons
3. **Training**: Train staff on common mistakes to reduce returns
4. **Metrics**: Track return rates to identify process improvements

### For Workflow Owners
1. **Return Rates**: Monitor which steps have high return rates
2. **Process Review**: High return rates indicate process issues
3. **Training Needs**: Identify departments needing additional training
4. **Step Refinement**: Consider adding validation steps

## API / Programmatic Access

### Return to Previous Step
```php
POST /transactions/reviews/{reviewer_id}/return-previous
```

**Request Body**:
```json
{
    "return_reason": "Missing signature on page 3",
    "return_reason_category": "missing_information"
}
```

**Response** (Success):
```json
{
    "success": true,
    "message": "Transaction returned to previous step. The previous reviewer has been notified."
}
```

## Performance Impact

- **Database**: 1 new transaction_reviewer record per return
- **Notifications**: 2-3 notifications per return (previous reviewer, creator, email)
- **Processing**: Minimal overhead (< 100ms per return action)
- **Storage**: Pause history stored as JSON (~500 bytes per return cycle)

## Security

- **Authorization**: Only assigned reviewer can return their transaction
- **Validation**: Must be in "pending" status and "received"
- **Audit Trail**: All returns logged in transaction_logs table
- **Data Integrity**: Foreign key constraints prevent orphaned records

---

**Need Help?**  
Contact System Administrator or refer to RETURN_TO_PREVIOUS_STEP_IMPLEMENTATION.md for technical details.

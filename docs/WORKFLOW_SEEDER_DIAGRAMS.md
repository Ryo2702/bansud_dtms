# Workflow Seeder - Visual Diagrams

## Leave Application Workflow

```
┌─────────────────────────────────────────────────────────────────────────┐
│                     LEAVE APPLICATION WORKFLOW                         │
├─────────────────────────────────────────────────────────────────────────┤
│                                                                         │
│  EMPLOYEE SUBMITS                                                       │
│       ↓                                                                 │
│  ┌──────────────────────────────────────────────────────────────┐      │
│  │ STEP 1: HRMO Review & Validation (30 min)                   │      │
│  │ Department: HRMO                                             │      │
│  │ Action: Validate leave credits and eligibility              │      │
│  │ Docs: Leave Form, Employee Record, Leave Card               │      │
│  │ Status: VALIDATE (proceed on approval)                      │      │
│  │ ✓ Can Return From Here                                      │      │
│  └──────────────────────────────────────────────────────────────┘      │
│       ↓                                                                 │
│  ┌──────────────────────────────────────────────────────────────┐      │
│  │ STEP 2: Department Head Approval (30 min)                  │      │
│  │ Department: Department Head / Manager                       │      │
│  │ Action: Approve based on workload impact                    │      │
│  │ Docs: HRMO-validated form, Department Schedule              │      │
│  │ Status: APPROVE (decision required)                         │      │
│  │ Remarks: Required ✓                                         │      │
│  │ ✓ Can Return From Here                                      │      │
│  └──────────────────────────────────────────────────────────────┘      │
│       ↓                                                                 │
│  ┌──────────────────────────────────────────────────────────────┐      │
│  │ STEP 3: Budget Verification (30 min)                        │      │
│  │ Department: Budget and Management Office                    │      │
│  │ Action: Verify budget allocation for leave benefits         │      │
│  │ Docs: Approved application, Budget Certificate              │      │
│  │ Status: VALIDATE (proceed on verification)                  │      │
│  │ ✓ Can Return From Here                                      │      │
│  └──────────────────────────────────────────────────────────────┘      │
│       ↓                                                                 │
│  ┌──────────────────────────────────────────────────────────────┐      │
│  │ STEP 4: Mayor Final Approval (30 min)                       │      │
│  │ Department: Mayor's Office                                  │      │
│  │ Action: Final authorization                                 │      │
│  │ Docs: All approvals, Finance certification                  │      │
│  │ Status: APPROVE (final decision)                            │      │
│  │ ✗ Cannot Return From Here (final step)                      │      │
│  └──────────────────────────────────────────────────────────────┘      │
│       ↓                                                                 │
│  ✓ APPROVED / LEAVE AUTHORIZED                                         │
│                                                                         │
├─────────────────────────────────────────────────────────────────────────┤
│ TOTAL TIME: 2 hours (30+30+30+30 min)                                  │
│ RETURNS: Up to 3 times allowed                                         │
│ TIME CALC: Office days (08:00-17:00)                                   │
│ THRESHOLDS: Beyond 3h (orange) | Overdue 4h (red)                      │
└─────────────────────────────────────────────────────────────────────────┘
```

## Terminal Leave Workflow

```
┌──────────────────────────────────────────────────────────────────────────┐
│                      TERMINAL LEAVE WORKFLOW                            │
│                     (SEPARATION/RETIREMENT)                             │
├──────────────────────────────────────────────────────────────────────────┤
│                                                                          │
│  EMPLOYEE SUBMITS RESIGNATION/RETIREMENT                                │
│       ↓                                                                  │
│  ┌────────────────────────────────────────────────────────────────┐     │
│  │ STEP 1: HRMO Initial Review & Separation (120 min)            │     │
│  │ Department: HRMO                                              │     │
│  │ Action: Comprehensive separation processing                   │     │
│  │ Docs: Resignation, Personnel File, Leave Balance,             │     │
│  │        Separation Computation, Clearance Checklist            │     │
│  │ Remarks: Required ✓                                           │     │
│  │ ✓ Can Return From Here                                        │     │
│  └────────────────────────────────────────────────────────────────┘     │
│       ↓                                                                  │
│  ┌────────────────────────────────────────────────────────────────┐     │
│  │ STEP 2: Accounting Audit & Financial (120 min)                │     │
│  │ Department: Office of Municipal Accountant                    │     │
│  │ Action: Comprehensive financial audit                         │     │
│  │ Docs: HRMO Report, Financial Records,                          │     │
│  │        Loan Records, Treasurer Clearance                      │     │
│  │ Remarks: Required ✓ (audit findings)                          │     │
│  │ ✓ Can Return From Here                                        │     │
│  └────────────────────────────────────────────────────────────────┘     │
│       ↓                                                                  │
│  ┌────────────────────────────────────────────────────────────────┐     │
│  │ STEP 3: Office Clearance & Asset Verification (60 min)        │     │
│  │ Department: General Services Office (GSO)                     │     │
│  │ Action: Equipment return and property clearance               │     │
│  │ Docs: Clearance Form, Equipment List, Property Return Docs    │     │
│  │ ✓ Can Return From Here                                        │     │
│  └────────────────────────────────────────────────────────────────┘     │
│       ↓                                                                  │
│  ┌────────────────────────────────────────────────────────────────┐     │
│  │ STEP 4: Mayor Final Separation Approval (60 min)              │     │
│  │ Department: Mayor's Office                                    │     │
│  │ Action: Authorize separation and benefit disbursement         │     │
│  │ Docs: Complete clearance package with all approvals           │     │
│  │ ✗ Cannot Return From Here (final step)                        │     │
│  └────────────────────────────────────────────────────────────────┘     │
│       ↓                                                                  │
│  ✓ SEPARATION AUTHORIZED / BENEFITS APPROVED FOR DISBURSEMENT            │
│                                                                          │
├──────────────────────────────────────────────────────────────────────────┤
│ TOTAL TIME: 8 hours (120+120+60+60 min) - Complex workflow              │
│ RETURNS: Up to 5 times (more complex process)                           │
│ TIME CALC: Office days (08:00-17:00)                                    │
│ THRESHOLDS: Beyond 10h (orange) | Overdue 12h (red)                     │
└──────────────────────────────────────────────────────────────────────────┘
```

## Travel Order Workflow

```
┌───────────────────────────────────────────────────────────────────────────┐
│                    TRAVEL ORDER WORKFLOW                                 │
│                 (AUTHORIZATION & FUND DISBURSEMENT)                      │
├───────────────────────────────────────────────────────────────────────────┤
│                                                                           │
│  EMPLOYEE SUBMITS TRAVEL REQUEST                                         │
│       ↓                                                                   │
│  ┌─────────────────────────────────────────────────────────────────┐     │
│  │ STEP 1: HR Completeness Review (30 min)                        │     │
│  │ Department: HRMO                                               │     │
│  │ Action: Verify documentation completeness                     │     │
│  │ Docs: Travel Request, Itinerary, Traveler Info, ID            │     │
│  │ ✓ Can Return From Here                                         │     │
│  └─────────────────────────────────────────────────────────────────┘     │
│       ↓                                                                   │
│  ┌─────────────────────────────────────────────────────────────────┐     │
│  │ STEP 2: Budget Availability Verification (30 min)              │     │
│  │ Department: Budget and Management Office                       │     │
│  │ Action: Verify budget allocation for travel                   │     │
│  │ Docs: HR Request, Cost Estimate, Budget Cert, Program Code    │     │
│  │ Remarks: Required ✓ (budget availability)                     │     │
│  │ ✓ Can Return From Here                                         │     │
│  └─────────────────────────────────────────────────────────────────┘     │
│       ↓                                                                   │
│  ┌─────────────────────────────────────────────────────────────────┐     │
│  │ STEP 3: Department Head Approval (30 min)                      │     │
│  │ Department: Department Head / Manager                          │     │
│  │ Action: Approve travel based on business necessity             │     │
│  │ Docs: Budget-approved request, Trip Justification              │     │
│  │ Remarks: Required ✓ (business purpose)                         │     │
│  │ ✓ Can Return From Here                                         │     │
│  └─────────────────────────────────────────────────────────────────┘     │
│       ↓                                                                   │
│  ┌─────────────────────────────────────────────────────────────────┐     │
│  │ STEP 4: Mayor Final Approval (30 min)                          │     │
│  │ Department: Mayor's Office                                     │     │
│  │ Action: Final authorization for official travel                │     │
│  │ Docs: All required approvals                                   │     │
│  │ ✓ Can Return From Here                                         │     │
│  └─────────────────────────────────────────────────────────────────┘     │
│       ↓                                                                   │
│  ┌─────────────────────────────────────────────────────────────────┐     │
│  │ STEP 5: Finance Processing & Disburse (30 min)                 │     │
│  │ Department: Municipal Treasurer                                │     │
│  │ Action: Process fund disbursement                              │     │
│  │ Docs: Approved Order, Disbursement Voucher, Fund Auth          │     │
│  │ Status: CERTIFY (final certification)                          │     │
│  │ ✗ Cannot Return From Here (final step)                         │     │
│  └─────────────────────────────────────────────────────────────────┘     │
│       ↓                                                                   │
│  ✓ TRAVEL AUTHORIZED / FUNDS DISBURSED                                   │
│                                                                           │
├───────────────────────────────────────────────────────────────────────────┤
│ TOTAL TIME: 2.5 hours (30+30+30+30+30 min)                               │
│ RETURNS: Up to 3 times allowed                                           │
│ TIME CALC: Office days (08:00-17:00)                                     │
│ THRESHOLDS: Beyond 4h (orange) | Overdue 5h (red)                        │
└───────────────────────────────────────────────────────────────────────────┘
```

## Step Approval Types Explained

### VALIDATE
- ✓ Validates information/eligibility
- ⊘ Not a final approval decision
- → Proceed on validation completion
- **Examples**: HRMO validation, Budget verification, Accounting audit

### APPROVE
- ✓ Makes approval decision
- ⊘ Responsible for accepting/rejecting
- → Remarks may be required
- **Examples**: Department head, Mayor approvals

### CERTIFY
- ✓ Final certification/authorization
- ⊘ Last step in workflow
- → Legally binding completion
- **Examples**: Final disbursement authorization

## Department Codes in Workflows

```
HRMO  → Human Resources Management Office
ACCT  → Office of Municipal Accountant
MAYOR → Office of the Mayor
TREAS → Municipal Treasurer
BUDGET→ Budget and Management Office
GSO   → General Services Office
```

## Return Flow Example

```
Leave Application with return:

❌ REJECTED AT STEP 2 (Dept Head)
        ↓
    [Employee can choose]
        ↙           ↘
  Return to       Return to
   Step 1         Originator
   (HRMO)         (Resubmit)
        ↓              ↓
   Re-review ← RE-INITIATE PROCESS
        ↓
   ✓ APPROVED AT STEP 2
```

## Time Flow Example (Leave Application)

```
Timeline (Office Days 08:00-17:00):

DAY 1:  
08:00 → 08:30  [HRMO: 30 min validation]
08:30 → 09:00  [Dept Head: 30 min approval]

DAY 2:  
09:00 → 09:30  [Budget: 30 min verification]
09:30 → 10:00  [Mayor: 30 min final approval]

✓ COMPLETED in 2 hours (actual time depends on processing delays)
⚠️ Beyond Processing at 3 hours (turns orange)
🔴 Overdue at 4 hours (turns red)
```

## Document Attachment Points

```
Leave Application Workflow:

Step 1: HRMO Review
  ├─ Attach: Leave Request Form
  ├─ Attach: Employee Record  
  └─ Attach: Leave Card

Step 2: Department Head Approval
  ├─ Reference: HRMO Validation results
  └─ Attach: Department Schedule

Step 3: Budget Verification
  ├─ Reference: Approved Application
  └─ Attach: Budget Certificate

Step 4: Mayor Approval
  ├─ Review: All previous approvals
  └─ Reference: Finance Certification
```

## Configuration Matrix

| Setting | Leave App | Terminal | Travel |
|---------|-----------|----------|--------|
| Steps | 4 | 4 | 5 |
| Total Time | 2h | 8h | 2.5h |
| Beyond Threshold | 3h | 10h | 4h |
| Overdue Threshold | 4h | 12h | 5h |
| Max Returns | 3 | 5 | 3 |
| Complexity | Simple | Complex | Complex |
| Return to Originator | ✓ | ✓ | ✓ |
| Return to Step | ✓ | ✓ | ✓ |

---

For detailed information, see:
- `/docs/WORKFLOW_SEEDER.md` - Full documentation
- `/docs/WORKFLOW_SEEDER_QUICK_REFERENCE.md` - Quick reference
- `/database/seeders/WorkflowSeeder.php` - Source code

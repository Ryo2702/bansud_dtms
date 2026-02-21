# Workflow Seeder Quick Reference

## What Gets Created

Three LGU workflows with steps, processing times, and document requirements:

### Leave Application (4 Steps)
- HRMO Review → Department Head Approval → Budget Verification → Mayor Approval
- **Total Time**: 2 hours (30 min each step)
- **Returns Allowed**: Yes, up to 3 times

### Terminal Leave (4 Steps)
- HRMO Separation → Accounting Audit → Office Clearance → Mayor Approval
- **Total Time**: 8 hours (120+120+60+60 min)
- **Returns Allowed**: Yes, up to 5 times (more complex)

### Travel Order (5 Steps)
- HR Review → Budget Verification → Dept Head Approval → Mayor Approval → Finance Disburse
- **Total Time**: 2.5 hours (30 min each step)
- **Returns Allowed**: Yes, up to 3 times

## Key Features

✅ **Multi-level Approvals**: 4-5 steps per workflow
✅ **Department Routing**: Automatic routing to appropriate departments
✅ **Processing Times**: Configured for each step
✅ **Document Requirements**: Listed for each step
✅ **Return Management**: Support for returns to originator or specific steps
✅ **Business Hours Aware**: Office days calculation (08:00-17:00)
✅ **Remarks**: Required at critical steps

## Database Tables Affected

- `workflows` - 3 new records
- `workflow_steps` - 13 new records (4+4+5)

## Dependencies

**Must run BEFORE this seeder**:
1. DepartmentSeeder (creates HRMO, BUDGET, MAYOR, ACCT, TREAS, GSO)
2. TransactionTypeSeeder (creates Leave Application, Travel Order types)

**Automatically runs with**:
- `php artisan db:seed` (full database seed)
- `php artisan migrate:fresh --seed`

## Run Commands

```bash
# Run with other seeders
php artisan db:seed

# Run only workflows
php artisan db:seed --class=WorkflowSeeder

# Fresh database with all seeds
php artisan migrate:fresh --seed

# Clear caches after running
php artisan view:clear && php artisan config:clear
```

## Verify Creation

```bash
# Check in tinker
php artisan tinker

>>> App\Models\Workflow::count()  # Should return 3
3

>>> App\Models\WorkflowStep::count()  # Should return 13
13

>>> App\Models\Workflow::with('steps')->get()->map(fn($w) => $w->steps->count())
# Should show: [4, 4, 5]
```

## Workflow Details

### Leave Application
| Step | Dept | Duration | Type | Returns? |
|------|------|----------|------|----------|
| 1 | HRMO | 30 min | Validate | ✓ |
| 2 | Dept Head | 30 min | Approve | ✓ |
| 3 | Budget | 30 min | Validate | ✓ |
| 4 | Mayor | 30 min | Approve | ✗ |

### Terminal Leave
| Step | Dept | Duration | Type | Returns? |
|------|------|----------|------|----------|
| 1 | HRMO | 120 min | Validate | ✓ |
| 2 | Accounting | 120 min | Validate | ✓ |
| 3 | GSO | 60 min | Validate | ✓ |
| 4 | Mayor | 60 min | Approve | ✗ |

### Travel Order
| Step | Dept | Duration | Type | Returns? |
|------|------|----------|------|----------|
| 1 | HRMO | 30 min | Validate | ✓ |
| 2 | Budget | 30 min | Validate | ✓ |
| 3 | Dept Head | 30 min | Approve | ✓ |
| 4 | Mayor | 30 min | Approve | ✓ |
| 5 | Treasurer | 30 min | Certify | ✗ |

## Document Requirements Per Step

### Leave Application
- **Step 1**: Leave Request Form, Employee Record, Leave Card
- **Step 2**: HR-validated request, Department Schedule
- **Step 3**: Approved Application, Budget Certificate
- **Step 4**: Complete approvals, Finance Certification

### Terminal Leave
- **Step 1**: Resignation/Retirement, Personnel File, Leave Balance, Separation Computation, Clearance List
- **Step 2**: HRMO Report, Financial Records, Loan Records, Treasurer Clearance
- **Step 3**: Clearance Form, Equipment List, Property Return
- **Step 4**: Complete clearance package with all approvals

### Travel Order
- **Step 1**: Travel Request, Itinerary, Traveler Info, ID
- **Step 2**: HR-validated request, Cost Estimate, Budget Certificate, Program Code
- **Step 3**: Budget-approved request, Trip Justification
- **Step 4**: All approvals from previous steps
- **Step 5**: Fully approved order, Disbursement Voucher, Fund Transfer Auth

## Configuration Options

All workflows configured with:
- ✓ Return to originator enabled
- ✓ Return to specific step enabled
- ✓ Office days time calculation
- ✓ Business hours: 08:00 - 17:00
- ✓ Active status (not archived)

## Processing Time Thresholds

### Leave Application
- Expected: 2 hours
- Beyond Processing: 3 hours (turns orange)
- Overdue: 4 hours (turns red)

### Terminal Leave
- Expected: 8 hours
- Beyond Processing: 10 hours
- Overdue: 12 hours

### Travel Order
- Expected: 2.5 hours
- Beyond Processing: 4 hours
- Overdue: 5 hours

## Common Issues & Solutions

**Workflows not created**:
- Verify DepartmentSeeder ran first
- Check TransactionType "Leave Application" exists
- Ensure database is clean (use `php artisan migrate:fresh`)

**Steps not visible in workflow**:
- Clear cache: `php artisan view:clear`
- Refresh browser/reload application
- Check workflow steps count: `Workflow::find('TS0001')->steps->count()`

**Wrong departments assigned**:
- Verify department codes exist
- Check departments have correct codes (HRMO, BUDGET, MAYOR, etc.)
- Update seeder if department codes differ

## Customization

See full documentation in `/docs/WORKFLOW_SEEDER.md` for:
- Modifying processing times
- Adding/removing steps
- Changing department routing
- Adding more documents
- Creating new workflows

## File Location

- **Seeder**: `database/seeders/WorkflowSeeder.php`
- **Documentation**: `docs/WORKFLOW_SEEDER.md`
- **Called from**: `database/seeders/DatabaseSeeder.php`

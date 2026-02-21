# Workflow Seeder Documentation

## Overview

The `WorkflowSeeder` creates three pre-configured LGU (Local Government Unit) workflows for common internal department transactions:

1. **Leave Application** - Standard employee leave requests
2. **Terminal Leave** - Comprehensive separation/retirement processing
3. **Travel Order** - Official travel authorization and fund disbursement

## Workflows Created

### 1. Leave Application Workflow

**Purpose**: Standard leave request processing with multi-level approvals

**Processing Time**: 2 hours (120 minutes expected, 3 hours beyond processing, 4 hours overdue)

**Steps**:
| Step # | Department | Name | Time | Type | Required Docs |
|--------|-----------|------|------|------|---------------|
| 1 | HRMO | HRMO Review and Validation | 30 min | Validate | Leave Request Form, Employee Record, Leave Card |
| 2 | Department Head | Department Head Approval | 30 min | Approve | Leave Request + HRMO, Dept Schedule |
| 3 | Budget Office | Finance Verification | 30 min | Validate | Approved Application, Budget Cert |
| 4 | Mayor | Mayor Approval | 30 min | Approve | All Approvals, Finance Cert |

**Configuration**:
```php
'classification' => 'simple',
'allow_return_to_originator' => true,
'allow_return_to_specific_step' => true,
'max_return_count' => 3,
'time_calculation_method' => 'office_days',
'business_hours_start' => '08:00',
'business_hours_end' => '17:00',
```

### 2. Terminal Leave Workflow

**Purpose**: Complex separation/retirement processing with comprehensive clearance

**Processing Time**: 8 hours (480 minutes expected, 10 hours beyond, 12 hours overdue)

**Classification**: Complex (involves multiple departments and financial audits)

**Steps**:
| Step # | Department | Name | Time | Type | Required Docs |
|--------|-----------|------|------|------|---------------|
| 1 | HRMO | HRMO Initial Review and Separation | 120 min | Validate | Resignation, Personnel File, Leave Balance, Separation Computation, Clearance List |
| 2 | Accounting | Accounting Audit and Financial Verification | 120 min | Validate | HRMO Report, Financial Records, Loan Records, Treasurer Clearance |
| 3 | GSO | Office Clearance and Asset Verification | 60 min | Validate | Clearance Form, Equipment List, Property Return |
| 4 | Mayor | Mayor Final Separation Approval | 60 min | Approve | Complete Clearance Package, All Approvals |

**Configuration**:
```php
'classification' => 'complex',
'allow_return_to_originator' => true,
'allow_return_to_specific_step' => true,
'max_return_count' => 5,
'time_calculation_method' => 'office_days',
```

**Key Features**:
- Higher return count (5 vs 3) due to complexity
- Longer processing time to allow thorough clearance
- Multi-department coordination (HRMO, Accounting, GSO, Mayor)
- Remark requirements at critical audit steps

### 3. Travel Order Workflow

**Purpose**: Official travel authorization with budget verification and fund disbursement

**Processing Time**: 2.5 hours (150 minutes expected, 4 hours beyond, 5 hours overdue)

**Classification**: Complex (involves multiple approvals and financial processing)

**Steps**:
| Step # | Department | Name | Time | Type | Required Docs |
|--------|-----------|------|------|------|---------------|
| 1 | HRMO | HR Completeness Review | 30 min | Validate | Travel Request, Itinerary, Traveler Info, ID |
| 2 | Budget | Budget Availability Verification | 30 min | Validate | Request + HR Review, Cost Estimate, Budget Cert, Code |
| 3 | Dept Head | Department Head Approval | 30 min | Approve | Request + Budget Approval, Trip Justification |
| 4 | Mayor | Mayor Final Approval | 30 min | Approve | Approved Request, All Approvals |
| 5 | Treasurer | Finance Processing and Disbursement | 30 min | Certify | Approved Order, DV, Fund Transfer Auth |

**Configuration**:
```php
'classification' => 'complex',
'expected_processing_time' => 150,
'allow_return_to_originator' => true,
'allow_return_to_specific_step' => true,
'max_return_count' => 3,
```

**Key Features**:
- Five-step process ensuring budget clearance before approval
- Finance (Treasurer) as final step for fund disbursement
- "Certify" approval type for final treasurer step
- Multi-level department head approval

## Common Features Across All Workflows

### Time Calculation
- **Method**: `office_days` (respects business hours, weekends, holidays)
- **Business Hours**: 08:00 - 17:00 (8 AM to 5 PM)
- **Configuration**: Customizable per workflow

### Return Rules
All workflows support:
- **Return to Originator**: Employees can request return to initial submitter
- **Return to Specific Step**: Can return to any approved previous step
- **Max Return Count**: 3-5 returns depending on complexity
- **Can Return From**: All steps except final approval step

### Approval Types
- **Validate**: Review/verification without final approval
- **Approve**: Final decision-making approval
- **Certify**: Final certification/authorization

### Document Tracking
Each step includes `required_documents` array specifying:
- Core required documents
- Dependencies (e.g., "With HRMO Validation")
- Certification requirements
- Supporting documentation needed

## Database Dependencies

The seeder requires:
1. **Departments** (via DepartmentSeeder):
   - HRMO (Human Resources Management Office)
   - BUDGET (Budget and Management Office)
   - MAYOR (Office of the Mayor)
   - ACCT (Office of the Municipal Accountant)
   - TREAS (Office of the Municipal Treasurer)
   - GSO (General Services Office)

2. **Transaction Types** (via TransactionTypeSeeder):
   - Leave Application
   - Travel Order

3. **Document Tags** (optional, for document linking):
   - Tags are available but not automatically linked in this seeder

## Execution Order

In `DatabaseSeeder.php`, the call order is:
```php
$this->call(DepartmentSeeder::class);      // Departments must exist first
$this->call(DocumentTagSeeder::class);     // Tags for reference
$this->call(TransactionTypeSeeder::class); // Transaction types must exist
$this->call(WorkflowSeeder::class);        // Creates workflows with references
```

## Running the Seeder

### Run All Seeders
```bash
php artisan db:seed
```

### Run Only Workflows
```bash
php artisan db:seed --class=WorkflowSeeder
```

### Run with Fresh Database
```bash
php artisan migrate:fresh --seed
php artisan migrate:fresh --seed --class=WorkflowSeeder
```

### Clear Cache After Changes
```bash
php artisan view:clear
php artisan config:clear
php artisan route:clear
```

## Workflow Structure

### Workflow Model
- Uses string ID with format `TS####` (e.g., TS0001)
- Generated automatically via model boot method
- References transaction types
- Contains processing time configurations

### WorkflowStep Model
- Linked to workflows via foreign key
- Ordered by `step_number`
- Contains department routing
- Includes approval configuration
- Specifies required documents

### Key Relationships
```
Workflow (1) ←→ (Many) WorkflowStep
       ↓
TransactionType
       ↓
Department (each step)
       ↓
DocumentTag (for required documents)
```

## Customization Guide

### To Modify Processing Times
Edit the `expected_processing_minutes` in each `WorkflowStep::create()`:
```php
'expected_processing_minutes' => 30, // Change to desired minutes
```

### To Add More Steps
Add another `WorkflowStep::create()` with incremented `step_number`:
```php
WorkflowStep::create([
    'workflow_id' => $workflow->id,
    'step_number' => 5,
    'step_name' => 'New Step Name',
    // ... rest of configuration
]);
```

### To Modify Department Routing
Change the `department_id` reference:
```php
'department_id' => $departments['DIFFERENT_CODE'] ?? $fallbackId,
```

### To Add Document Requirements
Expand the `required_documents` array:
```php
'required_documents' => [
    'Core Document 1',
    'Core Document 2',
    'With Previous Approval Reference',
    'Certification from Department'
],
```

## Validation Checks

The seeder includes safety checks:
1. Verifies transaction types exist before creating workflows
2. Checks department IDs are available
3. Gracefully skips workflow creation if dependencies are missing

## Output Schema

### Workflows Table
```sql
workflows (
  id: string (primary, e.g., 'TS0001'),
  transaction_type_id: integer,
  transaction_name_other: string (nullable),
  description: text,
  classification: enum (simple|complex|highly_technical),
  expected_processing_time: integer (minutes),
  beyond_processing_threshold: integer (minutes),
  overdue_threshold: integer (minutes),
  time_calculation_method: enum (office_days),
  business_hours_start: time,
  business_hours_end: time,
  allow_return_to_originator: boolean,
  allow_return_to_specific_step: boolean,
  max_return_count: integer,
  status: boolean (true=active),
  is_archived: boolean,
  origin_departments: json array
)
```

### Workflow Steps Table
```sql
workflow_steps (
  id: integer (primary),
  workflow_id: string (foreign),
  step_number: integer,
  step_name: string,
  department_id: integer (foreign),
  description: text,
  expected_processing_minutes: integer,
  is_required: boolean,
  is_skippable: boolean,
  can_return_from_here: boolean,
  approval_type: enum (validate|approve|review|certify),
  require_remarks: boolean,
  required_documents: json array
)
```

## Testing the Workflows

### Verify Workflows Created
```bash
php artisan tinker
>>> App\Models\Workflow::count()
3

>>> App\Models\Workflow::with('steps')->get()->map(fn($w) => [
  'name' => $w->transaction_name_other ?? $w->transactionType->name,
  'steps' => $w->steps->count()
])

# Output:
# [
#   ["name" => "Leave Application", "steps" => 4],
#   ["name" => "Terminal Leave", "steps" => 4],
#   ["name" => "Travel Order", "steps" => 5],
# ]
```

### Check Specific Workflow
```bash
php artisan tinker
>>> $w = App\Models\Workflow::with('steps.department')->first()
>>> $w->steps->map(fn($s) => [
  'number' => $s->step_number,
  'name' => $s->step_name,
  'dept' => $s->department->name,
  'time' => $s->expected_processing_minutes
])
```

## Notes

- All workflows are set to `status = true` (active)
- None are archived (`is_archived = false`)
- Return to originator is enabled for all workflows
- Time calculation uses office days (business hours aware)
- Workflows apply to all departments as origin departments
- Document requirements are descriptive (not auto-linked to tags)

## Future Enhancement Ideas

1. **Pre-populate document tags**: Link `required_documents` to actual DocumentTag records
2. **Conditional steps**: Add skip conditions based on employment type/tenure
3. **Notification templates**: Add notification configurations per step
4. **Form field mapping**: Link to dynamic form fields for each workflow
5. **SLA configuration**: Add service level agreements per step
6. **Approval delegation**: Configure who can delegate approvals

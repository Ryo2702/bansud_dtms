# Workflow Seeder - Usage & Integration Guide

## Overview

The `WorkflowSeeder` creates pre-configured workflows in the DTMS system. This guide shows how to use and extend these workflows in your application.

## Quick Start

### 1. Run the Seeder

```bash
# Run all seeders (includes WorkflowSeeder)
php artisan db:seed

# Or run just workflows
php artisan db:seed --class=WorkflowSeeder

# Fresh database with seeds
php artisan migrate:fresh --seed
```

### 2. Verify Workflows Exist

```bash
php artisan tinker

# Check count
>>> App\Models\Workflow::count()
3

# Check workflow names
>>> App\Models\Workflow::all()->pluck('transaction_name_other', 'id')
```

## Using Workflows in Code

### Load a Workflow

```php
// By ID
$workflow = Workflow::find('TS0001');

// By transaction type
$workflow = Workflow::where('transaction_type_id', $leaveAppTypeId)->first();

// With steps loaded
$workflow = Workflow::with('steps.department')->find('TS0001');
```

### Access Workflow Steps

```php
$workflow = Workflow::with('steps')->find('TS0001');

// Iterate steps
foreach ($workflow->steps as $step) {
    echo $step->step_name;      // "HRMO Review and Validation"
    echo $step->department_id;   // 1, 2, 3, etc.
    echo $step->expected_processing_minutes; // 30
}

// Get specific step
$step = $workflow->steps()->where('step_number', 2)->first();

// Required documents for a step
$requiredDocs = $step->required_documents; // array of document names
```

### Display Workflow Steps in UI

```php
@foreach($workflow->steps as $step)
    <div class="workflow-step">
        <h4>{{ $step->step_number }}. {{ $step->step_name }}</h4>
        <p>Department: {{ $step->department->name }}</p>
        <p>Time: {{ $step->expected_processing_minutes }} minutes</p>
        <p>{{ $step->description }}</p>
        
        @if($step->required_documents)
            <strong>Required Documents:</strong>
            <ul>
            @foreach($step->required_documents as $doc)
                <li>{{ $doc }}</li>
            @endforeach
            </ul>
        @endif
    </div>
@endforeach
```

### Get Workflow Details

```php
// Total workflow time
$totalMinutes = $workflow->expected_processing_time;
$hours = $totalMinutes / 60;

// Processing thresholds
echo "Beyond processing: {$workflow->beyond_processing_threshold} minutes";
echo "Overdue: {$workflow->overdue_threshold} minutes";

// Time calculation method
echo "Method: {$workflow->time_calculation_method}"; // "office_days"

// Business hours
echo "Hours: {$workflow->business_hours_start} - {$workflow->business_hours_end}";

// Return rules
echo "Allow return to originator: " . ($workflow->allow_return_to_originator ? "Yes" : "No");
echo "Max returns: {$workflow->max_return_count}";
```

## Creating Transactions with Workflows

### In Controller

```php
<?php

namespace App\Http\Controllers;

use App\Models\Workflow;
use App\Models\Transaction;
use Illuminate\Http\Request;

class TransactionController extends Controller
{
    public function create(Request $request, $workflowId)
    {
        // Get workflow with steps
        $workflow = Workflow::with('steps.department')->findOrFail($workflowId);
        
        return view('transactions.create', [
            'workflow' => $workflow,
            'steps' => $workflow->steps,
        ]);
    }

    public function store(Request $request, $workflowId)
    {
        $workflow = Workflow::findOrFail($workflowId);
        
        // Create transaction
        $transaction = Transaction::create([
            'workflow_id' => $workflow->id,
            'transaction_code' => generateTransactionCode(),
            'origin_department_id' => auth()->user()->department_id,
            'department_id' => $workflow->steps()->first()->department_id,
            'current_workflow_step' => 1,
            'total_workflow_steps' => $workflow->steps()->count(),
            'created_by' => auth()->id(),
        ]);
        
        return redirect()->route('transactions.show', $transaction->id);
    }
}
```

### In Blade Template

```blade
<div class="workflow-selector">
    <h3>Select Workflow Type</h3>
    
    @forelse($workflows as $workflow)
        <div class="workflow-card">
            <h4>{{ $workflow->transaction_type?->name ?? $workflow->transaction_name_other }}</h4>
            <p>{{ $workflow->description }}</p>
            <p class="steps">Steps: {{ $workflow->steps()->count() }}</p>
            <p class="time">Estimated Time: {{ $workflow->expected_processing_time / 60 }} hours</p>
            
            @if($workflow->allow_return_to_originator)
                <span class="badge badge-info">Returns Allowed</span>
            @endif
            
            <a href="{{ route('transactions.create', $workflow->id) }}" class="btn btn-primary">
                Start {{ $workflow->transaction_type?->name }}
            </a>
        </div>
    @empty
        <p>No workflows available</p>
    @endforelse
</div>
```

## Filtering Workflows

### By Status

```php
// Get active workflows only
$active = Workflow::where('status', true)->get();

// Get archived
$archived = Workflow::where('is_archived', true)->get();
```

### By Classification

```php
// Simple workflows
$simple = Workflow::where('classification', 'simple')->get();

// Complex workflows
$complex = Workflow::where('classification', 'complex')->get();

// Highly technical
$technical = Workflow::where('classification', 'highly_technical')->get();
```

### By Time Calculation

```php
// Office days calculation
$officeWorkflows = Workflow::where('time_calculation_method', 'office_days')->get();
```

### Custom Queries

```php
// Workflows with specific step count
$fourStepWorkflows = Workflow::whereHas('steps', function($q) {
    $q->where('step_number', '=', 4);
})->get();

// Workflows routed through specific department
$hrmoWorkflows = Workflow::whereHas('steps', function($q) {
    $q->where('department_id', $hrmoId);
})->get();

// Workflows requiring more than 2 hours
$longWorkflows = Workflow::where('expected_processing_time', '>', 120)->get();
```

## Extending Workflows

### Add New Workflow (after seeder)

```php
// In seeder or command
$workflow = Workflow::create([
    'transaction_type_id' => $typeId,
    'description' => 'Description of workflow',
    'classification' => 'simple',
    'expected_processing_time' => 120,
    'beyond_processing_threshold' => 180,
    'overdue_threshold' => 240,
    'time_calculation_method' => 'office_days',
    'business_hours_start' => '08:00',
    'business_hours_end' => '17:00',
    'allow_return_to_originator' => true,
    'status' => true,
]);

// Add steps
$workflow->steps()->create([
    'step_number' => 1,
    'step_name' => 'Initial Review',
    'department_id' => $deptId,
    'expected_processing_minutes' => 30,
    'approval_type' => 'validate',
    'required_documents' => ['Document 1', 'Document 2'],
]);
```

### Modify Workflow (in migration)

```php
// Update workflow configuration
Schema::table('workflows', function (Blueprint $table) {
    // Add new columns if needed
});

// Then in code or seeder:
$workflow = Workflow::find('TS0001');
$workflow->update([
    'beyond_processing_threshold' => 200,
    'max_return_count' => 5,
]);
```

## Workflow in Transaction Processing

### When Creating Transaction

```php
<?php

namespace App\Services\Transaction;

use App\Models\Workflow;
use App\Models\Transaction;

class TransactionService
{
    public function createFromWorkflow(Workflow $workflow, array $data)
    {
        // Get first step
        $firstStep = $workflow->steps()->first();
        
        $transaction = Transaction::create([
            'workflow_id' => $workflow->id,
            'transaction_code' => $this->generateCode(),
            'origin_department_id' => auth()->user()->department_id,
            'department_id' => $firstStep->department_id,
            'current_state' => "pending_{$firstStep->department->code}",
            'current_workflow_step' => 1,
            'total_workflow_steps' => $workflow->steps()->count(),
            'submitted_at' => now(),
            'due_date' => $this->calculateDueDate($workflow),
            'created_by' => auth()->id(),
        ]);
        
        return $transaction;
    }
    
    public function calculateDueDate(Workflow $workflow)
    {
        // Use workflow thresholds
        $minutes = $workflow->overdue_threshold;
        return now()->addMinutes($minutes);
    }
}
```

### When Moving to Next Step

```php
<?php

namespace App\Services\Transaction;

use App\Models\Transaction;

class StepTransitionService
{
    public function moveToNextStep(Transaction $transaction)
    {
        $currentStep = $transaction->currentStep();
        $nextStep = $transaction->workflow->steps()
            ->where('step_number', $currentStep->step_number + 1)
            ->first();
        
        if (!$nextStep) {
            return $this->completeTransaction($transaction);
        }
        
        // Update transaction
        $transaction->update([
            'current_workflow_step' => $nextStep->step_number,
            'department_id' => $nextStep->department_id,
            'current_state' => "pending_{$nextStep->department->code}",
        ]);
        
        // Create reviewer entry
        $transaction->reviewers()->create([
            'reviewer_id' => $this->getReviewerForDept($nextStep->department_id),
            'status' => 'pending',
        ]);
    }
}
```

## Reporting & Analytics

### Workflow Performance

```php
// Total transactions per workflow
$stats = Workflow::with('transactions')
    ->get()
    ->map(function($w) {
        return [
            'workflow' => $w->transaction_type?->name,
            'count' => $w->transactions()->count(),
            'avg_time' => $w->transactions()->avg('total_processing_minutes'),
        ];
    });

// Overdue transactions
$overdue = Workflow::whereHas('transactions', function($q) {
    $q->where('overall_processing_status', 'overdue');
})->get();

// Workflow utilization
$usage = Workflow::with(['transactions' => function($q) {
    $q->where('created_at', '>=', now()->subMonth());
}])->get();
```

### Steps Performance

```php
// Average time per step
$stepStats = WorkflowStep::with('workflow')
    ->get()
    ->groupBy('workflow_id')
    ->map(function($steps) {
        return $steps->map(function($step) {
            return [
                'step' => $step->step_name,
                'expected' => $step->expected_processing_minutes,
                'department' => $step->department->name,
            ];
        });
    });
```

## Testing Workflows

### In Tests

```php
<?php

namespace Tests\Feature;

use App\Models\Workflow;
use App\Models\Transaction;
use Tests\TestCase;

class WorkflowTest extends TestCase
{
    public function test_workflow_has_steps()
    {
        $workflow = Workflow::find('TS0001');
        $this->assertTrue($workflow->steps()->count() > 0);
    }
    
    public function test_transaction_created_with_workflow()
    {
        $workflow = Workflow::first();
        $transaction = Transaction::create([
            'workflow_id' => $workflow->id,
            // ... other fields
        ]);
        
        $this->assertEquals($workflow->id, $transaction->workflow_id);
    }
    
    public function test_workflow_returns_available()
    {
        $workflow = Workflow::where('allow_return_to_originator', true)->first();
        $this->assertTrue($workflow->allow_return_to_originator);
    }
}
```

### In Tinker

```bash
php artisan tinker

# Get all workflows
>>> App\Models\Workflow::all()

# Get workflow with steps
>>> $w = App\Models\Workflow::with('steps')->first()

# Count steps
>>> $w->steps->count()

# Print step details
>>> $w->steps->each(fn($s) => echo "{$s->step_number}. {$s->step_name}\n")

# Get specific workflow
>>> $leave = App\Models\Workflow::whereHas('transactionType', fn($q) => $q->where('slug', 'leave-application'))->first()

# Check workflow configuration
>>> $leave->expected_processing_time
>>> $leave->classification
>>> $leave->allow_return_to_originator
```

## Common Patterns

### Display Workflow Progress

```blade
@php
    $step = $transaction->current_workflow_step;
    $total = $transaction->total_workflow_steps;
@endphp

<div class="progress">
    <div class="progress-bar" style="width: {{ ($step / $total) * 100 }}%">
        Step {{ $step }} of {{ $total }}
    </div>
</div>

<div class="steps">
    @foreach($transaction->workflow->steps as $s)
        <div class="step {{ $s->step_number <= $step ? 'completed' : 'pending' }}">
            <span class="step-number">{{ $s->step_number }}</span>
            <span class="step-name">{{ $s->step_name }}</span>
            <span class="dept">{{ $s->department->name }}</span>
        </div>
    @endforeach
</div>
```

### Get Department for Current Step

```php
$currentStep = $transaction->workflow->steps()
    ->where('step_number', $transaction->current_workflow_step)
    ->with('department')
    ->first();

$departmentName = $currentStep->department->name;
$departmentHead = $currentStep->department->head;
```

### Check if Step Requires Remarks

```php
$step = $transaction->workflow->steps()->where('step_number', $stepNumber)->first();

if ($step->require_remarks) {
    // Show remarks field in form
    <textarea name="remarks" required></textarea>
}
```

## Troubleshooting

### Workflow Not Found

```php
// Check if workflow exists
$workflow = Workflow::find('TS0001');
if (!$workflow) {
    // Run seeder or check ID
}

// List all workflows
Workflow::all()->pluck('id');
```

### Steps Not Loading

```php
// Ensure relationship is loaded
$workflow = Workflow::with('steps')->find('TS0001');

// Check step count
$workflow->steps()->count();

// List all steps
$workflow->steps()->get()->each(fn($s) => echo $s->step_name);
```

### Department References

```php
// Check departments exist
Department::where('code', 'HRMO')->first();

// Verify department IDs
$workflow->steps()->pluck('department_id')->unique();
```

## Performance Tips

1. **Always use eager loading**:
   ```php
   Workflow::with('steps.department')->find('TS0001');
   ```

2. **Use indexes** (already created in migration):
   - `workflow_id`
   - `step_number`
   - `department_id`

3. **Cache workflows** for high-traffic dashboards:
   ```php
   $workflows = Cache::remember('workflows', 3600, function() {
       return Workflow::with('steps')->get();
   });
   ```

4. **Batch operations**:
   ```php
   $workflows = Workflow::all();
   foreach($workflows as $w) {
       // Use $w->relationshipLoaded() to check cache
   }
   ```

---

For more information:
- See [WORKFLOW_SEEDER.md](./WORKFLOW_SEEDER.md) for full documentation
- See [WORKFLOW_SEEDER_DIAGRAMS.md](./WORKFLOW_SEEDER_DIAGRAMS.md) for visual guides
- See [WORKFLOW_SEEDER_QUICK_REFERENCE.md](./WORKFLOW_SEEDER_QUICK_REFERENCE.md) for quick lookup

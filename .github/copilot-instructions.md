# AI Coding Agent Instructions for DTMS-V2

## Project Overview
DTMS-V2 is a **Laravel 12** Document Tracking Management System for government/organizational workflows with multi-step transaction routing, time tracking, and return/resubmission flows.

## Critical Architecture Patterns

### 1. **Hashids for Public IDs (NEVER expose database IDs)**
- **Always use**: `encodeId($id)` for URLs, route parameters, and client-facing IDs
- **Always decode**: `decodeId($hashid)` when receiving from routes
- **Route binding**: Models use `resolveRouteBinding()` to decode hashids automatically
- **In Blade**: `{{ encodeId($model->id) }}` or `{{ $model->hashId }}`
- **Example**: `/transactions/reviews/Go1yvleA76aDK9Rd5B5mnP4x8qjgJQYp/review` NOT `/transactions/reviews/21/review`

```php
// ✅ Correct
onclick="showModal('{{ encodeId($reviewer->id) }}')"
route('transactions.show', encodeId($transaction->id))

// ❌ Wrong  
onclick="showModal('{{ $reviewer->id }}')"
route('transactions.show', $transaction->id)
```

### 2. **Service-Action-Repository Pattern**
- **Actions** (`app/Actions/`): Single-responsibility business operations (e.g., `ApproveReviewAction`, `ReturnTransactionAction`)
- **Services** (`app/Services/`): Coordinate multiple operations, stateful logic (e.g., `ProcessingTimeService`, `WorkflowEngineService`)
- **Repositories** (`app/Repositories/`): Complex query logic, data access abstraction
- **Controllers**: Thin - validate input, call actions/services, return responses

```php
// ✅ Correct flow
public function approve(Request $request, TransactionReviewer $reviewer) {
    $validated = $request->validate([...]);
    $this->approveAction->execute($reviewer, $request->user(), $validated);
    return back()->with('success', 'Approved');
}

// ❌ Wrong - business logic in controller
public function approve(Request $request, TransactionReviewer $reviewer) {
    $reviewer->status = 'approved';
    $reviewer->save();
    // ... more logic
}
```

### 3. **Time Tracking System** (`docs/PROCESSING_TIME_TRACKING.md`)
**Critical**: Use `system_now()` (NOT `now()` or `Carbon::now()`) - respects system time configuration

**Key principles**:
- `original_started_processing_at`: Set ONCE, never reset (tracks first touch)
- `accumulated_processing_minutes`: Survives returns/resubmissions
- `is_processing_paused`: Pause during returns, resume on resubmission
- Use `ProcessingTimeService` for all time operations

```php
// ✅ Correct
$processingTimeService->startProcessing($reviewer);
$processingTimeService->pauseProcessing($reviewer);
$processingTimeService->resumeProcessing($reviewer);

// ❌ Wrong - direct manipulation breaks tracking
$reviewer->update(['started_processing_at' => system_now()]);
```

### 4. **Revision vs Iteration Numbers**
- **`revision_number`**: Increments on returns (tracks correction cycles)
- **`iteration_number`**: Increments on workflow loops (deprecated for new code)
- **Use `revision_number`** for new return flow logic

### 5. **Transaction State Machine**
States follow pattern: `pending_{department_name}_review`, `returned_to_{department_name}`, `completed`

**Department name sanitization** (critical for state names):
```php
$sanitized = strtolower(str_replace([' ', '/', '-', '&', ',', '.', '(', ')'], '_', trim($name)));
// "Office of the Municipal Mayor" → "office_of_the_municipal_mayor"
```

## Essential Workflows

### Return Flow (New Implementation)
See `docs/RETURN_TO_PREVIOUS_STEP_FIX.md`

1. User selects return target (origin OR previous approved reviewer)
2. `ReturnTransactionAction->execute()` handles logic
3. Creates new reviewer with `revision_number + 1`
4. Sets `selection_type` (`origin`, `previous`, `specific`)
5. Pauses processing time, preserves accumulated minutes

**Key query pattern for available return targets**:
```php
$availableReviewers = $transaction->reviewers()
    ->where('status', 'approved')
    ->where(function($query) use ($reviewer) {
        $query->where('revision_number', '<', $reviewer->revision_number)
              ->orWhere(function($q) use ($reviewer) {
                  $q->where('revision_number', '=', $reviewer->revision_number)
                    ->where('created_at', '<', $reviewer->created_at);
              });
    })
    ->where('id', '!=', $reviewer->id)
    ->get();
```

### Resubmission Detection
Check if reviewer is receiving a returned transaction:
```php
public function isResubmissionFromRejection(): bool {
    if ($this->revision_number > 1) {
        return TransactionReviewer::where('transaction_id', $this->transaction_id)
            ->where('revision_number', $this->revision_number - 1)
            ->whereIn('status', ['returned', 're_submit'])
            ->exists();
    }
    return false;
}
```

### Office Days Time Calculation
**All workflows use `office_days` method** - respects business hours, weekends, holidays

- Business hours: Configurable per workflow (default 08:00-17:00)
- `TimeController::isOfficeDay($date)`: Checks if date is working day
- `isNonWorkingDay($date)`: Helper function (use this in code)

## Common Pitfalls

### ❌ Don't Do This:
1. **Expose raw IDs**: `$reviewer->id` in URLs/routes
2. **Use `now()`**: Use `system_now()` instead
3. **Direct time manipulation**: Always use `ProcessingTimeService`
4. **Reset `original_started_processing_at`**: This field is immutable
5. **Ignore `revision_number`**: New return flows depend on this

### ✅ Do This:
1. **Always encode IDs**: `encodeId($model->id)` for public use
2. **Use service layer**: Actions for operations, Services for coordination
3. **Check resubmission status**: `isResubmissionFromRejection()` before showing UI
4. **Validate return targets**: Check revision numbers and creation timestamps
5. **Clear views after changes**: `php artisan view:clear`

## Development Commands

```bash
# Clear caches (do this after config/view changes)
php artisan view:clear
php artisan config:clear
php artisan route:clear

# Test specific transaction flow
php artisan tinker --execute="
  \$t = App\Models\Transaction::where('transaction_code', 'DTN-XXXXXXX')->first();
  \$t->currentReviewer->isResubmissionFromRejection();
"

# Generate hashid for testing
php artisan tinker --execute="echo encodeId(21);"

# Check route with hashid
php artisan route:list --path=transactions/reviews | grep receive
```

## Key Files for Context

- **Return Logic**: `app/Actions/TransactionReview/ReturnTransactionAction.php`
- **Processing Time**: `app/Services/ProcessingTimeService.php`
- **Time Helpers**: `app/Helpers/TimeHelper.php` (defines `system_now()`)
- **Hashid Helpers**: `app/helpers.php` (`encodeId()`, `decodeId()`)
- **Review Actions View**: `resources/views/transactions/reviews/partials/_review_actions.blade.php`
- **Transaction Model**: `app/Models/Transaction.php` (state machine, relationships)
- **TransactionReviewer Model**: `app/Models/TransactionReviewer.php` (time tracking, status)

## Testing Approach

1. **Use existing transactions**: Query by `transaction_code` in tinker
2. **Check reviewer state**: `status`, `received_status`, `revision_number`
3. **Verify time tracking**: `accumulated_processing_minutes`, `is_processing_paused`
4. **Test return targets**: Query available reviewers before implementing
5. **Validate hashids**: Ensure all URLs use encoded IDs

## Documentation

Extensive feature docs in `docs/` - read before implementing:
- `PROCESSING_TIME_TRACKING.md`: Time system architecture
- `RETURN_TO_PREVIOUS_STEP_FIX.md`: Return flow implementation
- `OFFICE_DAYS_CONFIGURATION.md`: Time calculation details
- `NOTIFICATION_SYSTEM.md`: Notification patterns

## Auth & Permissions

- Roles: `Admin`, `Head`, `Staff`, `User`
- Middleware: `role:Admin`, `permission:manage-transactions`
- Department-based access control (users belong to departments)
- Check with: `auth()->user()->isAdmin()`, `auth()->user()->isHead()`

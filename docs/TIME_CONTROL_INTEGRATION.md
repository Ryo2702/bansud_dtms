# Time Control Module - Integration Guide

## Overview
The Time Control module allows you to manipulate system time for testing transactions and workflows while respecting office days configuration.

## Usage Examples

### 1. Basic Usage

Replace `Carbon::now()` with `system_now()` or `TimeController::now()`:

```php
// Before
$transaction->created_at = Carbon::now();

// After
use App\Services\TimeController;
$transaction->created_at = TimeController::now();

// Or using helper
$transaction->created_at = system_now();
```

### 2. Transaction Model Example

```php
// app/Models/Transaction.php
namespace App\Models;

use App\Services\TimeController;
use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    protected static function boot()
    {
        parent::boot();
        
        static::creating(function ($transaction) {
            $transaction->created_at = TimeController::now();
            $transaction->updated_at = TimeController::now();
        });
    }
    
    public function calculateDeadline($days = 5)
    {
        return TimeController::addOfficeDays($days, $this->created_at);
    }
}
```

### 3. Controller Example

```php
// app/Http/Controllers/TransactionController.php
namespace App\Http\Controllers;

use App\Services\TimeController;
use App\Models\Transaction;

class TransactionController extends Controller
{
    public function store(Request $request)
    {
        $transaction = Transaction::create([
            'title' => $request->title,
            'status' => 'pending',
            'created_at' => TimeController::now(),
            'deadline' => TimeController::addOfficeDays(5),
        ]);
        
        return redirect()->back();
    }
    
    public function checkOverdue()
    {
        $now = TimeController::now();
        
        $overdueTransactions = Transaction::where('deadline', '<', $now)
            ->where('status', '!=', 'completed')
            ->get();
            
        return view('transactions.overdue', compact('overdueTransactions'));
    }
}
```

### 4. Scheduled Task Example

```php
// app/Console/Kernel.php
protected function schedule(Schedule $schedule)
{
    $schedule->call(function () {
        $now = TimeController::now();
        
        // Only run on office days
        if (TimeController::isOfficeDay()) {
            // Send reminders for transactions due today
            Transaction::where('deadline', $now->toDateString())
                ->each(function ($transaction) {
                    // Send reminder notification
                });
        }
    })->daily();
}
```

### 5. Service Class Example

```php
// app/Services/TransactionService.php
namespace App\Services;

use App\Models\Transaction;

class TransactionService
{
    public function calculateProcessingTime(Transaction $transaction)
    {
        $startDate = $transaction->created_at;
        $endDate = $transaction->completed_at ?? TimeController::now();
        
        $officeDays = TimeController::officeDaysBetween($startDate, $endDate);
        
        return [
            'total_days' => $startDate->diffInDays($endDate),
            'office_days' => $officeDays,
            'is_overdue' => $endDate->gt($transaction->deadline),
        ];
    }
    
    public function getNextAvailableReviewDate()
    {
        $now = TimeController::now();
        
        // If today is an office day and before 3 PM, return today
        if (TimeController::isOfficeDay() && $now->hour < 15) {
            return $now;
        }
        
        // Otherwise return next office day
        return TimeController::getNextOfficeDay();
    }
}
```

### 6. Blade Template Example

```blade
{{-- resources/views/transactions/show.blade.php --}}
<div class="transaction-info">
    <p>Created: {{ $transaction->created_at->format('Y-m-d H:i:s') }}</p>
    <p>Current Time: {{ system_now()->format('Y-m-d H:i:s') }}</p>
    
    @if(is_time_overridden())
        <div class="alert alert-warning">
            <i data-lucide="clock"></i>
            <strong>Testing Mode:</strong> System time is currently overridden
        </div>
    @endif
    
    @if(is_office_day())
        <span class="badge badge-success">Office Day</span>
    @else
        <span class="badge badge-secondary">Non-Office Day</span>
    @endif
    
    <p>Next Office Day: {{ next_office_day()->format('Y-m-d') }}</p>
</div>
```

### 7. Notification/Reminder Example

```php
// app/Notifications/TransactionReminderNotification.php
namespace App\Notifications;

use App\Services\TimeController;
use Illuminate\Notifications\Notification;

class TransactionReminderNotification extends Notification
{
    public function shouldSend($notifiable)
    {
        // Only send notifications on office days
        return TimeController::isOfficeDay();
    }
    
    public function toArray($notifiable)
    {
        return [
            'message' => 'Your transaction requires attention',
            'sent_at' => TimeController::now(),
            'deadline' => $this->transaction->deadline,
        ];
    }
}
```

## Configuration

### Setting Office Days

In `config/app.php`:

```php
return [
    // ... other config
    
    // Office days (0 = Sunday, 1 = Monday, ..., 6 = Saturday)
    'office_days' => [1, 2, 3, 4, 5], // Monday to Friday
];
```

## Admin Panel Access

Navigate to: **Admin > Configuration > Time Control**

Features:
- Set custom date and time
- Quick presets (next/previous office day, +3/5 office days, etc.)
- Advance time by minutes/hours/days/weeks
- Reset to real time
- View current time status and office days

## Testing Workflows

### Test Case 1: Test Transaction Deadline

1. Go to Time Control panel
2. Set time to Monday 9:00 AM
3. Create a transaction (deadline will be Friday)
4. Use "Add 5 office days" preset
5. Verify transaction shows as overdue

### Test Case 2: Test Office Hours

1. Set time to Saturday
2. Verify system shows "Non-Office Day"
3. Try creating transactions
4. Check that notifications are not sent

### Test Case 3: Test Processing Time

1. Set time to start of month
2. Create and process transactions
3. Advance time by 1 week
4. Check processing time reports

## Important Notes

⚠️ **Always reset time after testing** using the "Reset to Real Time" button

⚠️ **Time overrides are system-wide** - affects all users and processes

⚠️ **Use only in testing/staging environments** - not recommended for production

⚠️ **Check the orange "TEST" badge** in the sidebar to know if time is overridden

## Troubleshooting

### Time not changing
- Clear cache: `php artisan cache:clear`
- Check if using `Carbon::now()` instead of `TimeController::now()`

### Notifications not working
- Verify office days configuration
- Check if time is set to office day
- Review notification logic for time checks

### Transactions not showing correct dates
- Update models to use `TimeController::now()`
- Check migration timestamps
- Verify database timezone settings

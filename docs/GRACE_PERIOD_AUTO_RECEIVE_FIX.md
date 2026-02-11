# Grace Period Auto-Receive Fix

## Issue
The grace period auto-receive feature was not working. Transactions were showing "Grace Period Expired - Processing..." but were not being automatically received.

## Root Cause
Two issues were identified:

1. **Missing DateTime Casts**: The `TransactionReviewer` model was missing datetime casts for:
   - `forwarded_at`
   - `grace_period_ends_at`
   - `auto_received_at`
   
   This caused the `GracePeriodService::autoReceiveReviewer()` method to fail when trying to call `toDateTimeString()` on string values.

2. **Laravel Scheduler Not Running**: The grace period processing command (`grace-period:process`) is scheduled to run every minute, but the Laravel scheduler wasn't running to execute it.

## Fix Applied

### 1. Fixed TransactionReviewer Model
Added missing datetime and boolean casts to `/app/Models/TransactionReviewer.php`:

```php
protected $casts = [
    // ... existing casts
    'forwarded_at' => 'datetime',
    'grace_period_ends_at' => 'datetime',
    'auto_received_at' => 'datetime',
    'grace_period_minutes' => 'integer',
    'auto_received' => 'boolean',
    // ... other casts
];
```

### 2. Started Laravel Scheduler
The scheduler is now running with:
```bash
php artisan schedule:work
```

## How It Works

1. **Grace Period Set**: When a transaction is forwarded to a reviewer, a grace period is set (default 60 minutes, configurable per workflow/department).

2. **Countdown Display**: The UI shows a countdown timer and auto-receive time.

3. **Automatic Processing**: Every minute, the scheduler runs `grace-period:process` command which:
   - Finds all reviewers with expired grace periods
   - Auto-receives them
   - Sets `received_status` to 'received'
   - Sets `auto_received` to true
   - Starts processing time tracking

4. **UI Updates**: After auto-receive, the grace period column shows "Auto-Received" with timestamp.

## Production Setup

For production environments, you need to set up the Laravel scheduler to run continuously. Choose one of these methods:

### Option 1: Cron Job (Recommended for Production)
Add this to your crontab (`crontab -e`):
```bash
* * * * * cd /path/to/dtms01 && php artisan schedule:run >> /dev/null 2>&1
```

### Option 2: Supervisor (Recommended for Development/Staging)
Use the `schedule:work` command with a process manager like Supervisor:

```ini
[program:dtms01-scheduler]
command=php /path/to/dtms01/artisan schedule:work
autostart=true
autorestart=true
user=www-data
redirect_stderr=true
stdout_logfile=/path/to/dtms01/storage/logs/scheduler.log
```

### Option 3: systemd Service
Create `/etc/systemd/system/dtms01-scheduler.service`:

```ini
[Unit]
Description=DTMS Laravel Scheduler
After=network.target

[Service]
Type=simple
User=www-data
WorkingDirectory=/path/to/dtms01
ExecStart=/usr/bin/php /path/to/dtms01/artisan schedule:work
Restart=always

[Install]
WantedBy=multi-user.target
```

Enable and start:
```bash
sudo systemctl enable dtms01-scheduler
sudo systemctl start dtms01-scheduler
```

## Testing

### Manual Test
Run the grace period processor manually:
```bash
php artisan grace-period:process
```

### Check Scheduler Status
```bash
php artisan schedule:list
```

### View Logs
Check logs for auto-receive activity:
```bash
tail -f storage/logs/laravel.log | grep "auto-received"
```

## Files Changed
- `/app/Models/TransactionReviewer.php` - Added datetime casts
- `/app/Services/GracePeriodService.php` - Already working, just needed proper casts
- `/app/Console/Commands/ProcessGracePeriods.php` - Already working
- `/routes/console.php` - Already had scheduler configured

## Verification
After the fix:
- ✅ Grace period processing command runs without errors
- ✅ Expired grace periods are auto-received
- ✅ UI properly displays "Auto-Received" status
- ✅ Processing time tracking starts automatically
- ✅ Scheduler is running and executing every minute

## Current Status (Feb 11, 2026)
- Scheduler is running via `php artisan schedule:work`
- One transaction was successfully auto-received during testing (ID: 2)
- System is now functioning as intended

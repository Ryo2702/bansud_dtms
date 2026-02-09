# Time Control Module

## 📋 Overview

The Time Control Module is a powerful testing tool that allows administrators to manipulate system time for comprehensive testing of transactions, workflows, and time-dependent features in the DTMS (Document Tracking Management System).

## ✨ Features

- **Custom Time Setting**: Set any specific date and time for testing
- **Quick Presets**: One-click access to common testing scenarios
- **Time Advancement**: Move time forward by minutes, hours, days, or weeks
- **Office Days Integration**: Automatically respects configured office days
- **Office Days Calculation**: Add office days excluding weekends/non-office days
- **Visual Indicators**: Clear UI showing when time is overridden
- **Audit Logging**: All time manipulations are logged for tracking

## 🎯 Use Cases

1. **Transaction Deadline Testing**: Test how the system handles approaching and overdue deadlines
2. **Workflow Timing**: Verify processing time calculations and SLA compliance
3. **Notification System**: Test reminders and alerts at different times
4. **Report Generation**: Verify reports with historical data
5. **Office Hours Logic**: Test behavior on weekends vs office days
6. **Year-End Processing**: Test month/year boundaries

## 🚀 Quick Start

### Access the Module

1. Log in as **Admin**
2. Navigate to **Configuration > Time Control** in the sidebar
3. The panel shows current real time vs system time

### Set Custom Time

1. Enter desired date and time in the form
2. Click **"Set Time"**
3. Verify the orange **"TEST"** badge appears in sidebar

### Use Quick Presets

Click any preset button:
- **Next Office Day (9:00 AM)**: Jump to next office day
- **Previous Office Day (9:00 AM)**: Go back to previous office day
- **+3 Office Days**: Add 3 office days
- **+5 Office Days**: Add 5 office days
- **+1 Week**: Move forward one week

### Advance Time Gradually

1. Select amount (e.g., 2)
2. Select unit (minutes, hours, days, weeks)
3. Click **"Advance Time"**
4. System time moves forward by specified amount

### Reset to Real Time

Click **"Reset to Real Time"** button when done testing

## 📖 Integration Guide

### Replace Carbon::now() Calls

**Before:**
```php
use Carbon\Carbon;

$transaction->created_at = Carbon::now();
```

**After:**
```php
use App\Services\TimeController;

$transaction->created_at = TimeController::now();
// Or use helper:
$transaction->created_at = system_now();
```

### Check Office Days

```php
if (TimeController::isOfficeDay()) {
    // Execute office-day-only logic
}

// Or use helper:
if (is_office_day()) {
    // Execute office-day-only logic
}
```

### Calculate Office Days

```php
// Add 5 office days to today
$deadline = TimeController::addOfficeDays(5);

// Calculate office days between dates
$days = TimeController::officeDaysBetween($startDate, $endDate);
```

### Get Next Office Day

```php
$nextOfficeDay = TimeController::getNextOfficeDay();
```

## 🎨 Visual Indicators

### Sidebar Badge
When time is overridden, an orange **"TEST"** badge appears next to "Time Control" in the sidebar.

### Status Cards
- **Real System Time**: Blue border - shows actual server time
- **Current System Time**: 
  - Green border = Real time (not overridden)
  - Orange border = Overridden time

### Office Days Display
- Green badges = Office days (active)
- Gray badges = Non-office days (inactive)

## ⚙️ Configuration

### Office Days Setup

Edit `config/app.php`:

```php
return [
    // Days of the week (0 = Sunday, 1 = Monday, ..., 6 = Saturday)
    'office_days' => [1, 2, 3, 4, 5], // Monday to Friday
];
```

### Cache Configuration

Time overrides are stored in cache. Ensure your cache driver is configured:

```bash
# Check current cache driver
php artisan config:show cache.default

# Clear cache if needed
php artisan cache:clear
```

## 🧪 Testing Scenarios

### Scenario 1: Test Overdue Transactions

1. Set time to Monday 9:00 AM
2. Create a transaction with 5-day deadline
3. Use "Add 5 office days" preset
4. Verify transaction shows as overdue
5. Check notification system triggers

### Scenario 2: Test Weekend Behavior

1. Set time to Saturday
2. Verify "Non-Office Day" status shows
3. Attempt to process transactions
4. Verify office-hours-only features are disabled

### Scenario 3: Test Month-End Processing

1. Set time to last day of month, 11:59 PM
2. Process month-end reports
3. Advance time by 2 minutes (crosses to next month)
4. Verify new month processing

### Scenario 4: Test Reminder System

1. Set time to 3 days before deadline
2. Check if 3-day reminder sent
3. Advance to 1 day before deadline
4. Check if urgent reminder sent

## 📊 Helper Functions

```php
// Get current system time
$now = system_now();

// Check if time is overridden
if (is_time_overridden()) {
    // Show warning message
}

// Check if today is office day
if (is_office_day()) {
    // Execute office day logic
}

// Get next office day
$next = next_office_day();

// Add office days
$deadline = add_office_days(5);

// Calculate office days between dates
$days = office_days_between($start, $end);
```

## 🔒 Security

- **Admin Only**: Only users with Admin role can access Time Control
- **Audit Logging**: All time manipulations are logged with user ID
- **System Logs**: Changes are recorded in Laravel logs
- **Database Tracking**: time_control_logs table stores all actions

## ⚠️ Important Warnings

1. **System-Wide Effect**: Time override affects ALL users and processes
2. **Testing Only**: Should only be used in development/staging environments
3. **Remember to Reset**: Always reset time after testing
4. **Cache-Based**: Requires properly configured cache system
5. **Scheduled Tasks**: Will use overridden time if active

## 🔍 Troubleshooting

### Time Not Changing

**Problem**: Set time but system still shows real time

**Solutions**:
1. Clear cache: `php artisan cache:clear`
2. Check cache driver is working
3. Verify you're using `TimeController::now()` not `Carbon::now()`

### Time Override Not Persisting

**Problem**: Time resets after page refresh

**Solutions**:
1. Check cache configuration
2. Ensure cache driver supports forever()
3. Use file or redis cache (not array)

### Notifications Not Working

**Problem**: Notifications don't respect overridden time

**Solutions**:
1. Update notification logic to use `TimeController::now()`
2. Check scheduled tasks are using TimeController
3. Verify cron jobs use application time

## 📝 Files Created

```
app/
├── Services/
│   └── TimeController.php           # Main service class
├── Http/Controllers/Admin/
│   └── TimeControlController.php    # Admin controller
└── Helpers/
    └── TimeHelper.php               # Helper functions

resources/views/admin/time-control/
└── index.blade.php                  # Admin UI

database/migrations/
└── 2026_02_07_000001_create_time_control_logs_table.php

docs/
├── TIME_CONTROL_MODULE.md           # This file
└── TIME_CONTROL_INTEGRATION.md      # Integration guide

routes/
└── admin.php                        # Routes added
```

## 🎓 API Reference

### TimeController Methods

```php
// Set time override
TimeController::setTime($datetime);
TimeController::setTime('2024-12-25 10:00:00');
TimeController::setTime(Carbon::parse('next monday'));

// Get current time
$now = TimeController::now();

// Check if overridden
$isOverridden = TimeController::isOverridden();

// Get override time
$overrideTime = TimeController::getOverrideTime(); // Returns null if not set

// Clear override
TimeController::clearOverride();

// Office days
$officeDays = TimeController::getOfficeDays(); // [1,2,3,4,5]
$isOfficeDay = TimeController::isOfficeDay($date);
$nextOffice = TimeController::getNextOfficeDay($date);
$prevOffice = TimeController::getPreviousOfficeDay($date);

// Office days
$futureDate = TimeController::addOfficeDays(5, $startDate);
$dayCount = TimeController::officeDaysBetween($start, $end);

// Time info
$info = TimeController::getTimeInfo();
```

## 📞 Support

For issues or questions:
1. Check the integration guide: [TIME_CONTROL_INTEGRATION.md](TIME_CONTROL_INTEGRATION.md)
2. Review Laravel logs: `storage/logs/laravel.log`
3. Check time_control_logs table for audit trail

## 🔄 Version History

- **v1.0.0** (2026-02-07): Initial release
  - Core time manipulation features
  - Admin UI panel
  - Office days integration
  - Helper functions
  - Audit logging

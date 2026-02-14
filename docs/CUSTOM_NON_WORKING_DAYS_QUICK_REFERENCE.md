# Quick Reference: Custom Non-Working Days Feature

## For End Users (Administrators)

### Accessing the Feature
1. Navigate to **Configuration > Time Control**
2. Scroll to **"Custom Non-Working Days Calendar"** section

### Marking a Holiday/Non-Working Day
1. Use Previous/Next buttons to navigate to desired month
2. Click on any date in the calendar
3. Enter an optional description (e.g., "Christmas Day", "Company Anniversary")
4. Date will turn red indicating it's now a non-working day

### Removing a Non-Working Day
1. Navigate to the month containing the date
2. Click on the red-marked date
3. Confirm removal when prompted
4. Date returns to normal state

### Understanding the Calendar Colors
- **Blue Border**: Today's date
- **Red Background**: Custom non-working day (holiday)
- **Gray Background**: Weekend or regular non-office day
- **White Background**: Regular office day

## For Developers

### Check if Date is Office Day
```php
use App\Services\TimeController;
use Carbon\Carbon;

$date = Carbon::parse('2026-12-25');
if (TimeController::isOfficeDay($date)) {
    // This is an office day
} else {
    // Weekend, or marked as custom non-working day
}
```

### Get Custom Days for a Month
```php
$customDays = TimeController::getCustomNonWorkingDaysForMonth(2026, 12);
// Returns: ['2026-12-25', '2026-12-31']
```

### Toggle a Custom Day Programmatically
```php
$added = TimeController::toggleCustomNonWorkingDay('2026-12-25', 'Christmas');
// Returns: true if added, false if removed
```

### Add Office Days (Automatically Excludes Custom Days)
```php
$startDate = Carbon::parse('2026-12-20');
$deadline = TimeController::addOfficeDays(5, $startDate);
// Will skip Dec 25 if it's marked as custom non-working day
```

### Calculate Office Days Between Dates
```php
$start = Carbon::parse('2026-12-01');
$end = Carbon::parse('2026-12-31');
$officeDays = TimeController::officeDaysBetween($start, $end);
// Excludes weekends AND custom non-working days
```

### Direct Model Access
```php
use App\Models\CustomNonWorkingDay;

// Add a day
CustomNonWorkingDay::addDay('2026-12-25', 'Christmas Day');

// Check if day exists
$isHoliday = CustomNonWorkingDay::isNonWorkingDay(Carbon::parse('2026-12-25'));

// Get all for a month
$december = CustomNonWorkingDay::getForMonth(2026, 12);

// Remove a day
CustomNonWorkingDay::removeDay('2026-12-25');
```

## Common Use Cases

### Setting Up Annual Holidays
```php
// January
CustomNonWorkingDay::addDay('2026-01-01', 'New Year\'s Day');

// December
CustomNonWorkingDay::addDay('2026-12-25', 'Christmas Day');
CustomNonWorkingDay::addDay('2026-12-24', 'Christmas Eve');
CustomNonWorkingDay::addDay('2026-12-31', 'New Year\'s Eve');
```

### Checking Next Working Day
```php
// If today is Friday before a holiday Monday
$today = Carbon::parse('2026-12-18'); // Friday
$nextOffice = TimeController::getNextOfficeDay($today);
// Will skip weekend (19-20) and holiday Monday (21) if marked
```

### Transaction Deadline Calculation
```php
// Set deadline 5 office days from now
$transaction->created_at = TimeController::now();
$transaction->deadline = TimeController::addOfficeDays(5);
// Automatically excludes weekends and custom holidays
```

## API Endpoints

### Get Custom Days for Month (AJAX)
```javascript
fetch('/admin/time-control/custom-days?year=2026&month=12')
  .then(res => res.json())
  .then(data => console.log(data.customDays));
```

### Toggle Custom Day (AJAX)
```javascript
fetch('/admin/time-control/custom-days/toggle', {
  method: 'POST',
  headers: {
    'Content-Type': 'application/json',
    'X-CSRF-TOKEN': csrfToken
  },
  body: JSON.stringify({
    date: '2026-12-25',
    description: 'Christmas Day'
  })
})
.then(res => res.json())
.then(data => {
  if (data.success) {
    console.log(data.message); // "Added Dec 25, 2026 as non-working day"
  }
});
```

## Database Schema

```sql
CREATE TABLE custom_non_working_days (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    date DATE UNIQUE NOT NULL,
    description VARCHAR(255) NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    INDEX idx_date (date)
);
```

## Configuration Tips

### Regular Office Days
Configure which days of the week are office days:
- 0 = Sunday
- 1 = Monday
- 2 = Tuesday
- 3 = Wednesday
- 4 = Thursday
- 5 = Friday
- 6 = Saturday

Default: [1, 2, 3, 4, 5] (Monday-Friday)

### Custom Days vs Office Days
- **Office Days**: Day-of-week configuration (e.g., Monday-Friday)
- **Custom Days**: Specific date overrides (e.g., Dec 25, 2026)
- A date must be BOTH an office day-of-week AND not a custom non-working day to be considered an office day

## Testing Commands

```bash
# Run comprehensive tests
php tests/test_office_days_custom_calendar.php

# Clear cache if office days not updating
php artisan cache:clear

# Check database for custom days
php artisan tinker
>>> App\Models\CustomNonWorkingDay::all()

# Add test holiday
php artisan tinker
>>> App\Models\CustomNonWorkingDay::addDay('2026-12-25', 'Test Holiday')
```

## Troubleshooting

### Calendar Not Loading
- Check JavaScript console for errors
- Verify CSRF token is present in page
- Ensure Lucide icons are loading

### Custom Days Not Saving
- Check database connection
- Verify migration has run: `php artisan migrate:status`
- Check logs: `tail -f storage/logs/laravel.log`

### Office Days Update Not Working
- Clear cache: `php artisan cache:clear`
- Check that checkboxes are being submitted
- Verify at least one day is selected

### Calculations Not Excluding Custom Days
- Verify custom days exist in database
- Ensure using TimeController methods (not Carbon directly)
- Check date format is correct (Y-m-d)

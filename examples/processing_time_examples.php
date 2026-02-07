<?php

/**
 * Example Usage: Processing Time Status System
 *
 * This file demonstrates how to use the new time calculation system
 * with business days support.
 */

require __DIR__ . '/vendor/autoload.php';

use App\Models\Workflow;
use App\Models\Transaction;
use App\Models\TransactionReviewer;
use App\Services\TimeCalculationService;
use Carbon\Carbon;

echo "=== Processing Time Status System Examples ===\n\n";

// Example 1: Calculate time difference between two dates
echo "Example 1: Time Calculation with Office Days\n";
echo str_repeat("-", 50) . "\n";

$startTime = Carbon::parse('2026-02-03 14:00:00'); // Monday 2:00 PM
$endTime = Carbon::parse('2026-02-06 10:00:00');   // Thursday 10:00 AM

// Office days calculation (default)
$officeMinutes = TimeCalculationService::calculateMinutes(
    $startTime,
    $endTime,
    'office_days',
    [], // no holidays
    '08:00',
    '17:00'
);

echo "Period: Monday 2:00 PM to Thursday 10:00 AM\n";
echo "Office Days: " . TimeCalculationService::formatMinutes($officeMinutes) . " ($officeMinutes minutes)\n";
echo "\n";

// Example 2: Status determination
echo "Example 2: Status Determination\n";
echo str_repeat("-", 50) . "\n";

$scenarios = [
    ['actual' => 120, 'expected' => 180, 'name' => 'Completed early'],
    ['actual' => 180, 'expected' => 180, 'name' => 'Completed on time'],
    ['actual' => 240, 'expected' => 180, 'name' => 'Completed late'],
];

foreach ($scenarios as $scenario) {
    $status = TimeCalculationService::determineStatus(
        $scenario['actual'],
        $scenario['expected']
    );
    echo "{$scenario['name']}: {$scenario['actual']}m / {$scenario['expected']}m → " . strtoupper($status) . "\n";
}
echo "\n";

// Example 3: Office days with holidays
echo "Example 3: Office Days with Holidays\n";
echo str_repeat("-", 50) . "\n";

$start = Carbon::parse('2026-12-23 14:00:00'); // Wednesday before Christmas
$end = Carbon::parse('2026-12-28 10:00:00');   // Monday after Christmas

$holidays = [
    '2026-12-25', // Christmas Day
    '2026-12-26', // Day after Christmas (if observed)
];

$withHolidays = TimeCalculationService::calculateMinutes(
    $start,
    $end,
    'office_days',
    $holidays,
    '08:00',
    '17:00'
);

$withoutHolidays = TimeCalculationService::calculateMinutes(
    $start,
    $end,
    'office_days',
    [],
    '08:00',
    '17:00'
);

echo "Period: Dec 23 (Wed) 2:00 PM to Dec 28 (Mon) 10:00 AM\n";
echo "Without holidays: " . TimeCalculationService::formatMinutes($withoutHolidays) . "\n";
echo "With holidays (Dec 25-26): " . TimeCalculationService::formatMinutes($withHolidays) . "\n";
echo "Time saved by holidays: " . TimeCalculationService::formatMinutes($withoutHolidays - $withHolidays) . "\n";
echo "\n";

// Example 4: Expected completion time
echo "Example 4: Expected Completion Time\n";
echo str_repeat("-", 50) . "\n";

$now = Carbon::now();
$expectedMinutes = 960; // 2 office days (16 hours)

// Office days calculation
$officeCompletion = TimeCalculationService::calculateExpectedCompletionTime(
    $expectedMinutes,
    'office_days',
    TimeCalculationService::getDefaultHolidays(),
    '08:00',
    '17:00'
);

echo "Starting now: " . $now->format('Y-m-d H:i:s') . "\n";
echo "Expected duration: " . TimeCalculationService::formatMinutes($expectedMinutes) . "\n";
echo "\n";
echo "Office days completion: " . $officeCompletion->format('Y-m-d H:i:s') . "\n";
echo "  (in " . $now->diffForHumans($officeCompletion, ['parts' => 2]) . ")\n";
echo "\n";

// Example 5: Workflow configuration examples
echo "Example 5: Workflow Configuration Examples\n";
echo str_repeat("-", 50) . "\n";

echo "// Standard workflow (office hours only)\n";
echo "\$workflow = Workflow::create([\n";
echo "    'transaction_type_id' => 1,\n";
echo "    'time_calculation_method' => 'office_days',\n";
echo "    'business_hours_start' => '08:00',\n";
echo "    'business_hours_end' => '17:00',\n";
echo "    'excluded_dates' => ['2026-01-01', '2026-12-25'],\n";
echo "    'expected_processing_time' => 960, // 2 office days (16 hours)\n";
echo "]);\n\n";

// Example 6: Format examples
echo "Example 6: Time Formatting Examples\n";
echo str_repeat("-", 50) . "\n";

$timeExamples = [45, 120, 1500, 2880, 10080, 20160];

foreach ($timeExamples as $minutes) {
    echo sprintf("%6d minutes = %s\n", $minutes, TimeCalculationService::formatMinutes($minutes));
}
echo "\n";

// Example 7: Philippine holidays
echo "Example 7: Default Philippine Holidays (2026)\n";
echo str_repeat("-", 50) . "\n";

$holidays2026 = TimeCalculationService::getDefaultHolidays(2026);
echo "Configured holidays: " . count($holidays2026) . "\n";
foreach (array_slice($holidays2026, 0, 5) as $holiday) {
    echo "  - $holiday\n";
}
echo "  ... and more\n\n";

// Example 8: Status scenarios
echo "Example 8: Real-World Status Scenarios\n";
echo str_repeat("-", 50) . "\n";

$scenarios = [
    [
        'name' => 'Quick approval',
        'expected' => 240, // 4 hours
        'actual' => 180,   // 3 hours
    ],
    [
        'name' => 'On-time completion',
        'expected' => 480, // 1 day (business hours)
        'actual' => 480,   // exactly 1 day
    ],
    [
        'name' => 'Slightly delayed',
        'expected' => 480, // 1 day
        'actual' => 600,   // 10 hours
    ],
    [
        'name' => 'Significantly overdue',
        'expected' => 480,  // 1 day
        'actual' => 2880,   // 6 days
    ],
];

foreach ($scenarios as $scenario) {
    $status = TimeCalculationService::determineStatus($scenario['actual'], $scenario['expected']);
    $badge = $status === 'on_time' ? '✓' : '✗';

    echo sprintf(
        "%s %-25s Expected: %s, Actual: %s → %s\n",
        $badge,
        $scenario['name'],
        TimeCalculationService::formatMinutes($scenario['expected']),
        TimeCalculationService::formatMinutes($scenario['actual']),
        strtoupper($status)
    );
}
echo "\n";

echo "=== End of Examples ===\n";
echo "\nFor more information, see PROCESSING_TIME_CALCULATION_GUIDE.md\n";

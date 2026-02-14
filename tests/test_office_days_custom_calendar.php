<?php

/**
 * Test script for Office Days Configuration Consistency
 * Tests if both the reviewer transaction page and admin time control fetch the same configuration
 * Run: php tests/test_office_days_custom_calendar.php
 */

require_once __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Services\TimeController;
use App\Models\CustomNonWorkingDay;
use Carbon\Carbon;

echo "=== Testing Office Days Configuration Consistency ===\n";
echo "=== Comparing Admin Time Control vs Transaction Review Page ===\n\n";

echo "=== Testing Office Days Configuration Consistency ===\n";
echo "=== Comparing Admin Time Control vs Transaction Review Page ===\n\n";

// Test 1: Get current office days configuration from TimeController (Admin uses this)
echo "Test 1: Admin Time Control - Office Days Configuration\n";
echo str_repeat('-', 80) . "\n";

$adminOfficeDays = TimeController::getOfficeDays();
echo "Office days from TimeController::getOfficeDays(): " . json_encode($adminOfficeDays) . "\n";

$dayNames = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
echo "Configured office days:\n";
foreach ($adminOfficeDays as $dayNum) {
    echo "  - {$dayNames[$dayNum]} (day {$dayNum})\n";
}
echo "\n";

// Test 2: Test if specific dates are considered office days by TimeController
echo "Test 2: TimeController::isOfficeDay() - How Admin Time Control checks days\n";
echo str_repeat('-', 80) . "\n";

$testDates = [
    '2026-02-14' => 'Saturday',
    '2026-02-15' => 'Sunday',
    '2026-02-16' => 'Monday',
    '2026-02-17' => 'Tuesday',
    '2026-02-18' => 'Wednesday',
    '2026-02-19' => 'Thursday',
    '2026-02-20' => 'Friday',
    '2026-02-21' => 'Saturday',
];

foreach ($testDates as $dateString => $dayName) {
    $date = Carbon::parse($dateString);
    $isOfficeDayByTimeController = TimeController::isOfficeDay($date);
    $dayOfWeek = $date->dayOfWeek;
    $isInConfig = in_array($dayOfWeek, $adminOfficeDays);
    
    $status = $isOfficeDayByTimeController ? '✓ Office Day' : '✗ Non-Working Day';
    echo "{$dateString} ({$dayName}, day={$dayOfWeek}): {$status}\n";
    echo "  - Is day-of-week in config? " . ($isInConfig ? 'Yes' : 'No') . "\n";
}
echo "\n";

// Test 3: Test the isNonWorkingDay() helper (used by Transaction Review page)
echo "Test 3: isNonWorkingDay() helper - How Transaction Review Page checks days\n";
echo str_repeat('-', 80) . "\n";

foreach ($testDates as $dateString => $dayName) {
    $date = Carbon::parse($dateString);
    $isNonWorking = isNonWorkingDay($date);
    $isWeekend = $date->isWeekend();
    
    $status = $isNonWorking ? '✗ Non-Working Day' : '✓ Working Day';
    echo "{$dateString} ({$dayName}): {$status}\n";
    echo "  - isWeekend() check: " . ($isWeekend ? 'Yes (Sat/Sun)' : 'No') . "\n";
}
echo "\n";

// Test 4: COMPARISON - Check for inconsistencies
echo "Test 4: CONSISTENCY CHECK - Comparing both methods\n";
echo str_repeat('-', 80) . "\n";

$inconsistencies = [];
foreach ($testDates as $dateString => $dayName) {
    $date = Carbon::parse($dateString);
    
    // Method 1: Admin Time Control (TimeController)
    $isOfficeDayByAdmin = TimeController::isOfficeDay($date);
    
    // Method 2: Transaction Review (isNonWorkingDay helper)
    $isNonWorkingByReview = isNonWorkingDay($date);
    $isOfficeDayByReview = !$isNonWorkingByReview;
    
    $match = $isOfficeDayByAdmin === $isOfficeDayByReview;
    
    if (!$match) {
        $inconsistencies[] = [
            'date' => $dateString,
            'day' => $dayName,
            'admin' => $isOfficeDayByAdmin ? 'Office Day' : 'Non-Working',
            'review' => $isOfficeDayByReview ? 'Office Day' : 'Non-Working',
        ];
    }
    
    $matchIcon = $match ? '✓' : '✗ MISMATCH';
    echo "{$matchIcon} {$dateString} ({$dayName}):\n";
    echo "  - Admin Time Control (TimeController): " . ($isOfficeDayByAdmin ? 'Office Day' : 'Non-Working') . "\n";
    echo "  - Transaction Review (isNonWorkingDay): " . ($isOfficeDayByReview ? 'Office Day' : 'Non-Working') . "\n";
    
    if (!$match) {
        echo "  ⚠️  WARNING: Methods return different results!\n";
    }
    echo "\n";
}

// Test 5: Set Saturday as office day and retest
echo "Test 5: Update Configuration - Add Saturday as Office Day\n";
echo str_repeat('-', 80) . "\n";

$newOfficeDays = [1, 2, 3, 4, 5, 6]; // Monday-Saturday
TimeController::setOfficeDays($newOfficeDays);
echo "Updated office days to include Saturday: " . json_encode($newOfficeDays) . "\n";

$verifyOfficeDays = TimeController::getOfficeDays();
echo "Verified office days from cache: " . json_encode($verifyOfficeDays) . "\n\n";

// Retest Saturday specifically
$saturdayDate = Carbon::parse('2026-02-14'); // Saturday
echo "Retesting Saturday (2026-02-14) after configuration update:\n";
echo "  - TimeController::isOfficeDay(): " . (TimeController::isOfficeDay($saturdayDate) ? 'Office Day ✓' : 'Non-Working ✗') . "\n";
echo "  - isNonWorkingDay() helper: " . (isNonWorkingDay($saturdayDate) ? 'Non-Working ✗' : 'Office Day ✓') . "\n";

$stillMismatch = TimeController::isOfficeDay($saturdayDate) !== !isNonWorkingDay($saturdayDate);
if ($stillMismatch) {
    echo "  ⚠️  STILL MISMATCHED after updating configuration!\n";
} else {
    echo "  ✓ Both methods now agree!\n";
}
echo "\n";

// Summary
echo str_repeat('=', 80) . "\n";
echo "SUMMARY\n";
echo str_repeat('=', 80) . "\n\n";

if (count($inconsistencies) > 0) {
    echo "❌ FOUND " . count($inconsistencies) . " INCONSISTENCY/INCONSISTENCIES:\n\n";
    
    foreach ($inconsistencies as $issue) {
        echo "  • {$issue['date']} ({$issue['day']}):\n";
        echo "    - Admin Time Control says: {$issue['admin']}\n";
        echo "    - Transaction Review says: {$issue['review']}\n";
    }
    
    echo "\n";
    echo "ROOT CAUSE ANALYSIS:\n";
    echo str_repeat('-', 80) . "\n";
    echo "1. Admin Time Control uses: TimeController::isOfficeDay()\n";
    echo "   - Checks configurable office days from cache\n";
    echo "   - Respects custom office day configuration (including Saturday if configured)\n";
    echo "\n";
    echo "2. Transaction Review Page uses: isNonWorkingDay() helper\n";
    echo "   - Hard-coded check: \$date->isWeekend() (always Saturday/Sunday)\n";
    echo "   - Does NOT check TimeController::getOfficeDays() configuration\n";
    echo "   - Location: app/helpers.php line 49\n";
    echo "\n";
    echo "RECOMMENDATION:\n";
    echo "The isNonWorkingDay() helper should use TimeController::isOfficeDay() instead of\n";
    echo "hard-coded weekend check to ensure consistency across the application.\n";
} else {
    echo "✓ No inconsistencies found!\n";
    echo "Both Admin Time Control and Transaction Review Page use the same configuration.\n";
}

echo "\n";
echo "Current office days configuration: " . json_encode(TimeController::getOfficeDays()) . "\n";
echo "Test completed!\n";

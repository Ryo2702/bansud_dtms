<?php

/**
 * Verification test for Office Days Configuration Consistency
 * Tests both Monday-Friday and Monday-Saturday configurations
 * Run: php tests/verify_office_days_consistency.php
 */

require_once __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Services\TimeController;
use Carbon\Carbon;

echo "=== Office Days Configuration Consistency Verification ===\n\n";

// Scenario 1: Standard Monday-Friday configuration
echo "Scenario 1: Monday-Friday Configuration (Standard)\n";
echo str_repeat('=', 80) . "\n";

TimeController::setOfficeDays([1, 2, 3, 4, 5]); // Monday-Friday
$config = TimeController::getOfficeDays();
echo "Configuration set to: " . json_encode($config) . "\n";
echo "Day names: Monday, Tuesday, Wednesday, Thursday, Friday\n\n";

$testDates = [
    '2026-02-14' => 'Saturday',
    '2026-02-15' => 'Sunday',
    '2026-02-16' => 'Monday',
];

$allMatch = true;
foreach ($testDates as $dateString => $dayName) {
    $date = Carbon::parse($dateString);
    $adminResult = TimeController::isOfficeDay($date);
    $reviewResult = !isNonWorkingDay($date);
    $match = $adminResult === $reviewResult;
    
    if (!$match) $allMatch = false;
    
    $icon = $match ? '✓' : '✗';
    echo "{$icon} {$dateString} ({$dayName}):\n";
    echo "  - Admin Time Control: " . ($adminResult ? 'Office Day' : 'Non-Working') . "\n";
    echo "  - Transaction Review: " . ($reviewResult ? 'Office Day' : 'Non-Working') . "\n";
    echo "  - Match: " . ($match ? 'YES ✓' : 'NO ✗') . "\n\n";
}

if ($allMatch) {
    echo "✅ Scenario 1 PASSED: All dates match!\n";
} else {
    echo "❌ Scenario 1 FAILED: Inconsistencies found!\n";
}

echo "\n" . str_repeat('=', 80) . "\n\n";

// Scenario 2: Monday-Saturday configuration (with Saturday as office day)
echo "Scenario 2: Monday-Saturday Configuration (Including Saturday)\n";
echo str_repeat('=', 80) . "\n";

TimeController::setOfficeDays([1, 2, 3, 4, 5, 6]); // Monday-Saturday
$config = TimeController::getOfficeDays();
echo "Configuration set to: " . json_encode($config) . "\n";
echo "Day names: Monday, Tuesday, Wednesday, Thursday, Friday, Saturday\n\n";

$testDates2 = [
    '2026-02-14' => 'Saturday',
    '2026-02-15' => 'Sunday',
    '2026-02-16' => 'Monday',
    '2026-02-21' => 'Saturday',
];

$allMatch2 = true;
foreach ($testDates2 as $dateString => $dayName) {
    $date = Carbon::parse($dateString);
    $adminResult = TimeController::isOfficeDay($date);
    $reviewResult = !isNonWorkingDay($date);
    $match = $adminResult === $reviewResult;
    
    if (!$match) $allMatch2 = false;
    
    $icon = $match ? '✓' : '✗';
    echo "{$icon} {$dateString} ({$dayName}):\n";
    echo "  - Admin Time Control: " . ($adminResult ? 'Office Day' : 'Non-Working') . "\n";
    echo "  - Transaction Review: " . ($reviewResult ? 'Office Day' : 'Non-Working') . "\n";
    echo "  - Match: " . ($match ? 'YES ✓' : 'NO ✗') . "\n\n";
}

if ($allMatch2) {
    echo "✅ Scenario 2 PASSED: All dates match!\n";
} else {
    echo "❌ Scenario 2 FAILED: Inconsistencies found!\n";
}

echo "\n" . str_repeat('=', 80) . "\n\n";

// Final Summary
echo "FINAL SUMMARY\n";
echo str_repeat('=', 80) . "\n";

if ($allMatch && $allMatch2) {
    echo "✅ ALL TESTS PASSED!\n";
    echo "Both Admin Time Control and Transaction Review Page are now consistent.\n";
    echo "They both use TimeController::isOfficeDay() which respects the configuration.\n";
} else {
    echo "❌ SOME TESTS FAILED!\n";
    echo "There are still inconsistencies between the two systems.\n";
}

echo "\n";

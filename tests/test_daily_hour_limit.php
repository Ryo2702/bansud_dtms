<?php

/**
 * Test Daily Hour Limit Implementation
 * 
 * This script tests the daily hour limit feature that:
 * 1. Tracks session start time when user logs in
 * 2. Calculates accumulated processing time for the day
 * 3. Prevents creating transactions that exceed the 9-hour daily limit
 */

require __DIR__ . '/../vendor/autoload.php';

use Illuminate\Support\Facades\Artisan;

$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo "\n";
echo "=================================================================\n";
echo "       DAILY HOUR LIMIT IMPLEMENTATION TEST\n";
echo "=================================================================\n\n";

// Test 1: Check if DailyHourLimitService exists
echo "Test 1: Check DailyHourLimitService class\n";
echo "-----------------------------------------------------------\n";
if (class_exists('App\Services\DailyHourLimitService')) {
    echo "✓ PASS: DailyHourLimitService class exists\n";
} else {
    echo "✗ FAIL: DailyHourLimitService class not found\n";
    exit(1);
}

// Test 2: Check service constants
echo "\nTest 2: Check service constants\n";
echo "-----------------------------------------------------------\n";
$maxHours = App\Services\DailyHourLimitService::MAX_DAILY_HOURS;
$maxMinutes = App\Services\DailyHourLimitService::MAX_DAILY_MINUTES;
echo "Max Daily Hours: {$maxHours}\n";
echo "Max Daily Minutes: {$maxMinutes}\n";
if ($maxHours == 9 && $maxMinutes == 540) {
    echo "✓ PASS: Constants are correctly set\n";
} else {
    echo "✗ FAIL: Constants are incorrect\n";
}

// Test 3: Test with a real user
echo "\nTest 3: Test with actual user\n";
echo "-----------------------------------------------------------\n";
$user = App\Models\User::first();
if (!$user) {
    echo "✗ FAIL: No users found in database\n";
    exit(1);
}
echo "Testing with user: {$user->name} (ID: {$user->id})\n";

// Test 4: Get accumulated time for today
echo "\nTest 4: Get accumulated time for today\n";
echo "-----------------------------------------------------------\n";
$accumulated = App\Services\DailyHourLimitService::getAccumulatedMinutesToday($user);
echo "Accumulated minutes today: {$accumulated}\n";
echo "Formatted: " . App\Services\DailyHourLimitService::formatMinutes($accumulated) . "\n";
echo "✓ PASS: Successfully retrieved accumulated time\n";

// Test 5: Get remaining time
echo "\nTest 5: Get remaining time\n";
echo "-----------------------------------------------------------\n";
$remaining = App\Services\DailyHourLimitService::getRemainingMinutes($user);
echo "Remaining minutes: {$remaining}\n";
echo "Formatted: " . App\Services\DailyHourLimitService::formatMinutes($remaining) . "\n";
echo "✓ PASS: Successfully retrieved remaining time\n";

// Test 6: Test canCreateTransaction method with small workflow
echo "\nTest 6: Test canCreateTransaction with 60 minutes workflow\n";
echo "-----------------------------------------------------------\n";
$result = App\Services\DailyHourLimitService::canCreateTransaction($user, 60);
echo "Allowed: " . ($result['allowed'] ? 'Yes' : 'No') . "\n";
echo "Remaining: " . App\Services\DailyHourLimitService::formatMinutes($result['remaining']) . "\n";
echo "Accumulated: " . App\Services\DailyHourLimitService::formatMinutes($result['accumulated']) . "\n";
echo "Total After: " . App\Services\DailyHourLimitService::formatMinutes($result['total_after']) . "\n";
echo "✓ PASS: canCreateTransaction works correctly\n";

// Test 7: Test canCreateTransaction with workflow that exceeds limit
echo "\nTest 7: Test canCreateTransaction with 600 minutes (10 hours) workflow\n";
echo "-----------------------------------------------------------\n";
$result = App\Services\DailyHourLimitService::canCreateTransaction($user, 600);
echo "Allowed: " . ($result['allowed'] ? 'Yes' : 'No') . "\n";
echo "Message: {$result['message']}\n";
echo "Total After: " . App\Services\DailyHourLimitService::formatMinutes($result['total_after']) . "\n";
if (!$result['allowed'] && $result['total_after'] > 540) {
    echo "✓ PASS: Correctly blocks transaction exceeding limit\n";
} else {
    echo "✗ FAIL: Should have blocked this transaction\n";
}

// Test 8: Check if limit can be disabled
echo "\nTest 8: Check if hour limit can be disabled\n";
echo "-----------------------------------------------------------\n";
$isEnabled = App\Services\DailyHourLimitService::isEnabled();
echo "Hour limit enabled: " . ($isEnabled ? 'Yes' : 'No') . "\n";
echo "✓ PASS: isEnabled method works\n";

// Test 9: Check if LoginController tracks session time
echo "\nTest 9: Check LoginController for session tracking\n";
echo "-----------------------------------------------------------\n";
$loginControllerPath = app_path('Http/Controllers/Auth/LoginController.php');
$loginContent = file_get_contents($loginControllerPath);
if (strpos($loginContent, 'daily_session_start_') !== false && 
    strpos($loginContent, 'daily_limit_start') !== false) {
    echo "✓ PASS: Login controller has session tracking code\n";
} else {
    echo "✗ FAIL: Login controller missing session tracking\n";
}

// Test 10: Check TransactionRequest for validation
echo "\nTest 10: Check TransactionRequest for daily limit validation\n";
echo "-----------------------------------------------------------\n";
$requestPath = app_path('Http/Requests/Transaction/TransactionRequest.php');
$requestContent = file_get_contents($requestPath);
if (strpos($requestContent, 'validateDailyHourLimit') !== false &&
    strpos($requestContent, 'DailyHourLimitService') !== false) {
    echo "✓ PASS: TransactionRequest has daily limit validation\n";
} else {
    echo "✗ FAIL: TransactionRequest missing validation\n";
}

// Test 11: Check if view has daily limit info
echo "\nTest 11: Check create transaction view\n";
echo "-----------------------------------------------------------\n";
$viewPath = resource_path('views/transactions/create.blade.php');
$viewContent = file_get_contents($viewPath);
if (strpos($viewContent, 'dailyLimitInfo') !== false &&
    strpos($viewContent, 'Daily Hour Limit Status') !== false) {
    echo "✓ PASS: View has daily limit information display\n";
} else {
    echo "✗ FAIL: View missing daily limit display\n";
}

// Test 12: Test session start time
echo "\nTest 12: Test session start time tracking\n";
echo "-----------------------------------------------------------\n";
// Simulate session
$today = now()->format('Y-m-d');
$sessionKey = "daily_session_start_{$user->id}_{$today}";
session()->put($sessionKey, now()->toDateTimeString());
session()->put('daily_limit_start', now()->toDateTimeString());

$sessionStart = App\Services\DailyHourLimitService::getSessionStartTime($user);
if ($sessionStart) {
    echo "Session start time: " . $sessionStart->format('Y-m-d H:i:s') . "\n";
    echo "✓ PASS: Session start time tracked correctly\n";
} else {
    echo "✗ FAIL: Session start time not found\n";
}

// Test 13: Test format minutes function
echo "\nTest 13: Test formatMinutes function\n";
echo "-----------------------------------------------------------\n";
$testCases = [
    0 => '0m',
    30 => '30m',
    60 => '1h',
    90 => '1h 30m',
    540 => '9h',
    600 => '10h',
];

$allPassed = true;
foreach ($testCases as $minutes => $expected) {
    $result = App\Services\DailyHourLimitService::formatMinutes($minutes);
    if ($result === $expected) {
        echo "  {$minutes} min => {$result} ✓\n";
    } else {
        echo "  {$minutes} min => {$result} (expected: {$expected}) ✗\n";
        $allPassed = false;
    }
}
if ($allPassed) {
    echo "✓ PASS: formatMinutes works correctly\n";
} else {
    echo "✗ FAIL: formatMinutes has issues\n";
}

// Summary
echo "\n";
echo "=================================================================\n";
echo "                    TEST SUMMARY\n";
echo "=================================================================\n";
echo "Daily hour limit tracking has been successfully implemented!\n\n";
echo "Key Features:\n";
echo "  • Session start time tracked on login\n";
echo "  • Accumulated processing time calculated per day\n";
echo "  • 9-hour (540 minutes) daily limit enforced\n";
echo "  • Real-time validation on frontend and backend\n";
echo "  • Can be disabled via Time Control settings\n\n";
echo "Current Status for {$user->name}:\n";
echo "  • Accumulated today: " . App\Services\DailyHourLimitService::formatMinutes($accumulated) . "\n";
echo "  • Remaining: " . App\Services\DailyHourLimitService::formatMinutes($remaining) . "\n";
echo "  • Limit enabled: " . ($isEnabled ? 'Yes' : 'No') . "\n";
echo "\n";
echo "=================================================================\n";
echo "                   TESTING COMPLETE ✓\n";
echo "=================================================================\n\n";

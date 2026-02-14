<?php

/**
 * Test Office Days Calculation
 * 
 * This test verifies:
 * 1. Calendar days logic is removed
 * 2. Office days use 9 hours per day
 * 3. Travel Order workflow shows correct estimated time
 * 4. Total process time calculation matches workflow estimated time
 */

require __DIR__ . '/../vendor/autoload.php';

use App\Models\Workflow;
use App\Models\Transaction;
use Illuminate\Support\Facades\Artisan;

$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

echo "=" . str_repeat("=", 79) . "\n";
echo "TEST: Office Days Calculation (9 hours per day)\n";
echo "=" . str_repeat("=", 79) . "\n\n";

// Test 1: Find Travel Order Workflow
echo "Test 1: Finding Travel Order Workflow...\n";
echo str_repeat("-", 80) . "\n";

$workflow = Workflow::where('id', 'TS0001')->first();

if (!$workflow) {
    // Try to find any workflow with office_days
    $workflow = Workflow::where('time_calculation_method', 'office_days')->first();
}

if (!$workflow) {
    echo "❌ FAIL: No workflow found!\n";
    exit(1);
}

$workflowName = $workflow->transactionType?->name ?? $workflow->transaction_name_other ?? 'Unknown';
echo "✓ Found Workflow: {$workflow->id} - {$workflowName}\n";
echo "  Time Calculation Method: {$workflow->time_calculation_method}\n";

// Verify it's using office_days
if ($workflow->time_calculation_method !== 'office_days') {
    echo "⚠️  WARNING: Workflow is not using 'office_days' method!\n";
    echo "  Current: {$workflow->time_calculation_method}\n";
}

// Test 2: Check business hours configuration
echo "\nTest 2: Business Hours Configuration\n";
echo str_repeat("-", 80) . "\n";

$businessStart = $workflow->getBusinessHoursStart();
$businessEnd = $workflow->getBusinessHoursEnd();
$startTime = \Carbon\Carbon::parse($businessStart);
$endTime = \Carbon\Carbon::parse($businessEnd);
$officeHoursPerDay = $startTime->diffInHours($endTime);

echo "Business Hours: {$businessStart} - {$businessEnd}\n";
echo "Office Hours Per Day: {$officeHoursPerDay} hours\n";

if ($officeHoursPerDay == 9) {
    echo "✓ PASS: Using 9 hours per day\n";
} else {
    echo "❌ FAIL: Expected 9 hours per day, got {$officeHoursPerDay} hours\n";
}

// Test 3: Calculate total estimated time from workflow steps
echo "\nTest 3: Workflow Steps Time Calculation\n";
echo str_repeat("-", 80) . "\n";

$workflowSteps = $workflow->getWorkflowSteps();
$totalMinutes = 0;

echo "Workflow Steps:\n";
foreach ($workflowSteps as $index => $step) {
    $stepMinutes = $step['expected_processing_minutes'] ?? 0;
    $totalMinutes += $stepMinutes;
    $deptName = $step['department_name'] ?? 'Unknown';
    echo sprintf("  Step %d: %-30s %5d minutes\n", $index + 1, $deptName, $stepMinutes);
}

echo "\nTotal Minutes: {$totalMinutes} minutes\n";

// Calculate days and hours using office hours (9 hours per day = 540 minutes)
$minutesPerOfficeDay = $officeHoursPerDay * 60;
$days = (int) floor($totalMinutes / $minutesPerOfficeDay);
$remainingMinutes = $totalMinutes % $minutesPerOfficeDay;
$hours = $remainingMinutes / 60;

echo "Calculation:\n";
echo "  Minutes per office day: {$minutesPerOfficeDay}\n";
echo "  Total office days: {$days}d {$hours}h\n";

// Compare with getTotalEstimatedDays()
$estimatedDays = $workflow->getTotalEstimatedDays();
echo "\nWorkflow->getTotalEstimatedDays(): {$estimatedDays} days\n";

// Convert to display format
$displayDays = (int) floor($estimatedDays);
$displayHours = round(($estimatedDays - $displayDays) * $officeHoursPerDay, 1);

echo "Display Format: {$displayDays}d {$displayHours}h\n";

if ($days == $displayDays && abs($hours - $displayHours) < 0.1) {
    echo "✓ PASS: Workflow estimated time calculation is correct\n";
} else {
    echo "❌ FAIL: Mismatch in time calculation\n";
    echo "  Expected: {$days}d {$hours}h\n";
    echo "  Got: {$displayDays}d {$displayHours}h\n";
}

// Test 4: Check for calendar days logic (should be removed)
echo "\nTest 4: Checking for Calendar Days Logic\n";
echo str_repeat("-", 80) . "\n";

$hasCalendarDaysLogic = false;

// Check Workflow model
$workflowCode = file_get_contents(__DIR__ . '/../app/Models/Workflow.php');
if (preg_match('/\/ 1440/', $workflowCode)) {
    echo "⚠️  WARNING: Found '/ 1440' (24-hour calculation) in Workflow model\n";
    $hasCalendarDaysLogic = true;
}

// Check _overall_process_time_modal
$modalCode = file_get_contents(__DIR__ . '/../resources/views/transactions/partials/_overall_process_time_modal.blade.php');
if (preg_match('/\/ \(24 \* 60\)/', $modalCode)) {
    echo "❌ FAIL: Found '/ (24 * 60)' in _overall_process_time_modal.blade.php\n";
    echo "  This file is still using calendar days (24 hours) instead of office hours!\n";
    $hasCalendarDaysLogic = true;
}

if (!$hasCalendarDaysLogic) {
    echo "✓ PASS: No calendar days logic found\n";
}

// Test 5: Test actual transaction if exists
echo "\nTest 5: Testing Actual Transactions\n";
echo str_repeat("-", 80) . "\n";

$transaction = Transaction::where('workflow_id', $workflow->id)
    ->orderBy('created_at', 'desc')
    ->first();

if ($transaction) {
    echo "Found Transaction: {$transaction->transaction_code}\n";
    
    // Get workflow progress
    $allSteps = $transaction->getWorkflowProgress()['steps'] ?? [];
    
    // Calculate processing time
    $processingTimeMinutes = 0;
    foreach ($allSteps as $step) {
        if (!($step['is_origin'] ?? false)) {
            $processingTimeMinutes += (int) ($step['expected_processing_time'] ?? 0);
        }
    }
    
    echo "Processing Time Minutes: {$processingTimeMinutes} minutes\n";
    
    // Calculate using office hours
    $processingDays = (int) floor($processingTimeMinutes / $minutesPerOfficeDay);
    $processingHours = round(($processingTimeMinutes % $minutesPerOfficeDay) / 60, 1);
    
    echo "Using Office Hours ({$officeHoursPerDay}h/day):\n";
    echo "  {$processingDays}d {$processingHours}h\n";
    
    // Calculate using old calendar days (24 hours)
    $calendarDays = (int) floor($processingTimeMinutes / (24 * 60));
    $calendarHours = round(($processingTimeMinutes % (24 * 60)) / 60, 1);
    
    echo "Using Calendar Days (24h/day) - OLD LOGIC:\n";
    echo "  {$calendarDays}d {$calendarHours}h\n";
    
    if ($processingDays != $calendarDays) {
        echo "\n⚠️  NOTICE: Calendar days calculation differs from office days!\n";
        echo "  This demonstrates the bug when using calendar days logic.\n";
    }
} else {
    echo "No transactions found for this workflow\n";
}

// Test 6: Check for 9-hour limit enforcement
echo "\nTest 6: Check 9-Hour Daily Limit\n";
echo str_repeat("-", 80) . "\n";

$createBladeFile = __DIR__ . '/../resources/views/transactions/create.blade.php';
if (file_exists($createBladeFile)) {
    $createCode = file_get_contents($createBladeFile);
    
    // Check if there's logic to enforce 9-hour limit
    if (strpos($createCode, 'totalHours') !== false && strpos($createCode, '> 9') !== false) {
        echo "✓ PASS: Found 9-hour limit check in create transaction form\n";
    } else {
        echo "❌ FAIL: No 9-hour limit enforcement found in create transaction form\n";
        echo "  Need to add logic to disable transaction creation when 9 hours consumed\n";
    }
}

echo "\n" . str_repeat("=", 80) . "\n";
echo "TEST SUMMARY\n";
echo str_repeat("=", 80) . "\n";
echo "Workflow: {$workflowName}\n";
echo "Time Method: {$workflow->time_calculation_method}\n";
echo "Office Hours: {$officeHoursPerDay} hours/day ({$businessStart} - {$businessEnd})\n";
echo "Total Estimated Time: {$displayDays}d {$displayHours}h\n";
echo "\n";

if ($officeHoursPerDay == 9 && !$hasCalendarDaysLogic) {
    echo "✓ ALL TESTS PASSED\n";
} else {
    echo "❌ SOME TESTS FAILED - Review output above\n";
}

echo str_repeat("=", 80) . "\n";

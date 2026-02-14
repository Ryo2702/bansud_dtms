<?php

/**
 * Comprehensive test for transaction creation with office_days workflow
 * Tests the display of processing time and classification
 */

require __DIR__ . '/../vendor/autoload.php';

use App\Models\Workflow;
use App\Models\Transaction;
use Illuminate\Support\Facades\DB;

// Bootstrap Laravel
$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

echo "=== Transaction Processing Time Display Test ===\n\n";

// Find workflow TS0001 (Travel Order with office_days)
$workflow = Workflow::find('TS0001');

if (!$workflow) {
    echo "Workflow TS0001 not found.\n";
    exit(1);
}

echo "Workflow Details:\n";
echo "-----------------\n";
echo "ID: {$workflow->id}\n";
echo "Name: {$workflow->transactionType->name}\n";
echo "Time Calculation Method: {$workflow->time_calculation_method}\n";
echo "Business Hours: {$workflow->getBusinessHoursStart()} - {$workflow->getBusinessHoursEnd()}\n";
echo "Classification (stored): {$workflow->classification}\n";
echo "Classification (calculated): {$workflow->getCalculatedClassification()}\n\n";

// Get workflow steps
$steps = $workflow->getWorkflowSteps();
$totalMinutes = 0;

echo "Workflow Steps:\n";
echo "---------------\n";
foreach ($steps as $index => $step) {
    $stepMinutes = $step['expected_processing_minutes'] ?? 0;
    $totalMinutes += $stepMinutes;
    
    // Calendar time display (how minutes are displayed)
    $calDays = floor($stepMinutes / 1440);
    $calHours = floor(($stepMinutes % 1440) / 60);
    $calMins = $stepMinutes % 60;
    
    // Office days calculation
    $startTime = \Carbon\Carbon::parse($workflow->getBusinessHoursStart());
    $endTime = \Carbon\Carbon::parse($workflow->getBusinessHoursEnd());
    $officeHoursPerDay = $startTime->diffInHours($endTime);
    $minutesPerOfficeDay = $officeHoursPerDay * 60;
    $officeDays = round($stepMinutes / $minutesPerOfficeDay, 2);
    
    echo "\nStep " . ($index + 1) . ": {$step['department_name']}\n";
    echo "  Expected Minutes: {$stepMinutes}\n";
    echo "  Display Format: {$calDays}d {$calHours}h {$calMins}m (calendar time)\n";
    echo "  Office Days: {$officeDays} days\n";
}

echo "\n\nTotal Processing Time:\n";
echo "----------------------\n";
echo "Total Minutes: {$totalMinutes}\n";

// Calendar time display (what user sees as "12d 1h")
$displayDays = floor($totalMinutes / 1440);
$displayHours = floor(($totalMinutes % 1440) / 60);
$displayMins = $totalMinutes % 60;
echo "Display Format: {$displayDays}d {$displayHours}h";
if ($displayMins > 0) {
    echo " {$displayMins}m";
}
echo " (calendar time)\n";

// Office days (what the classification should be based on)
$officeDaysTotal = $workflow->getTotalEstimatedDays();
echo "Office Days: {$officeDaysTotal} days\n";
echo "Classification: {$workflow->getCalculatedClassification()}\n\n";

echo "Classification Rules:\n";
echo "---------------------\n";
echo "Simple: ≤ 3 days\n";
echo "Complex: 4-7 days\n";
echo "Highly Technical: > 7 days\n\n";

echo "Result:\n";
echo "-------\n";
if ($workflow->getCalculatedClassification() === 'highly_technical') {
    echo "✓ CORRECT: {$officeDaysTotal} office days > 7 = Highly Technical\n";
} elseif ($workflow->getCalculatedClassification() === 'complex') {
    echo "✓ Classification: {$officeDaysTotal} office days (4-7) = Complex\n";
} else {
    echo "✓ Classification: {$officeDaysTotal} office days ≤ 3 = Simple\n";
}

echo "\n\nFrontend Display Explanation:\n";
echo "------------------------------\n";
echo "The 'Total Processing Time' shows {$displayDays}d {$displayHours}h because:\n";
echo "  - This is the ABSOLUTE time in minutes converted to calendar days/hours\n";
echo "  - It represents the total minutes needed: {$totalMinutes} minutes\n";
echo "  - Displayed as: {$displayDays} days × 1440 min/day + {$displayHours} hours × 60 min/hour\n\n";

echo "The 'Workflow Classification' shows '{$workflow->getCalculatedClassification()}' because:\n";
echo "  - The workflow uses '{$workflow->time_calculation_method}' time calculation\n";
echo "  - Business hours: {$workflow->getBusinessHoursStart()} - {$workflow->getBusinessHoursEnd()}\n";

$startTime = \Carbon\Carbon::parse($workflow->getBusinessHoursStart());
$endTime = \Carbon\Carbon::parse($workflow->getBusinessHoursEnd());
$officeHoursPerDay = $startTime->diffInHours($endTime);

echo "  - Office hours per day: {$officeHoursPerDay} hours\n";
echo "  - Total minutes ÷ ({$officeHoursPerDay} hours × 60 min) = {$officeDaysTotal} office days\n";
echo "  - {$officeDaysTotal} days falls into the '{$workflow->getCalculatedClassification()}' category\n";

echo "\n=== Test Complete ===\n";

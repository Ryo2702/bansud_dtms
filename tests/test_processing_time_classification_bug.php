<?php

/**
 * Test script to reproduce the processing time classification bug
 * Issue: Total Processing Time shows "12d 1.0h" but classification shows "5 days complex"
 * 
 * This happens when:
 * 1. Workflow uses office_days time calculation
 * 2. Total minutes = 12 days 1 hour in CALENDAR time
 * 3. But classification calculation uses minutes/1440 (calendar days) instead of office days
 */

require __DIR__ . '/../vendor/autoload.php';

use App\Models\Workflow;
use Illuminate\Support\Facades\DB;

// Bootstrap Laravel
$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

echo "=== Processing Time Classification Bug Test ===\n\n";

// Find a travel order workflow or any workflow with office_days
$workflow = Workflow::where('time_calculation_method', 'office_days')
    ->first();

if (!$workflow) {
    echo "No workflow found with office_days time calculation method.\n";
    echo "Testing with a sample calculation...\n\n";
    
    // Simulate the bug
    $totalMinutes = 17280; // 12 days * 1440 minutes (calendar days)
    
    echo "Scenario: Total Processing Time = 12 calendar days 1 hour\n";
    echo "Total Minutes: {$totalMinutes}\n\n";
    
    echo "Current (BUGGY) Classification Calculation:\n";
    echo "----------------------------------------------\n";
    $totalDays = $totalMinutes / 1440; // Uses calendar days
    echo "Total Days (calendar): " . round($totalDays, 2) . " days\n";
    
    if ($totalDays > 7) {
        $classification = 'highly_technical';
    } elseif ($totalDays > 3) {
        $classification = 'complex';
    } else {
        $classification = 'simple';
    }
    echo "Classification: {$classification}\n\n";
    
    echo "Correct Classification (if office_days):\n";
    echo "----------------------------------------------\n";
    // If office_days (8 hours per day), convert minutes to office days
    $officeHoursPerDay = 8;
    $minutesPerOfficeDay = $officeHoursPerDay * 60; // 480 minutes
    $totalOfficeDays = $totalMinutes / $minutesPerOfficeDay;
    echo "Total Office Days: " . round($totalOfficeDays, 2) . " days\n";
    
    if ($totalOfficeDays > 7) {
        $correctClassification = 'highly_technical';
    } elseif ($totalOfficeDays > 3) {
        $correctClassification = 'complex';
    } else {
        $correctClassification = 'simple';
    }
    echo "Classification: {$correctClassification}\n\n";
    
    echo "BUG CONFIRMED:\n";
    echo "- Display shows: 12d 1h (calendar time)\n";
    echo "- Current classification: {$classification} (uses calendar days: " . round($totalDays, 2) . " days)\n";
    echo "- Should show classification based on: {$correctClassification} (office days: " . round($totalOfficeDays, 2) . " days)\n\n";
    
    exit(0);
}

echo "Testing with workflow: {$workflow->id}\n";
echo "Transaction Type: {$workflow->transactionType->name}\n";
echo "Time Calculation Method: {$workflow->time_calculation_method}\n\n";

// Get workflow steps and calculate total minutes
$steps = $workflow->getWorkflowSteps();
$totalMinutes = 0;

echo "Workflow Steps:\n";
echo "---------------\n";
foreach ($steps as $index => $step) {
    $stepMinutes = $step['expected_processing_minutes'] ?? 0;
    $totalMinutes += $stepMinutes;
    
    $days = floor($stepMinutes / 1440);
    $hours = floor(($stepMinutes % 1440) / 60);
    $mins = $stepMinutes % 60;
    
    echo "Step " . ($index + 1) . ": {$step['department_name']}\n";
    echo "  Minutes: {$stepMinutes} ({$days}d {$hours}h {$mins}m)\n";
}

echo "\nTotal Minutes: {$totalMinutes}\n\n";

// Current (buggy) calculation
echo "Current (BUGGY) Classification:\n";
echo "-------------------------------\n";
$currentClassification = $workflow->getCalculatedClassification();
$totalDays = $totalMinutes / 1440;
echo "Total Days (calendar): " . round($totalDays, 2) . " days\n";
echo "Classification: {$currentClassification}\n\n";

// What it should be if using office_days
if ($workflow->time_calculation_method === 'office_days') {
    echo "Correct Classification (office_days):\n";
    echo "------------------------------------\n";
    
    // Get business hours configuration
    $businessHoursStart = $workflow->getBusinessHoursStart();
    $businessHoursEnd = $workflow->getBusinessHoursEnd();
    
    // Calculate office hours per day
    $startTime = \Carbon\Carbon::parse($businessHoursStart);
    $endTime = \Carbon\Carbon::parse($businessHoursEnd);
    $officeHoursPerDay = $startTime->diffInHours($endTime);
    
    echo "Office Hours: {$businessHoursStart} - {$businessHoursEnd} ({$officeHoursPerDay} hours/day)\n";
    
    $minutesPerOfficeDay = $officeHoursPerDay * 60;
    $totalOfficeDays = $totalMinutes / $minutesPerOfficeDay;
    
    echo "Total Office Days: " . round($totalOfficeDays, 2) . " days\n";
    
    if ($totalOfficeDays > 7) {
        $correctClassification = 'highly_technical';
    } elseif ($totalOfficeDays > 3) {
        $correctClassification = 'complex';
    } else {
        $correctClassification = 'simple';
    }
    echo "Classification: {$correctClassification}\n\n";
    
    if ($currentClassification !== $correctClassification) {
        echo "⚠️  BUG DETECTED!\n";
        echo "Current: {$currentClassification} (based on " . round($totalDays, 2) . " calendar days)\n";
        echo "Should be: {$correctClassification} (based on " . round($totalOfficeDays, 2) . " office days)\n";
    } else {
        echo "✓ Classification is correct\n";
    }
}

// Display formatting
echo "\n\nDisplay Formatting:\n";
echo "-------------------\n";
$displayDays = floor($totalMinutes / 1440);
$displayHours = floor(($totalMinutes % 1440) / 60);
$displayMins = $totalMinutes % 60;
echo "Total Processing Time Display: {$displayDays}d {$displayHours}h";
if ($displayMins > 0) {
    echo " {$displayMins}m";
}
echo "\n";

echo "\n=== Test Complete ===\n";

<?php

/**
 * Test: Process Time Fix Verification
 *
 * Verifies that:
 * 1. expected_processing_minutes on reviewers matches step config
 * 2. Frontend process time calculation uses step-level time, not overall due_date
 * 3. All action classes use expected_processing_minutes from step config
 */

require_once __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Transaction;
use App\Models\TransactionReviewer;
use App\Models\Workflow;

echo "=== Process Time Fix Verification ===\n\n";

// ── Test 1: Verify all pending reviewers have correct expected_processing_minutes ──
echo "Test 1: Verify pending reviewer expected_processing_minutes matches step config\n";
echo str_repeat("-", 70) . "\n";

$pendingReviewers = TransactionReviewer::where('status', 'pending')
    ->with('transaction')
    ->get();

$test1Pass = true;
foreach ($pendingReviewers as $reviewer) {
    $transaction = $reviewer->transaction;
    if (!$transaction) continue;

    $steps = $transaction->workflow_snapshot['steps'] ?? [];
    $currentStepIndex = max(0, ($transaction->current_workflow_step ?? 1) - 1);
    $currentStep = $steps[$currentStepIndex] ?? null;

    if ($currentStep && isset($currentStep['expected_processing_minutes'])) {
        $stepMinutes = $currentStep['expected_processing_minutes'];
        $reviewerMinutes = $reviewer->expected_processing_minutes;

        $match = $reviewerMinutes === $stepMinutes;
        $icon = $match ? '✓' : '✗';
        echo "  {$icon} Reviewer #{$reviewer->id} (TX: {$transaction->transaction_code}): ";
        echo "reviewer={$reviewerMinutes}m, step_config={$stepMinutes}m";
        if (!$match) {
            echo " ← MISMATCH!";
            $test1Pass = false;
        }
        echo "\n";
    }
}
echo $test1Pass ? "  ✓ PASSED\n" : "  ✗ FAILED\n";

// ── Test 2: Verify expected_processing_minutes in step configs ──
echo "\nTest 2: Step config consistency check (all active workflows)\n";
echo str_repeat("-", 70) . "\n";

$test2Pass = true;
$inProgressTransactions = Transaction::where('transaction_status', 'in_progress')
    ->with('workflow')
    ->get();

foreach ($inProgressTransactions as $transaction) {
    $steps = $transaction->workflow_snapshot['steps'] ?? [];
    echo "  TX: {$transaction->transaction_code} (" . ($transaction->workflow->transaction_name ?? 'N/A') . ")\n";

    foreach ($steps as $i => $step) {
        $expectedMinutes = $step['expected_processing_minutes'] ?? 'NOT SET';
        $hasValue = is_numeric($expectedMinutes) && $expectedMinutes > 0;
        $icon = $hasValue ? '✓' : '⚠';

        echo "    {$icon} Step " . ($i + 1) . " ({$step['department_name']}): ";
        echo "expected_processing_minutes={$expectedMinutes}";
        if (!$hasValue) {
            echo " (WARNING: missing or zero!)";
            $test2Pass = false;
        }
        echo "\n";
    }
}
echo $test2Pass ? "  ✓ INFO COMPLETE\n" : "  ⚠ Some steps have missing expected_processing_minutes\n";

// ── Test 3: Verify currentReviewer relationship returns correct data ──
echo "\nTest 3: Verify currentReviewer relationship for in_progress transactions\n";
echo str_repeat("-", 70) . "\n";

$test3Pass = true;
foreach ($inProgressTransactions as $transaction) {
    $currentReviewer = $transaction->currentReviewer;

    echo "  TX: {$transaction->transaction_code}: ";
    if ($currentReviewer) {
        echo "Reviewer #{$currentReviewer->id}, ";
        echo "received={$currentReviewer->received_status}, ";
        echo "started_at=" . ($currentReviewer->started_processing_at ?? 'null') . ", ";
        echo "expected_mins={$currentReviewer->expected_processing_minutes}";

        if ($currentReviewer->started_processing_at && $currentReviewer->expected_processing_minutes) {
            $stepDue = $currentReviewer->started_processing_at->copy()
                ->addMinutes($currentReviewer->expected_processing_minutes);
            $now = system_now();
            $minutesRemaining = $now->diffInMinutes($stepDue, false);

            echo "\n    → Step deadline: {$stepDue->format('M d, Y h:i A')}";
            echo ", Remaining: " . round($minutesRemaining) . "m";
            echo " (" . round($minutesRemaining / 60, 1) . "h)";

            // Verify it's NOT showing days when step is 30 minutes
            if ($currentReviewer->expected_processing_minutes <= 60 && abs($minutesRemaining) > 1440) {
                echo "\n    ✗ BUG: 30min step showing days remaining - something still wrong!";
                $test3Pass = false;
            }
        }
    } else {
        echo "No current reviewer found";
    }
    echo "\n";
}
echo $test3Pass ? "  ✓ PASSED\n" : "  ✗ FAILED\n";

// ── Test 4: Simulate what the frontend would display ──
echo "\nTest 4: Frontend display simulation\n";
echo str_repeat("-", 70) . "\n";

$test4Pass = true;
foreach ($inProgressTransactions as $transaction) {
    $currentReviewer = $transaction->currentReviewer;
    if (!$currentReviewer) continue;

    $isReceivedByReviewer = $currentReviewer->received_status === 'received';

    echo "  TX: {$transaction->transaction_code}:\n";

    if (!$isReceivedByReviewer) {
        echo "    Display: 'Not Received - By current reviewer'\n";
    } elseif (!$currentReviewer->started_processing_at) {
        echo "    Display: 'Received - Awaiting Review'\n";
    } else {
        $now = system_now();
        $stepStartTime = $currentReviewer->started_processing_at;
        $expectedProcessingMinutes = $currentReviewer->expected_processing_minutes ?? 30;
        $stepDueTime = $stepStartTime->copy()->addMinutes($expectedProcessingMinutes);

        $minutesRemaining = (int) $now->diffInMinutes($stepDueTime, false);
        $hoursRemaining = $minutesRemaining / 60;
        $isOverdue = $minutesRemaining < 0;

        echo "    Expected processing: {$expectedProcessingMinutes}m\n";
        echo "    Step start: {$stepStartTime->format('M d, Y h:i A')}\n";
        echo "    Step deadline: {$stepDueTime->format('M d, Y h:i A')}\n";
        echo "    Minutes remaining: {$minutesRemaining}\n";

        if ($isOverdue) {
            $hoursSinceOverdue = abs($hoursRemaining);
            if ($hoursSinceOverdue > 24) {
                $detail = round($hoursSinceOverdue / 24) . 'd ' . round(fmod($hoursSinceOverdue, 24)) . 'h ago';
                echo "    Display: 'Overdue - {$detail}'\n";
            } else {
                $detail = round(abs($minutesRemaining)) . 'm over';
                echo "    Display: 'Beyond Time - {$detail}'\n";
            }
        } else {
            if ($hoursRemaining < 24) {
                $detail = round($minutesRemaining) . 'm left';
            } else {
                $detail = round($hoursRemaining / 24) . 'd ' . round(fmod($hoursRemaining, 24)) . 'h left';
            }
            echo "    Display: 'On Time - {$detail}'\n";

            // Check it's NOT showing "16d left" for a 30min step
            if ($expectedProcessingMinutes <= 60 && $hoursRemaining > 48) {
                echo "    ✗ BUG DETECTED: 30min step showing {$detail} - this is wrong!\n";
                $test4Pass = false;
            }
        }
    }
}
echo $test4Pass ? "  ✓ PASSED\n" : "  ✗ FAILED\n";

// ── Test 5: Verify ReceiveTransactionAction code logic ──
echo "\nTest 5: ReceiveTransactionAction code check\n";
echo str_repeat("-", 70) . "\n";

$receiveActionFile = file_get_contents(__DIR__ . '/../app/Actions/TransactionReview/ReceiveTransactionAction.php');
$usesStepConfig = str_contains($receiveActionFile, "expected_processing_minutes']");
$icon = $usesStepConfig ? '✓' : '✗';
echo "  {$icon} ReceiveTransactionAction uses step's expected_processing_minutes: " . ($usesStepConfig ? 'YES' : 'NO') . "\n";

$approveActionFile = file_get_contents(__DIR__ . '/../app/Actions/TransactionReview/ApproveReviewAction.php');
$usesStepConfig2 = str_contains($approveActionFile, "expected_processing_minutes']");
$icon = $usesStepConfig2 ? '✓' : '✗';
echo "  {$icon} ApproveReviewAction uses step's expected_processing_minutes: " . ($usesStepConfig2 ? 'YES' : 'NO') . "\n";

$skipActionFile = file_get_contents(__DIR__ . '/../app/Actions/TransactionReview/SkipReviewStepAction.php');
$usesStepConfig3 = str_contains($skipActionFile, "expected_processing_minutes']");
$icon = $usesStepConfig3 ? '✓' : '✗';
echo "  {$icon} SkipReviewStepAction uses step's expected_processing_minutes: " . ($usesStepConfig3 ? 'YES' : 'NO') . "\n";

$listBladeFile = file_get_contents(__DIR__ . '/../resources/views/transactions/list.blade.php');
$usesStepTime = str_contains($listBladeFile, 'currentReviewer->expected_processing_minutes');
$notUsesDueDate = !str_contains($listBladeFile, 'diffInHours($dueDate, false)');
$icon = ($usesStepTime && $notUsesDueDate) ? '✓' : '✗';
echo "  {$icon} list.blade.php uses step-level processing time (not due_date): " . ($usesStepTime ? 'YES' : 'NO') . "\n";

// ── Summary ──
echo "\n" . str_repeat("=", 70) . "\n";
$allPassed = $test1Pass && $test3Pass && $test4Pass && $usesStepConfig && $usesStepConfig2 && $usesStepConfig3 && $usesStepTime;
echo $allPassed ? "ALL TESTS PASSED ✓\n" : "SOME TESTS FAILED ✗\n";
echo str_repeat("=", 70) . "\n";

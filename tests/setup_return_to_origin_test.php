<?php

require __DIR__ . '/../vendor/autoload.php';

use App\Models\Transaction;
use App\Models\TransactionReviewer;
use App\Models\Department;
use Illuminate\Support\Facades\DB;

$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo "Setting up Transaction for Return to Origin Test\n";
echo "================================================\n\n";

$transactionCode = 'DTN-20260213-00001';
$transaction = Transaction::where('transaction_code', $transactionCode)->first();

if (!$transaction) {
    echo "❌ Transaction not found.\n";
    exit(1);
}

DB::beginTransaction();

try {
    // Reset any existing pending reviewers to 'testing' status
    $transaction->reviewers()
        ->where('status', 'pending')
        ->update(['status' => 'testing_old']);

    // Create a new pending reviewer at HR (step 2) for testing
    $hrDept = Department::where('name', 'like', '%Human Resources%')->first();
    
    if (!$hrDept || !$hrDept->head) {
        echo "❌ HR Department or head not found.\n";
        DB::rollBack();
        exit(1);
    }

    // Update transaction to step 2 (HR)
    $sanitizedName = strtolower(str_replace([' ', '/', '-', '&', ',', '.', '(', ')'], '_', trim($hrDept->name)));
    $transaction->update([
        'current_state' => "pending_{$sanitizedName}_review",
        'current_workflow_step' => 2,
        'department_id' => $hrDept->id,
    ]);

    $reviewer = TransactionReviewer::create([
        'transaction_id' => $transaction->id,
        'reviewer_id' => $hrDept->head->id,
        'department_id' => $hrDept->id,
        'requested_by' => $transaction->requested_by,
        'status' => 'pending',
        'received_status' => 'received', // Mark as received so we can return it
        'received_at' => now(),
        'started_processing_at' => now(),
        'approve_type' => 'review',
        'due_date' => now()->addMinutes(2910),
        'expected_processing_minutes' => 2910,
        'iteration_number' => 1,
        'revision_number' => 1,
        'selection_type' => 'previous',
    ]);

    DB::commit();

    echo "✅ Setup complete!\n\n";
    echo "Transaction Details:\n";
    echo "  Code: {$transaction->transaction_code}\n";
    echo "  Current Step: {$transaction->current_workflow_step}\n";
    echo "  Current State: {$transaction->current_state}\n";
    echo "  Department: {$transaction->department->name}\n\n";
    
    echo "Pending Reviewer:\n";
    echo "  ID: {$reviewer->id}\n";
    echo "  Name: {$reviewer->reviewer->name}\n";
    echo "  Department: {$reviewer->department->name}\n";
    echo "  Status: {$reviewer->status}\n";
    echo "  Received: {$reviewer->received_status}\n\n";
    
    echo "✓ You can now test 'Return to Origin' from the UI\n";
    echo "  Transaction URL: /transactions/reviews/{$reviewer->id}\n";

} catch (\Exception $e) {
    DB::rollBack();
    echo "❌ Error: " . $e->getMessage() . "\n";
    exit(1);
}

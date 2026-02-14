<?php

require __DIR__ . '/../vendor/autoload.php';

use App\Models\Transaction;
use App\Models\TransactionLog;

$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo "Checking Transaction Logs\n";
echo "=========================\n\n";

$transactionCode = 'DTN-20260213-00001';
$transaction = Transaction::where('transaction_code', $transactionCode)->first();

if (!$transaction) {
    echo "❌ Transaction not found.\n";
    exit(1);
}

$logs = $transaction->transactionLogs()->orderBy('created_at', 'desc')->limit(10)->get();

echo "Recent Transaction Logs:\n";
foreach ($logs as $log) {
    echo "\n[{$log->created_at}] Action: {$log->action}\n";
    echo "  From: {$log->from_state}\n";
    echo "  To: {$log->to_state}\n";
    echo "  By: " . ($log->actionBy->name ?? 'N/A') . "\n";
    echo "  Remarks: {$log->remarks}\n";
    echo str_repeat("-", 80) . "\n";
}

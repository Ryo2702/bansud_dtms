<?php

namespace App\Actions\Transaction;

use App\Helpers\NotificationHelper;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Transaction\TrasactionService;
use App\Services\Transaction\TransactionPrintService;

class CreateTransactionAction
{
    public function __construct(
        protected TrasactionService $transactionService,
        protected TransactionPrintService $printService
    ) {}

    /**
     * Execute the transaction creation action
     */
    public function execute(array $validatedData, User $user): Transaction
    {
        // If requested_by is not provided, default to the creator
        if (!isset($validatedData['requested_by'])) {
            $validatedData['requested_by'] = 'user_' . $user->id;
        }

        // Create the transaction
        $transaction = $this->transactionService->createTransaction(
            $validatedData,
            $user
        );

        // Send notification to requester if different from creator
        if ($transaction->requested_by !== $transaction->created_by || $transaction->requested_by_staff_id) {
            NotificationHelper::notifyTransactionCreatedForRequester($transaction);
        }

        // Print receipt - Temporarily disabled
        //Hi Sir Job this is for the future purposes on it can update that can has print service vie thermal printer
        // $this->printService->printReceipt($transaction);

        return $transaction;
    }
}

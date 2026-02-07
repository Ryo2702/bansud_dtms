<?php

namespace App\Actions\TransactionReview;

use App\Models\TransactionReviewer;

class UpdateDueDateAction
{
    /**
     * Execute the update due date action
     */
    public function execute(TransactionReviewer $reviewer, array $data): void
    {
        $reviewer->update([
            'due_date' => $data['due_date'],
        ]);
    }
}

<?php

namespace Tests\Unit;

use App\Models\TransactionResubmission;
use PHPUnit\Framework\TestCase;

class TransactionResubmissionTest extends TestCase
{
    public function test_transaction_resubmission_fillable_attributes(): void
    {
        $resubmission = new TransactionResubmission();
        
        $expectedFillable = [
            'transaction_id',
            'reviewer_id',
            'department_id',
            'transaction_reviewer_id',
            'previous_step',
            'resubmission_category',
            'remarks',
            'revision_number',
        ];
        
        $this->assertEquals($expectedFillable, $resubmission->getFillable());
    }
}

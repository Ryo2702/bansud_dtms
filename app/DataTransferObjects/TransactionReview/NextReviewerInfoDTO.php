<?php

namespace App\DataTransferObjects\TransactionReview;

use App\Models\User;
use App\Models\TransactionReviewer;

class NextReviewerInfoDTO
{
    public function __construct(
        public readonly ?User $nextReviewer,
        public readonly ?TransactionReviewer $nextReviewerRecord,
        public readonly bool $isLastStep,
    ) {}

    public function hasNextReviewer(): bool
    {
        return $this->nextReviewer !== null;
    }

    public function toArray(): array
    {
        return [
            'next_reviewer' => $this->nextReviewer,
            'next_reviewer_record' => $this->nextReviewerRecord,
            'is_last_step' => $this->isLastStep,
        ];
    }
}

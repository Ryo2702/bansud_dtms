<?php

namespace App\DataTransferObjects\TransactionReview;

class ReviewStatsDTO
{
    public function __construct(
        public readonly int $pending,
        public readonly int $dueToday,
        public readonly int $overdue,
        public readonly int $all,
        public readonly int $reviewed,
    ) {}

    public function toArray(): array
    {
        return [
            'pending' => $this->pending,
            'due_today' => $this->dueToday,
            'overdue' => $this->overdue,
            'all' => $this->all,
            'reviewed' => $this->reviewed,
        ];
    }

    public function hasOverdue(): bool
    {
        return $this->overdue > 0;
    }

    public function hasDueToday(): bool
    {
        return $this->dueToday > 0;
    }

    public function hasPending(): bool
    {
        return $this->pending > 0;
    }
}

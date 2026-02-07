<?php

namespace App\DataTransferObjects\TransactionReview;

class ReviewFiltersDTO
{
    public function __construct(
        public readonly ?string $transactionCode = null,
        public readonly ?string $transactionType = null,
        public readonly ?int $workflowId = null,
        public readonly ?string $dateFrom = null,
        public readonly ?string $dateTo = null,
    ) {}

    public static function fromRequest(array $data): self
    {
        return new self(
            transactionCode: $data['transaction_code'] ?? null,
            transactionType: $data['transaction_type'] ?? null,
            workflowId: isset($data['workflow_id']) ? (int) $data['workflow_id'] : null,
            dateFrom: $data['date_from'] ?? null,
            dateTo: $data['date_to'] ?? null,
        );
    }

    public function toArray(): array
    {
        return [
            'transaction_code' => $this->transactionCode,
            'transaction_type' => $this->transactionType,
            'workflow_id' => $this->workflowId,
            'date_from' => $this->dateFrom,
            'date_to' => $this->dateTo,
        ];
    }

    public function isEmpty(): bool
    {
        return $this->transactionCode === null
            && $this->transactionType === null
            && $this->workflowId === null
            && $this->dateFrom === null
            && $this->dateTo === null;
    }
}

<?php

namespace App\DataTransferObjects\TransactionReview;

class SortingOptionsDTO
{
    public function __construct(
        public readonly string $sortBy = 'due_date',
        public readonly string $sortOrder = 'asc',
    ) {}

    public static function fromRequest(array $data): self
    {
        $sortBy = $data['sort_by'] ?? 'due_date';
        $sortOrder = $data['sort_order'] ?? 'asc';

        // Validate sort order
        $sortOrder = in_array(strtolower($sortOrder), ['asc', 'desc'])
            ? strtolower($sortOrder)
            : 'asc';

        return new self(
            sortBy: $sortBy,
            sortOrder: $sortOrder,
        );
    }

    public function isAscending(): bool
    {
        return $this->sortOrder === 'asc';
    }

    public function isDescending(): bool
    {
        return $this->sortOrder === 'desc';
    }

    public function toArray(): array
    {
        return [
            'sort_by' => $this->sortBy,
            'sort_order' => $this->sortOrder,
        ];
    }
}

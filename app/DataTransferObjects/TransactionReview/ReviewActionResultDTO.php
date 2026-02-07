<?php

namespace App\DataTransferObjects\TransactionReview;

class ReviewActionResultDTO
{
    public function __construct(
        public readonly bool $success,
        public readonly string $message,
        public readonly ?array $data = null,
    ) {}

    public static function success(string $message, ?array $data = null): self
    {
        return new self(
            success: true,
            message: $message,
            data: $data,
        );
    }

    public static function failure(string $message): self
    {
        return new self(
            success: false,
            message: $message,
        );
    }

    public function isSuccess(): bool
    {
        return $this->success;
    }

    public function isFailure(): bool
    {
        return !$this->success;
    }

    public function getData(string $key, mixed $default = null): mixed
    {
        return $this->data[$key] ?? $default;
    }
}

<?php

namespace App\Services\User;

use Illuminate\Support\Str;

class VerificationTokenService
{
    /**
     * Generate a secure random token
     *
     * @return string
     */
    public function generate(): string
    {
        return Str::random(64);
    }

    /**
     * Hash the token for storage
     *
     * @param string $token
     * @return string
     */
    public function hash(string $token): string
    {
        return hash('sha256', $token);
    }

    /**
     * Verify if a token matches the hashed version
     *
     * @param string $token
     * @param string $hashedToken
     * @return bool
     */
    public function verify(string $token, string $hashedToken): bool
    {
        return hash_equals($hashedToken, $this->hash($token));
    }

    /**
     * Generate and hash a token
     *
     * @return array ['raw' => string, 'hashed' => string]
     */
    public function generateAndHash(): array
    {
        $raw = $this->generate();
        
        return [
            'raw' => $raw,
            'hashed' => $this->hash($raw)
        ];
    }
}
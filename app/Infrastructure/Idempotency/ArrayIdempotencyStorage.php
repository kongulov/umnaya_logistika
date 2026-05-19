<?php

namespace App\Infrastructure\Idempotency;

use App\Contracts\IdempotencyStorageInterface;

final class ArrayIdempotencyStorage implements IdempotencyStorageInterface
{
    /** @var array<string, string> */
    private array $values = [];

    /** @var array<string, bool> */
    private array $locks = [];

    public function acquireLock(string $idempotencyKey): bool
    {
        if (isset($this->locks[$idempotencyKey]))
        {
            return false;
        }

        $this->locks[$idempotencyKey] = true;

        return true;
    }

    public function get(string $idempotencyKey): ?string
    {
        return $this->values[$idempotencyKey] ?? null;
    }

    public function put(string $idempotencyKey, string $payload, int $ttlSeconds): void
    {
        $this->values[$idempotencyKey] = $payload;
    }

    public function releaseLock(string $idempotencyKey): void
    {
        unset($this->locks[$idempotencyKey]);
    }
}

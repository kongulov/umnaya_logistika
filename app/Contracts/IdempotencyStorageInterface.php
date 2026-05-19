<?php

namespace App\Contracts;

interface IdempotencyStorageInterface
{
    public function acquireLock(string $idempotencyKey): bool;

    public function get(string $idempotencyKey): ?string;

    public function put(string $idempotencyKey, string $payload, int $ttlSeconds): void;

    public function releaseLock(string $idempotencyKey): void;
}

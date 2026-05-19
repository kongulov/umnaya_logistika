<?php

namespace App\Services\Notification;

use App\Contracts\IdempotencyStorageInterface;
use App\Dto\BulkNotificationDispatchResultDto;

final class IdempotencyService
{
    public function __construct(
        private readonly IdempotencyStorageInterface $idempotencyStorage,
    ) {
    }

    public function findCachedResult(string $idempotencyKey): ?BulkNotificationDispatchResultDto
    {
        $cachedPayload = $this->idempotencyStorage->get($idempotencyKey);

        if ($cachedPayload === null)
        {
            return null;
        }

        $decodedPayload = json_decode($cachedPayload, true, 512, JSON_THROW_ON_ERROR);

        return BulkNotificationDispatchResultDto::fromArray($decodedPayload);
    }

    public function acquireProcessingLock(string $idempotencyKey): bool
    {
        return $this->idempotencyStorage->acquireLock($idempotencyKey);
    }

    public function storeResult(
        string $idempotencyKey,
        BulkNotificationDispatchResultDto $result,
        int $ttlSeconds,
    ): void
    {
        $this->idempotencyStorage->put(
            $idempotencyKey,
            json_encode($result->toArray(), JSON_THROW_ON_ERROR),
            $ttlSeconds,
        );
    }

    public function releaseProcessingLock(string $idempotencyKey): void
    {
        $this->idempotencyStorage->releaseLock($idempotencyKey);
    }
}

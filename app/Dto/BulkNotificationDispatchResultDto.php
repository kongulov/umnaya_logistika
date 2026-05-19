<?php

namespace App\Dto;

final readonly class BulkNotificationDispatchResultDto
{
    /**
     * @param list<string> $notificationIds
     */
    public function __construct(
        public string $batchId,
        public array $notificationIds,
        public bool $isReplayedFromIdempotencyCache,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'batch_id' => $this->batchId,
            'notification_ids' => $this->notificationIds,
            'is_replayed' => $this->isReplayedFromIdempotencyCache,
        ];
    }

    /**
     * @param array<string, mixed> $payload
     */
    public static function fromArray(array $payload): self
    {
        return new self(
            batchId: $payload['batch_id'],
            notificationIds: $payload['notification_ids'],
            isReplayedFromIdempotencyCache: $payload['is_replayed'],
        );
    }
}

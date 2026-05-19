<?php

namespace App\Dto;

final readonly class QueueDeliveryMessageDto
{
    public function __construct(
        public string $notificationId,
        public int $attemptNumber,
    ) {
    }

    public function toJson(): string
    {
        return json_encode(
            [
                'notification_id' => $this->notificationId,
                'attempt_number' => $this->attemptNumber,
            ],
            JSON_THROW_ON_ERROR,
        );
    }

    public static function fromJson(string $json): self
    {
        $payload = json_decode($json, true, 512, JSON_THROW_ON_ERROR);

        return new self(
            notificationId: $payload['notification_id'],
            attemptNumber: $payload['attempt_number'],
        );
    }
}

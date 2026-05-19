<?php

namespace Tests\Support;

use App\Contracts\NotificationQueuePublisherInterface;
use App\Dto\QueueDeliveryMessageDto;
use App\Enums\NotificationPriorityEnum;

final class RecordingNotificationQueuePublisher implements NotificationQueuePublisherInterface
{
    /** @var list<array{message: QueueDeliveryMessageDto, priority: NotificationPriorityEnum}> */
    public array $publishedMessages = [];

    public function publish(
        QueueDeliveryMessageDto $message,
        NotificationPriorityEnum $priority,
    ): void
    {
        $this->publishedMessages[] = [
            'message' => $message,
            'priority' => $priority,
        ];
    }
}

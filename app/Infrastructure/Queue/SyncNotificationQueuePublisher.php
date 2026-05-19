<?php

namespace App\Infrastructure\Queue;

use App\Contracts\NotificationQueuePublisherInterface;
use App\Dto\QueueDeliveryMessageDto;
use App\Enums\NotificationPriorityEnum;
use App\Services\Notification\NotificationDeliveryService;

final class SyncNotificationQueuePublisher implements NotificationQueuePublisherInterface
{
    public function __construct(
        private readonly NotificationDeliveryService $notificationDeliveryService,
    ) {
    }

    public function publish(
        QueueDeliveryMessageDto $message,
        NotificationPriorityEnum $priority,
    ): void
    {
        $this->notificationDeliveryService->processDeliveryMessage($message);
    }
}

<?php

namespace App\Contracts;

use App\Enums\NotificationPriorityEnum;
use App\Dto\QueueDeliveryMessageDto;

interface NotificationQueuePublisherInterface
{
    public function publish(
        QueueDeliveryMessageDto $message,
        NotificationPriorityEnum $priority,
    ): void;
}

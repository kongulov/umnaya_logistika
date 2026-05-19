<?php

namespace App\Services\Notification;

use App\Contracts\NotificationGatewayInterface;
use App\Enums\NotificationChannelEnum;
use App\Exceptions\ContextAwareException;
use App\Infrastructure\Notification\EmailNotificationGateway;
use App\Infrastructure\Notification\SmsNotificationGateway;

final class NotificationGatewayResolver
{
    public function __construct(
        private readonly SmsNotificationGateway $smsNotificationGateway,
        private readonly EmailNotificationGateway $emailNotificationGateway,
    ) {
    }

    public function resolve(NotificationChannelEnum $channel): NotificationGatewayInterface
    {
        if ($channel === NotificationChannelEnum::Sms)
        {
            return $this->smsNotificationGateway;
        }

        if ($channel === NotificationChannelEnum::Email)
        {
            return $this->emailNotificationGateway;
        }

        throw new ContextAwareException(
            'Notification channel is not supported.',
            ['channel' => $channel->value],
            0,
            null,
        );
    }
}

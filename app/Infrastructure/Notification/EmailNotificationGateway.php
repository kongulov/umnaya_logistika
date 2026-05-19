<?php

namespace App\Infrastructure\Notification;

use App\Contracts\NotificationGatewayInterface;
use App\Dto\GatewaySendResultDto;
use App\Exceptions\GatewayTemporaryUnavailableException;
use App\Models\Notification;
use Illuminate\Support\Facades\Log;

final class EmailNotificationGateway implements NotificationGatewayInterface
{
    public const INVALID_SUBSCRIBER_PREFIX = 'invalid-email:';

    public const TEMPORARY_FAILURE_SUBSCRIBER_PREFIX = 'temp-fail-email:';

    public function send(Notification $notification): GatewaySendResultDto
    {
        if (str_starts_with($notification->subscriber_id, self::INVALID_SUBSCRIBER_PREFIX))
        {
            return GatewaySendResultDto::permanentFailure('Email subscriber is invalid.');
        }

        if (str_starts_with($notification->subscriber_id, self::TEMPORARY_FAILURE_SUBSCRIBER_PREFIX))
        {
            throw new GatewayTemporaryUnavailableException(
                'Email gateway is temporarily unavailable.',
                ['notification_id' => $notification->id],
                0,
                null,
            );
        }

        Log::info('email_gateway_send', [
            'notification_id' => $notification->id,
            'subscriber_id' => $notification->subscriber_id,
        ]);

        return GatewaySendResultDto::success();
    }
}

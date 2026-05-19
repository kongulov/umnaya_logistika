<?php

namespace App\Services\Notification;

use App\Dto\GatewaySendResultDto;
use App\Dto\QueueDeliveryMessageDto;
use App\Enums\NotificationStatusEnum;
use App\Exceptions\GatewayPermanentFailureException;
use App\Exceptions\GatewayTemporaryUnavailableException;
use App\Models\Notification;
use Illuminate\Support\Facades\DB;

final class NotificationDeliveryService
{
    public function __construct(
        private readonly NotificationGatewayResolver $notificationGatewayResolver,
    ) {
    }

    public function processDeliveryMessage(QueueDeliveryMessageDto $message): void
    {
        $notification = Notification::query()->find($message->notificationId);

        if ($notification === null)
        {
            return;
        }

        if ($this->isTerminalStatus($notification->status))
        {
            return;
        }

        if ($notification->status !== NotificationStatusEnum::Queued)
        {
            return;
        }

        $lockedNotification = $this->lockQueuedNotification($notification->id);

        if ($lockedNotification === null)
        {
            return;
        }

        $lockedNotification->attempt_count = $message->attemptNumber;
        $lockedNotification->save();

        try
        {
            $gateway = $this->notificationGatewayResolver->resolve($lockedNotification->channel);
            $sendResult = $gateway->send($lockedNotification);
            $this->applyGatewayResult($lockedNotification, $sendResult);
        }
        catch (GatewayTemporaryUnavailableException $exception)
        {
            $this->handleTemporaryFailure($lockedNotification, $exception->getMessage());

            $lockedNotification->refresh();

            if ($lockedNotification->status === NotificationStatusEnum::Queued)
            {
                throw $exception;
            }
        }
    }

    public function markDeliveredAfterProviderConfirmation(string $notificationId): void
    {
        $notification = Notification::query()->find($notificationId);

        if ($notification === null)
        {
            return;
        }

        if ($notification->status !== NotificationStatusEnum::Sent)
        {
            return;
        }

        $notification->status = NotificationStatusEnum::Delivered;
        $notification->delivered_at = now();
        $notification->save();
    }

    private function applyGatewayResult(
        Notification $notification,
        GatewaySendResultDto $sendResult,
    ): void
    {
        if ($sendResult->isSuccessful)
        {
            $notification->status = NotificationStatusEnum::Sent;
            $notification->sent_at = now();
            $notification->save();

            $this->markDeliveredAfterProviderConfirmation($notification->id);

            return;
        }

        if ($sendResult->isPermanentFailure)
        {
            $notification->status = NotificationStatusEnum::Discarded;
            $notification->discarded_at = now();
            $notification->failure_reason = $sendResult->failureReason;
            $notification->save();

            return;
        }

        if ($sendResult->isTemporaryFailure)
        {
            $this->handleTemporaryFailure(
                $notification,
                $sendResult->failureReason ?? 'Temporary gateway failure.',
            );

            throw new GatewayTemporaryUnavailableException(
                $sendResult->failureReason ?? 'Temporary gateway failure.',
                ['notification_id' => $notification->id],
                0,
                null,
            );
        }
    }

    private function handleTemporaryFailure(Notification $notification, string $reason): void
    {
        $maxAttempts = (int) config('notifications.max_delivery_attempts');

        if ($notification->attempt_count >= $maxAttempts)
        {
            $notification->status = NotificationStatusEnum::Discarded;
            $notification->discarded_at = now();
            $notification->failure_reason = $reason;
            $notification->save();

            return;
        }

        $notification->failure_reason = $reason;
        $notification->save();
    }

    private function lockQueuedNotification(string $notificationId): ?Notification
    {
        return DB::transaction(function () use ($notificationId): ?Notification {
            $notification = Notification::query()
                ->where('id', $notificationId)
                ->where('status', NotificationStatusEnum::Queued)
                ->lockForUpdate()
                ->first();

            return $notification;
        });
    }

    private function isTerminalStatus(NotificationStatusEnum $status): bool
    {
        return $status === NotificationStatusEnum::Delivered
            || $status === NotificationStatusEnum::Discarded;
    }
}

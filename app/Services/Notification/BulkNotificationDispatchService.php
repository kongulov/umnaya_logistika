<?php

namespace App\Services\Notification;

use App\Contracts\NotificationQueuePublisherInterface;
use App\Dto\BulkNotificationDispatchResultDto;
use App\Dto\QueueDeliveryMessageDto;
use App\Enums\NotificationChannelEnum;
use App\Enums\NotificationPriorityEnum;
use App\Enums\NotificationStatusEnum;
use App\Models\Notification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class BulkNotificationDispatchService
{
    public function __construct(
        private readonly IdempotencyService $idempotencyService,
        private readonly NotificationQueuePublisherInterface $notificationQueuePublisher,
        private readonly NotificationDeliveryService $notificationDeliveryService,
    ) {
    }

    /**
     * @param list<string> $subscriberIds
     */
    public function dispatch(
        string $idempotencyKey,
        NotificationChannelEnum $channel,
        string $message,
        NotificationPriorityEnum $priority,
        array $subscriberIds,
    ): BulkNotificationDispatchResultDto
    {
        $cachedResult = $this->idempotencyService->findCachedResult($idempotencyKey);

        if ($cachedResult !== null)
        {
            return new BulkNotificationDispatchResultDto(
                batchId: $cachedResult->batchId,
                notificationIds: $cachedResult->notificationIds,
                isReplayedFromIdempotencyCache: true,
            );
        }

        $lockAcquired = $this->idempotencyService->acquireProcessingLock($idempotencyKey);

        if (! $lockAcquired)
        {
            $cachedAfterLock = $this->idempotencyService->findCachedResult($idempotencyKey);

            if ($cachedAfterLock !== null)
            {
                return new BulkNotificationDispatchResultDto(
                    batchId: $cachedAfterLock->batchId,
                    notificationIds: $cachedAfterLock->notificationIds,
                    isReplayedFromIdempotencyCache: true,
                );
            }
        }

        try
        {
            $batchId = (string) Str::uuid();
            $notificationIds = $this->createNotifications(
                $batchId,
                $idempotencyKey,
                $channel,
                $message,
                $priority,
                $subscriberIds,
            );

            $this->enqueueNotifications($notificationIds, $priority);

            $result = new BulkNotificationDispatchResultDto(
                batchId: $batchId,
                notificationIds: $notificationIds,
                isReplayedFromIdempotencyCache: false,
            );

            $ttlSeconds = (int) config('notifications.idempotency_ttl_seconds');
            $this->idempotencyService->storeResult($idempotencyKey, $result, $ttlSeconds);

            return $result;
        }
        finally
        {
            $this->idempotencyService->releaseProcessingLock($idempotencyKey);
        }
    }

    /**
     * @param list<string> $subscriberIds
     *
     * @return list<string>
     */
    private function createNotifications(
        string $batchId,
        string $idempotencyKey,
        NotificationChannelEnum $channel,
        string $message,
        NotificationPriorityEnum $priority,
        array $subscriberIds,
    ): array
    {
        $notificationIds = [];
        $queuedAt = now();

        DB::transaction(function () use (
            $batchId,
            $idempotencyKey,
            $channel,
            $message,
            $priority,
            $subscriberIds,
            $queuedAt,
            &$notificationIds,
        ): void {
            foreach ($subscriberIds as $subscriberId)
            {
                $notification = Notification::query()->create([
                    'batch_id' => $batchId,
                    'subscriber_id' => $subscriberId,
                    'channel' => $channel,
                    'message' => $message,
                    'priority' => $priority,
                    'status' => NotificationStatusEnum::Queued,
                    'idempotency_key' => $idempotencyKey,
                    'attempt_count' => 0,
                    'queued_at' => $queuedAt,
                ]);

                $notificationIds[] = $notification->id;
            }
        });

        return $notificationIds;
    }

    /**
     * @param list<string> $notificationIds
     */
    private function enqueueNotifications(array $notificationIds, NotificationPriorityEnum $priority): void
    {
        foreach ($notificationIds as $notificationId)
        {
            $queueMessage = new QueueDeliveryMessageDto(
                notificationId: $notificationId,
                attemptNumber: 1,
            );

            if ($priority === NotificationPriorityEnum::Transactional)
            {
                $this->notificationDeliveryService->processDeliveryMessage($queueMessage);
            }

            $this->notificationQueuePublisher->publish($queueMessage, $priority);
        }
    }
}

<?php

namespace Tests\Unit\Services;

use App\Dto\QueueDeliveryMessageDto;
use App\Enums\NotificationChannelEnum;
use App\Enums\NotificationPriorityEnum;
use App\Enums\NotificationStatusEnum;
use App\Exceptions\GatewayTemporaryUnavailableException;
use App\Models\Notification;
use App\Services\Notification\NotificationDeliveryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class NotificationDeliveryServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_temporary_failure_is_retried_until_discarded(): void
    {
        $notification = Notification::query()->create([
            'batch_id' => '00000000-0000-0000-0000-000000000099',
            'subscriber_id' => 'temp-fail-sms:subscriber',
            'channel' => NotificationChannelEnum::Sms,
            'message' => 'Retry me',
            'priority' => NotificationPriorityEnum::Marketing,
            'status' => NotificationStatusEnum::Queued,
            'idempotency_key' => 'retry-key',
            'attempt_count' => 0,
            'queued_at' => now(),
        ]);

        $deliveryService = $this->app->make(NotificationDeliveryService::class);
        $maxAttempts = (int) config('notifications.max_delivery_attempts');

        for ($attempt = 1; $attempt < $maxAttempts; $attempt++)
        {
            try
            {
                $deliveryService->processDeliveryMessage(
                    new QueueDeliveryMessageDto(
                        notificationId: $notification->id,
                        attemptNumber: $attempt,
                    ),
                );
            }
            catch (GatewayTemporaryUnavailableException)
            {
                $notification->refresh();
                $this->assertSame(NotificationStatusEnum::Queued, $notification->status);
            }
        }

        $deliveryService->processDeliveryMessage(
            new QueueDeliveryMessageDto(
                notificationId: $notification->id,
                attemptNumber: $maxAttempts,
            ),
        );

        $notification->refresh();

        $this->assertSame(NotificationStatusEnum::Discarded, $notification->status);
    }

    public function test_processing_twice_does_not_send_duplicate_delivery(): void
    {
        $notification = Notification::query()->create([
            'batch_id' => '00000000-0000-0000-0000-000000000100',
            'subscriber_id' => 'duplicate-user',
            'channel' => NotificationChannelEnum::Email,
            'message' => 'Once',
            'priority' => NotificationPriorityEnum::Marketing,
            'status' => NotificationStatusEnum::Queued,
            'idempotency_key' => 'duplicate-key',
            'attempt_count' => 0,
            'queued_at' => now(),
        ]);

        $deliveryService = $this->app->make(NotificationDeliveryService::class);
        $message = new QueueDeliveryMessageDto(
            notificationId: $notification->id,
            attemptNumber: 1,
        );

        $deliveryService->processDeliveryMessage($message);
        $deliveryService->processDeliveryMessage($message);

        $notification->refresh();

        $this->assertSame(NotificationStatusEnum::Delivered, $notification->status);
        $this->assertSame(1, $notification->attempt_count);
    }
}

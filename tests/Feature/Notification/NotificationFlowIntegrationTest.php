<?php

namespace Tests\Feature\Notification;

use App\Enums\NotificationChannelEnum;
use App\Enums\NotificationPriorityEnum;
use App\Enums\NotificationStatusEnum;
use App\Models\Notification;
use App\Services\Notification\NotificationDeliveryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\Support\RecordingNotificationQueuePublisher;
use Tests\TestCase;

final class NotificationFlowIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private RecordingNotificationQueuePublisher $recordingPublisher;

    protected function setUp(): void
    {
        parent::setUp();

        $this->recordingPublisher = new RecordingNotificationQueuePublisher;
        $this->app->instance(RecordingNotificationQueuePublisher::class, $this->recordingPublisher);
        $this->app->instance(
            \App\Contracts\NotificationQueuePublisherInterface::class,
            $this->recordingPublisher,
        );
    }

    public function test_marketing_bulk_flows_from_queue_to_delivered_status_and_gateway(): void
    {
        $idempotencyKey = (string) Str::uuid();
        $subscriberId = 'user-marketing-1';

        $response = $this->postJson('/api/v1/notifications/bulk', [
            'channel' => NotificationChannelEnum::Sms->value,
            'message' => 'Marketing campaign',
            'priority' => NotificationPriorityEnum::Marketing->value,
            'recipient_ids' => [$subscriberId],
        ], [
            'X-Idempotency-Key' => $idempotencyKey,
        ]);

        $response->assertAccepted();
        $notificationId = $response->json('data.notification_ids.0');

        $this->assertDatabaseHas('notifications', [
            'id' => $notificationId,
            'status' => NotificationStatusEnum::Queued->value,
        ]);

        $publishedMessage = $this->recordingPublisher->publishedMessages[0]['message'];
        $deliveryService = $this->app->make(NotificationDeliveryService::class);
        $deliveryService->processDeliveryMessage($publishedMessage);

        $this->assertDatabaseHas('notifications', [
            'id' => $notificationId,
            'status' => NotificationStatusEnum::Delivered->value,
        ]);

    }

    public function test_idempotent_bulk_request_does_not_duplicate_notifications(): void
    {
        $idempotencyKey = (string) Str::uuid();
        $payload = [
            'channel' => NotificationChannelEnum::Email->value,
            'message' => 'Hello',
            'priority' => NotificationPriorityEnum::Marketing->value,
            'recipient_ids' => ['user-1', 'user-2'],
        ];
        $headers = ['X-Idempotency-Key' => $idempotencyKey];

        $firstResponse = $this->postJson('/api/v1/notifications/bulk', $payload, $headers);
        $secondResponse = $this->postJson('/api/v1/notifications/bulk', $payload, $headers);

        $firstResponse->assertAccepted();
        $secondResponse->assertOk()
            ->assertJsonPath('data.is_replayed', true)
            ->assertJsonPath('data.batch_id', $firstResponse->json('data.batch_id'));

        $this->assertSame(2, Notification::query()->count());
    }

    public function test_invalid_subscriber_is_discarded(): void
    {
        $idempotencyKey = (string) Str::uuid();

        $response = $this->postJson('/api/v1/notifications/bulk', [
            'channel' => NotificationChannelEnum::Sms->value,
            'message' => 'OTP code',
            'priority' => NotificationPriorityEnum::Transactional->value,
            'recipient_ids' => ['invalid-sms:+70000000000'],
        ], [
            'X-Idempotency-Key' => $idempotencyKey,
        ]);

        $response->assertAccepted();

        $notificationId = $response->json('data.notification_ids.0');

        $this->assertDatabaseHas('notifications', [
            'id' => $notificationId,
            'status' => NotificationStatusEnum::Discarded->value,
        ]);
    }

    public function test_transactional_notification_is_delivered_before_queued_marketing(): void
    {
        $marketingKey = (string) Str::uuid();
        $transactionalKey = (string) Str::uuid();

        $marketingResponse = $this->postJson('/api/v1/notifications/bulk', [
            'channel' => NotificationChannelEnum::Sms->value,
            'message' => 'Sale 50%',
            'priority' => NotificationPriorityEnum::Marketing->value,
            'recipient_ids' => ['marketing-user'],
        ], [
            'X-Idempotency-Key' => $marketingKey,
        ]);

        $marketingNotificationId = $marketingResponse->json('data.notification_ids.0');

        $transactionalResponse = $this->postJson('/api/v1/notifications/bulk', [
            'channel' => NotificationChannelEnum::Sms->value,
            'message' => 'Access code 1234',
            'priority' => NotificationPriorityEnum::Transactional->value,
            'recipient_ids' => ['transactional-user'],
        ], [
            'X-Idempotency-Key' => $transactionalKey,
        ]);

        $transactionalNotificationId = $transactionalResponse->json('data.notification_ids.0');

        $this->assertDatabaseHas('notifications', [
            'id' => $transactionalNotificationId,
            'status' => NotificationStatusEnum::Delivered->value,
        ]);

        $this->assertDatabaseHas('notifications', [
            'id' => $marketingNotificationId,
            'status' => NotificationStatusEnum::Queued->value,
        ]);
    }

    public function test_subscriber_notification_history_endpoint_returns_statuses(): void
    {
        $subscriberId = 'history-user';
        $idempotencyKey = (string) Str::uuid();

        $this->postJson('/api/v1/notifications/bulk', [
            'channel' => NotificationChannelEnum::Email->value,
            'message' => 'Welcome',
            'priority' => NotificationPriorityEnum::Transactional->value,
            'recipient_ids' => [$subscriberId],
        ], [
            'X-Idempotency-Key' => $idempotencyKey,
        ])->assertAccepted();

        $historyResponse = $this->getJson('/api/v1/subscribers/'.$subscriberId.'/notifications');

        $historyResponse->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.status', NotificationStatusEnum::Delivered->value)
            ->assertJsonPath('data.0.subscriber_id', $subscriberId);
    }
}

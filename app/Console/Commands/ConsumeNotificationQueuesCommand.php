<?php

namespace App\Console\Commands;

use App\Dto\QueueDeliveryMessageDto;
use App\Enums\NotificationPriorityEnum;
use App\Exceptions\GatewayTemporaryUnavailableException;
use App\Infrastructure\Queue\RabbitMqConnectionFactory;
use App\Models\Notification;
use App\Services\Notification\NotificationDeliveryService;
use Illuminate\Console\Command;
use PhpAmqpLib\Channel\AMQPChannel;
use PhpAmqpLib\Connection\AMQPStreamConnection;
use PhpAmqpLib\Message\AMQPMessage;

final class ConsumeNotificationQueuesCommand extends Command
{
    private const OPTION_ONCE = 'once';

    protected $signature = 'notifications:consume {--once : Process a single message and exit}';

    protected $description = 'Consume notification delivery messages from RabbitMQ with critical queue priority';

    public function handle(
        RabbitMqConnectionFactory $connectionFactory,
        NotificationDeliveryService $notificationDeliveryService,
    ): int
    {
        $connection = $connectionFactory->createConnection();
        $channel = $connection->channel();

        $criticalQueue = (string) config('notifications.queues.critical');
        $marketingQueue = (string) config('notifications.queues.marketing');

        $this->declareQueue($channel, $criticalQueue);
        $this->declareQueue($channel, $marketingQueue);

        $shouldContinue = true;

        while ($shouldContinue)
        {
            $message = $this->fetchNextMessage($channel, $criticalQueue, $marketingQueue);

            if ($message === null)
            {
                usleep(200000);

                continue;
            }

            $this->processMessage(
                $channel,
                $message,
                $notificationDeliveryService,
                $criticalQueue,
                $marketingQueue,
            );

            if ($this->option(self::OPTION_ONCE))
            {
                $shouldContinue = false;
            }
        }

        $channel->close();
        $connection->close();

        return self::SUCCESS;
    }

    private function fetchNextMessage(
        AMQPChannel $channel,
        string $criticalQueue,
        string $marketingQueue,
    ): ?AMQPMessage
    {
        $criticalMessage = $channel->basic_get($criticalQueue);

        if ($criticalMessage instanceof AMQPMessage)
        {
            return $criticalMessage;
        }

        return $channel->basic_get($marketingQueue);
    }

    private function processMessage(
        AMQPChannel $channel,
        AMQPMessage $message,
        NotificationDeliveryService $notificationDeliveryService,
        string $criticalQueue,
        string $marketingQueue,
    ): void
    {
        $queueMessage = QueueDeliveryMessageDto::fromJson($message->getBody());

        try
        {
            $notificationDeliveryService->processDeliveryMessage($queueMessage);
            $channel->basic_ack($message->getDeliveryTag());
        }
        catch (GatewayTemporaryUnavailableException)
        {
            $this->handleRetry(
                $channel,
                $message,
                $queueMessage,
                $criticalQueue,
                $marketingQueue,
            );
        }
    }

    private function handleRetry(
        AMQPChannel $channel,
        AMQPMessage $message,
        QueueDeliveryMessageDto $queueMessage,
        string $criticalQueue,
        string $marketingQueue,
    ): void
    {
        $maxAttempts = (int) config('notifications.max_delivery_attempts');
        $nextAttempt = $queueMessage->attemptNumber + 1;

        $channel->basic_ack($message->getDeliveryTag());

        if ($nextAttempt > $maxAttempts)
        {
            return;
        }

        $retryMessage = new QueueDeliveryMessageDto(
            notificationId: $queueMessage->notificationId,
            attemptNumber: $nextAttempt,
        );

        $targetQueue = $this->resolveRetryQueueName(
            $queueMessage->notificationId,
            $criticalQueue,
            $marketingQueue,
        );

        $channel->basic_publish(
            new AMQPMessage(
                $retryMessage->toJson(),
                ['delivery_mode' => AMQPMessage::DELIVERY_MODE_PERSISTENT],
            ),
            '',
            $targetQueue,
        );
    }

    private function resolveRetryQueueName(
        string $notificationId,
        string $criticalQueue,
        string $marketingQueue,
    ): string
    {
        $notification = Notification::query()->find($notificationId);

        if (
            $notification !== null
            && $notification->priority === NotificationPriorityEnum::Transactional
        )
        {
            return $criticalQueue;
        }

        return $marketingQueue;
    }

    private function declareQueue(AMQPChannel $channel, string $queueName): void
    {
        $channel->queue_declare(
            $queueName,
            false,
            true,
            false,
            false,
        );
    }
}

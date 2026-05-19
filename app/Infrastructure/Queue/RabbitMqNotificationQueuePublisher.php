<?php

namespace App\Infrastructure\Queue;

use App\Contracts\NotificationQueuePublisherInterface;
use App\Dto\QueueDeliveryMessageDto;
use App\Enums\NotificationPriorityEnum;
use PhpAmqpLib\Channel\AMQPChannel;
use PhpAmqpLib\Message\AMQPMessage;

final class RabbitMqNotificationQueuePublisher implements NotificationQueuePublisherInterface
{
    public function __construct(
        private readonly RabbitMqConnectionFactory $connectionFactory,
    ) {
    }

    public function publish(
        QueueDeliveryMessageDto $message,
        NotificationPriorityEnum $priority,
    ): void
    {
        $queueName = $this->resolveQueueName($priority);
        $connection = $this->connectionFactory->createConnection();
        $channel = $connection->channel();

        $this->declareQueue($channel, $queueName);

        $amqpMessage = new AMQPMessage(
            $message->toJson(),
            [
                'delivery_mode' => AMQPMessage::DELIVERY_MODE_PERSISTENT,
                'content_type' => 'application/json',
            ],
        );

        $channel->basic_publish($amqpMessage, '', $queueName);

        $channel->close();
        $connection->close();
    }

    private function resolveQueueName(NotificationPriorityEnum $priority): string
    {
        if ($priority === NotificationPriorityEnum::Transactional)
        {
            return (string) config('notifications.queues.critical');
        }

        return (string) config('notifications.queues.marketing');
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

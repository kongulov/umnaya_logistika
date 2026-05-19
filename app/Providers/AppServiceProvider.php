<?php

namespace App\Providers;

use App\Contracts\IdempotencyStorageInterface;
use App\Contracts\NotificationQueuePublisherInterface;
use App\Infrastructure\Idempotency\ArrayIdempotencyStorage;
use App\Infrastructure\Idempotency\RedisIdempotencyStorage;
use App\Infrastructure\Queue\RabbitMqNotificationQueuePublisher;
use App\Infrastructure\Queue\SyncNotificationQueuePublisher;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(
            IdempotencyStorageInterface::class,
            $this->resolveIdempotencyStorageImplementation(),
        );

        $this->app->singleton(
            NotificationQueuePublisherInterface::class,
            $this->resolveQueuePublisherImplementation(),
        );
    }

    public function boot(): void
    {
        //
    }

    private function resolveIdempotencyStorageImplementation(): string
    {
        if ($this->app->environment('testing'))
        {
            return ArrayIdempotencyStorage::class;
        }

        $driver = env('IDEMPOTENCY_STORE', 'redis');

        if ($driver === 'array')
        {
            return ArrayIdempotencyStorage::class;
        }

        return RedisIdempotencyStorage::class;
    }

    private function resolveQueuePublisherImplementation(): string
    {
        if ($this->app->environment('testing'))
        {
            return SyncNotificationQueuePublisher::class;
        }

        $driver = env('NOTIFICATION_QUEUE_PUBLISHER', 'rabbitmq');

        if ($driver === 'sync')
        {
            return SyncNotificationQueuePublisher::class;
        }

        return RabbitMqNotificationQueuePublisher::class;
    }
}

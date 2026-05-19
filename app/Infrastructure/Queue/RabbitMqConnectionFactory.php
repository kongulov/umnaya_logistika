<?php

namespace App\Infrastructure\Queue;

use App\Exceptions\ContextAwareException;
use PhpAmqpLib\Connection\AMQPStreamConnection;

final class RabbitMqConnectionFactory
{
    public function createConnection(): AMQPStreamConnection
    {
        $host = config('notifications.rabbitmq.host');
        $port = config('notifications.rabbitmq.port');
        $user = config('notifications.rabbitmq.user');
        $password = config('notifications.rabbitmq.password');
        $vhost = config('notifications.rabbitmq.vhost');

        if (
            ! is_string($host)
            || $host === ''
            || ! is_int($port)
            || ! is_string($user)
            || ! is_string($password)
            || ! is_string($vhost)
        )
        {
            throw new ContextAwareException(
                'RabbitMQ configuration is invalid.',
                [
                    'host' => $host,
                    'port' => $port,
                    'user' => $user,
                    'vhost' => $vhost,
                ],
                0,
                null,
            );
        }

        return new AMQPStreamConnection(
            $host,
            $port,
            $user,
            $password,
            $vhost,
        );
    }
}

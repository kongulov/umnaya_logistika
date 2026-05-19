<?php

return [

    'max_delivery_attempts' => (int) env('NOTIFICATION_MAX_DELIVERY_ATTEMPTS', 5),

    'idempotency_ttl_seconds' => (int) env('NOTIFICATION_IDEMPOTENCY_TTL_SECONDS', 86400),

    'queues' => [
        'critical' => env('RABBITMQ_QUEUE_CRITICAL', 'notifications.critical'),
        'marketing' => env('RABBITMQ_QUEUE_MARKETING', 'notifications.marketing'),
    ],

    'rabbitmq' => [
        'host' => env('RABBITMQ_HOST', '127.0.0.1'),
        'port' => (int) env('RABBITMQ_PORT', 5672),
        'user' => env('RABBITMQ_USER', 'guest'),
        'password' => env('RABBITMQ_PASSWORD', 'guest'),
        'vhost' => env('RABBITMQ_VHOST', '/'),
    ],

];

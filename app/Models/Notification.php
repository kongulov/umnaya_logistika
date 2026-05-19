<?php

namespace App\Models;

use App\Enums\NotificationChannelEnum;
use App\Enums\NotificationPriorityEnum;
use App\Enums\NotificationStatusEnum;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Notification extends Model
{
    use HasUuids;

    public const UPDATED_AT = null;

    protected $fillable = [
        'batch_id',
        'subscriber_id',
        'channel',
        'message',
        'priority',
        'status',
        'idempotency_key',
        'attempt_count',
        'failure_reason',
        'queued_at',
        'sent_at',
        'delivered_at',
        'discarded_at',
    ];

    protected function casts(): array
    {
        return [
            'channel' => NotificationChannelEnum::class,
            'priority' => NotificationPriorityEnum::class,
            'status' => NotificationStatusEnum::class,
            'queued_at' => 'datetime',
            'sent_at' => 'datetime',
            'delivered_at' => 'datetime',
            'discarded_at' => 'datetime',
        ];
    }
}

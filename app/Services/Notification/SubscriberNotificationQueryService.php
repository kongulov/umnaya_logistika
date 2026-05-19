<?php

namespace App\Services\Notification;

use App\Models\Notification;
use Illuminate\Support\Collection;

final class SubscriberNotificationQueryService
{
    /**
     * @return Collection<int, Notification>
     */
    public function listBySubscriberId(string $subscriberId): Collection
    {
        return Notification::query()
            ->where('subscriber_id', $subscriberId)
            ->orderByDesc('created_at')
            ->get();
    }
}

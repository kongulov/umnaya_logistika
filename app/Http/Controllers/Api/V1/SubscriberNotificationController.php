<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\NotificationResource;
use App\Services\Notification\SubscriberNotificationQueryService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class SubscriberNotificationController extends Controller
{
    public function index(
        string $subscriberId,
        SubscriberNotificationQueryService $subscriberNotificationQueryService,
    ): AnonymousResourceCollection
    {
        $notifications = $subscriberNotificationQueryService->listBySubscriberId($subscriberId);

        return NotificationResource::collection($notifications);
    }
}

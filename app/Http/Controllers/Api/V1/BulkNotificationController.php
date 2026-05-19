<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\NotificationChannelEnum;
use App\Enums\NotificationPriorityEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\BulkNotificationRequest;
use App\Http\Resources\BulkNotificationResource;
use App\Services\Notification\BulkNotificationDispatchService;
use Illuminate\Http\JsonResponse;

final class BulkNotificationController extends Controller
{
    public function store(
        BulkNotificationRequest $request,
        BulkNotificationDispatchService $bulkNotificationDispatchService,
    ): JsonResponse
    {
        $idempotencyKey = $request->idempotencyKey();

        if ($idempotencyKey === '')
        {
            return response()->json(
                ['message' => 'X-Idempotency-Key header is required.'],
                422,
            );
        }

        $channel = NotificationChannelEnum::from($request->validated('channel'));
        $priority = NotificationPriorityEnum::from($request->validated('priority'));

        /** @var list<string> $recipientIds */
        $recipientIds = $request->validated('recipient_ids');

        $result = $bulkNotificationDispatchService->dispatch(
            idempotencyKey: $idempotencyKey,
            channel: $channel,
            message: $request->validated('message'),
            priority: $priority,
            subscriberIds: $recipientIds,
        );

        $statusCode = $result->isReplayedFromIdempotencyCache ? 200 : 202;

        return (new BulkNotificationResource($result))
            ->response()
            ->setStatusCode($statusCode);
    }
}

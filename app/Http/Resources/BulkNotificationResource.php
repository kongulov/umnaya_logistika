<?php

namespace App\Http\Resources;

use App\Dto\BulkNotificationDispatchResultDto;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin BulkNotificationDispatchResultDto */
final class BulkNotificationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'batch_id' => $this->batchId,
            'notification_ids' => $this->notificationIds,
            'is_replayed' => $this->isReplayedFromIdempotencyCache,
        ];
    }
}

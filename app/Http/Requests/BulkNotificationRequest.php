<?php

namespace App\Http\Requests;

use App\Enums\NotificationChannelEnum;
use App\Enums\NotificationPriorityEnum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class BulkNotificationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'channel' => ['required', 'string', Rule::enum(NotificationChannelEnum::class)],
            'message' => ['required', 'string', 'min:1', 'max:5000'],
            'priority' => ['required', 'string', Rule::enum(NotificationPriorityEnum::class)],
            'recipient_ids' => ['required', 'array', 'min:1', 'max:1000'],
            'recipient_ids.*' => ['required', 'string', 'min:1', 'max:255'],
        ];
    }

    public function idempotencyKey(): string
    {
        return (string) $this->header('X-Idempotency-Key');
    }
}

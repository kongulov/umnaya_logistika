<?php

namespace App\Dto;

final readonly class GatewaySendResultDto
{
    public function __construct(
        public bool $isSuccessful,
        public bool $isPermanentFailure,
        public bool $isTemporaryFailure,
        public ?string $failureReason,
    ) {
    }

    public static function success(): self
    {
        return new self(
            isSuccessful: true,
            isPermanentFailure: false,
            isTemporaryFailure: false,
            failureReason: null,
        );
    }

    public static function permanentFailure(string $reason): self
    {
        return new self(
            isSuccessful: false,
            isPermanentFailure: true,
            isTemporaryFailure: false,
            failureReason: $reason,
        );
    }

    public static function temporaryFailure(string $reason): self
    {
        return new self(
            isSuccessful: false,
            isPermanentFailure: false,
            isTemporaryFailure: true,
            failureReason: $reason,
        );
    }
}

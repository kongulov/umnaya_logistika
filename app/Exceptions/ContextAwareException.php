<?php

namespace App\Exceptions;

use Exception;
use Throwable;

class ContextAwareException extends Exception
{
    /**
     * @param array<string, mixed> $context
     */
    public function __construct(
        string $message,
        private readonly array $context,
        int $code,
        ?Throwable $previous,
    ) {
        parent::__construct($message, $code, $previous);
    }

    /**
     * @return array<string, mixed>
     */
    public function getContext(): array
    {
        return $this->context;
    }
}

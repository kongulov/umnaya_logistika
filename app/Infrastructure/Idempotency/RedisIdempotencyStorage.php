<?php

namespace App\Infrastructure\Idempotency;

use App\Contracts\IdempotencyStorageInterface;
use App\Exceptions\ContextAwareException;
use Illuminate\Support\Facades\Redis;

final class RedisIdempotencyStorage implements IdempotencyStorageInterface
{
    private const LOCK_KEY_PREFIX = 'notification:idempotency:lock:';

    private const VALUE_KEY_PREFIX = 'notification:idempotency:value:';

    public function acquireLock(string $idempotencyKey): bool
    {
        $this->validateWithException();

        $result = Redis::set(
            self::LOCK_KEY_PREFIX.$idempotencyKey,
            '1',
            'EX',
            60,
            'NX',
        );

        return $result === true || $result === 'OK';
    }

    public function get(string $idempotencyKey): ?string
    {
        $this->validateWithException();

        $value = Redis::get(self::VALUE_KEY_PREFIX.$idempotencyKey);

        if ($value === null || $value === false)
        {
            return null;
        }

        return (string) $value;
    }

    public function put(string $idempotencyKey, string $payload, int $ttlSeconds): void
    {
        $this->validateWithException();

        Redis::setex(
            self::VALUE_KEY_PREFIX.$idempotencyKey,
            $ttlSeconds,
            $payload,
        );
    }

    public function releaseLock(string $idempotencyKey): void
    {
        $this->validateWithException();

        Redis::del(self::LOCK_KEY_PREFIX.$idempotencyKey);
    }

    private function validateWithException(): void
    {
        if (config('cache.default') === 'array' && app()->environment('testing'))
        {
            return;
        }

        if (config('database.redis.default.host') === null)
        {
            throw new ContextAwareException(
                'Redis is not configured for idempotency storage.',
                ['config_key' => 'database.redis.default.host'],
                0,
                null,
            );
        }
    }
}

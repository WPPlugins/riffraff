<?php

declare(strict_types=1);

namespace RiffRaff\Api;

/**
 * Wraps WordPress transients so the bearer token obtained via email/password
 * login is reused across requests instead of re-authenticating every time.
 */
final class AuthTokenCache
{
    public const KEY = 'riffraff_auth_token';

    /**
     * Default TTL in seconds. The upstream token lifetime is around an hour;
     * we cap a touch under that to be safe.
     */
    public const DEFAULT_TTL = 50 * MINUTE_IN_SECONDS;

    private int $ttl;

    public function __construct(int $ttl = self::DEFAULT_TTL)
    {
        $this->ttl = $ttl > 0 ? $ttl : self::DEFAULT_TTL;
    }

    public function get(): ?string
    {
        $value = get_transient(self::KEY);

        if (! is_string($value) || $value === '') {
            return null;
        }

        return $value;
    }

    public function put(string $token): void
    {
        set_transient(self::KEY, $token, $this->ttl);
    }

    public function forget(): void
    {
        delete_transient(self::KEY);
    }
}

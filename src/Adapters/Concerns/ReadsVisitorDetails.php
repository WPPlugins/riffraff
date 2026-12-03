<?php

declare(strict_types=1);

namespace RiffRaff\Adapters\Concerns;

/**
 * Reads the visitor's IP address and user agent from the current request,
 * for adapters whose host plugin does not hand them over itself.
 */
trait ReadsVisitorDetails
{
    private function ip(): ?string
    {
        return $this->serverValue('REMOTE_ADDR');
    }

    private function userAgent(): ?string
    {
        return $this->serverValue('HTTP_USER_AGENT');
    }

    private function serverValue(string $key): ?string
    {
        return isset($_SERVER[$key]) ? sanitize_text_field(wp_unslash($_SERVER[$key])) : null;
    }
}

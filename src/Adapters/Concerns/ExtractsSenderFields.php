<?php

declare(strict_types=1);

namespace RiffRaff\Adapters\Concerns;

/**
 * Picks the sender's email and a subject line out of a flattened field map.
 *
 * Every adapter ends up with a key => scalar-value map of the submitted
 * fields before it reaches the checker, so the same heuristics work for
 * every source: the first value that looks like an email address is treated
 * as the sender's, and the first value whose key mentions "subject" is
 * treated as the subject line.
 */
trait ExtractsSenderFields
{
    /**
     * @param  array<string|int,mixed>  $fields
     */
    private function extractEmail(array $fields): ?string
    {
        foreach ($fields as $value) {
            if (! is_scalar($value)) {
                continue;
            }

            $value = trim((string) $value);

            if ($value !== '' && is_email($value)) {
                return $value;
            }
        }

        return null;
    }

    /**
     * @param  array<string|int,mixed>  $fields
     */
    private function extractSubject(array $fields): ?string
    {
        foreach ($fields as $key => $value) {
            if (! is_scalar($value) || stripos((string) $key, 'subject') === false) {
                continue;
            }

            $value = trim((string) $value);

            if ($value !== '') {
                return $value;
            }
        }

        return null;
    }
}

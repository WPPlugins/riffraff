<?php

declare(strict_types=1);

namespace RiffRaff\Spam;

/**
 * Flattens an arbitrary submission payload into a single space-separated
 * string of scalar values to send to the RiffRaff evaluate endpoint.
 *
 * Matches the Statamic addon's behaviour: nulls are dropped and nested arrays
 * are recursively unfolded so checkbox/select fields are evaluated as text.
 */
final class ContentFlattener
{
    /**
     * @param  array<string|int,mixed>  $data
     */
    public function flatten(array $data): string
    {
        $pieces = [];

        $walker = static function ($value) use (&$pieces, &$walker): void {
            if ($value === null) {
                return;
            }

            if (is_array($value)) {
                foreach ($value as $inner) {
                    $walker($inner);
                }

                return;
            }

            if (is_bool($value)) {
                $pieces[] = $value ? 'true' : 'false';

                return;
            }

            if (is_scalar($value)) {
                $piece = trim((string) $value);

                if ($piece !== '') {
                    $pieces[] = $piece;
                }
            }
        };

        $walker($data);

        return implode(' ', $pieces);
    }
}

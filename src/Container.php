<?php

declare(strict_types=1);

namespace RiffRaff;

use Closure;
use RuntimeException;

/**
 * Minimal service locator. Each entry is either an already-resolved instance
 * or a factory Closure that returns one on first request.
 */
final class Container
{
    /** @var array<string,Closure|object> */
    private array $bindings = [];

    /** @var array<string,object> */
    private array $resolved = [];

    public function set(string $id, Closure $factory): void
    {
        $this->bindings[$id] = $factory;
        unset($this->resolved[$id]);
    }

    public function instance(string $id, object $value): void
    {
        $this->resolved[$id] = $value;
    }

    public function get(string $id): object
    {
        if (isset($this->resolved[$id])) {
            return $this->resolved[$id];
        }

        if (! isset($this->bindings[$id])) {
            throw new RuntimeException(sprintf('No binding registered for "%s".', esc_html($id)));
        }

        $factory = $this->bindings[$id];

        if ($factory instanceof Closure) {
            $this->resolved[$id] = $factory($this);
        } else {
            $this->resolved[$id] = $factory;
        }

        return $this->resolved[$id];
    }

    public function has(string $id): bool
    {
        return isset($this->resolved[$id]) || isset($this->bindings[$id]);
    }
}

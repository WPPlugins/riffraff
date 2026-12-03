<?php

declare(strict_types=1);

namespace RiffRaff\Adapters;

use RiffRaff\Storage\HeldSubmission;

/**
 * Contract every form-source integration implements.
 *
 * Adapters self-wire their WordPress hooks in {@see register()} when enabled
 * in settings and {@see isAvailable()} reports the host plugin is active.
 */
interface FormAdapter
{
    /**
     * Stable identifier used in the settings option and the source column.
     */
    public function id(): string;

    /**
     * Human-readable label rendered next to the toggle on the settings screen.
     */
    public function label(): string;

    /**
     * Whether the host plugin is loaded and the integration can run.
     */
    public function isAvailable(): bool;

    /**
     * Hook the adapter into the relevant WordPress filters/actions.
     */
    public function register(): void;

    /**
     * Whether {@see release()} is implemented (some sources, like CF7, can't
     * cleanly replay a submission and are delete-only).
     */
    public function supportsRelease(): bool;

    /**
     * Re-publish a held submission at the source. Return true on success.
     */
    public function release(HeldSubmission $held): bool;
}

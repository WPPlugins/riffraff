<?php

declare(strict_types=1);

namespace RiffRaff\Spam;

/**
 * Renders and reads the two browser-side signals that need no third party: a
 * hidden field a person never fills in, and the time the form was loaded.
 *
 * The load time is signed with the site's salt so a visitor cannot edit it. A
 * value that is missing, altered, for another form or too old is simply not
 * sent, which RiffRaff treats as no signal. A page served from a cache carries
 * an old time, so it can only ever look slow, never fast.
 */
final class FormSignals
{
    public const TIMING_FIELD = '_riffraff_loaded';

    public const HONEYPOT_FIELD = 'riffraff_hp_7f3a';

    private const DEFAULT_MAX_AGE = 3600;

    /**
     * The hidden input carrying the signed load time for a form source.
     */
    public static function timingField(string $context, ?int $now = null): string
    {
        return '<input type="hidden" name="' . esc_attr(self::TIMING_FIELD) . '" value="' . esc_attr(self::timingToken($context, $now)) . '">';
    }

    /**
     * The signed load time on its own, for sources that render hidden inputs
     * themselves.
     */
    public static function timingToken(string $context, ?int $now = null): string
    {
        return self::token($context, $now ?? time());
    }

    /**
     * The honeypot input. Its wrapper is hidden from assistive technology as
     * well as sight, and the input itself is out of the tab order and ignored
     * by autofill, so only a script filling every field will touch it.
     */
    public static function honeypotField(): string
    {
        return '<div aria-hidden="true" inert style="position:absolute;width:1px;height:1px;margin:-1px;overflow:hidden;clip-path:inset(50%);white-space:nowrap;">'
            . '<label>' . esc_html__('Leave this field empty', 'riffraff')
            . '<input type="text" name="' . esc_attr(self::HONEYPOT_FIELD) . '" value="" tabindex="-1" autocomplete="off" data-lpignore="true" data-1p-ignore data-form-type="other">'
            . '</label></div>';
    }

    /**
     * The tags and attributes the signal fields use, for wp_kses().
     *
     * @return array<string, array<string, bool>>
     */
    public static function allowedHtml(): array
    {
        return [
            'div' => ['aria-hidden' => true, 'inert' => true, 'style' => true],
            'label' => [],
            'input' => [
                'type' => true,
                'name' => true,
                'value' => true,
                'tabindex' => true,
                'autocomplete' => true,
                'data-lpignore' => true,
                'data-1p-ignore' => true,
                'data-form-type' => true,
            ],
        ];
    }

    /**
     * Reads both signals from a submission. A signal that cannot be trusted
     * comes back as null.
     *
     * @param  array<string,mixed>  $post  Unslashed request data.
     * @return array{honeypot_filled:?bool,seconds_to_submit:?int}
     */
    public static function read(string $context, array $post, ?int $now = null): array
    {
        return [
            'honeypot_filled' => self::honeypotFilled($post),
            'seconds_to_submit' => self::secondsToSubmit($context, $post[self::TIMING_FIELD] ?? null, $now ?? time()),
        ];
    }

    /**
     * Reads both signals from the current request's POST data.
     *
     * @return array{honeypot_filled:?bool,seconds_to_submit:?int}
     */
    public static function readRequest(string $context): array
    {
        $post = [];

        // phpcs:disable WordPress.Security.NonceVerification.Missing -- public comment and contact forms carry no nonce; the timing value is HMAC-verified and the honeypot is reduced to a flag.
        if (isset($_POST[self::TIMING_FIELD]) && is_string($_POST[self::TIMING_FIELD])) {
            $post[self::TIMING_FIELD] = sanitize_text_field(wp_unslash($_POST[self::TIMING_FIELD]));
        }

        if (isset($_POST[self::HONEYPOT_FIELD])) {
            $post[self::HONEYPOT_FIELD] = self::honeypotMarker(wp_unslash($_POST[self::HONEYPOT_FIELD])); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- reduced to an empty string or '1', never stored or output.
        }
        // phpcs:enable WordPress.Security.NonceVerification.Missing

        return self::read($context, $post);
    }

    /**
     * Reduces whatever was posted to an empty string or a single character, so
     * stripping tags can never turn a filled honeypot into an empty one.
     *
     * @param  mixed  $value
     */
    private static function honeypotMarker($value): string
    {
        if (is_array($value)) {
            return '1';
        }

        return trim((string) wp_unslash($value)) === '' ? '' : '1';
    }

    /**
     * @param  array<string,mixed>  $post
     */
    private static function honeypotFilled(array $post): ?bool
    {
        if (! array_key_exists(self::HONEYPOT_FIELD, $post)) {
            return null;
        }

        $value = $post[self::HONEYPOT_FIELD];

        if (is_array($value)) {
            return true;
        }

        return trim((string) $value) !== '';
    }

    /**
     * @param  mixed  $token
     */
    private static function secondsToSubmit(string $context, $token, int $now): ?int
    {
        if (! is_string($token) || preg_match('/^(\d{1,12})\.([a-f0-9]{64})$/', $token, $parts) !== 1) {
            return null;
        }

        $loadedAt = (int) $parts[1];

        if (! hash_equals(self::token($context, $loadedAt), $token)) {
            return null;
        }

        $elapsed = $now - $loadedAt;

        if ($elapsed < 0 || $elapsed > self::maxAge()) {
            return null;
        }

        return $elapsed;
    }

    private static function token(string $context, int $loadedAt): string
    {
        $signature = hash_hmac('sha256', 'riffraff-form-loaded|' . $context . '|' . $loadedAt, wp_salt('auth'));

        return $loadedAt . '.' . $signature;
    }

    private static function maxAge(): int
    {
        return (int) apply_filters('riffraff_timing_max_age', self::DEFAULT_MAX_AGE);
    }
}

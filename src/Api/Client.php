<?php

declare(strict_types=1);

namespace RiffRaff\Api;

use RiffRaff\Settings\Settings;
use WP_Error;

/**
 * Thin HTTP client around the RiffRaff API.
 *
 * Behavioural parity with the Statamic addon's listener:
 *  - When an API key is configured, it is used directly as a bearer token.
 *  - Otherwise the email/password pair is exchanged for a token at /api/login.
 *  - Failures (auth or evaluate) fail-open: callers receive null and treat the
 *    submission as ham, exactly as the Statamic listener does.
 *
 * Unlike the Statamic version, the token from email/password auth is cached
 * via {@see AuthTokenCache} so we don't re-login on every submission.
 */
class Client
{
    public const DEFAULT_AUTH_ENDPOINT = 'https://api.riff-raff.dev/api/login';

    public const DEFAULT_EVALUATE_ENDPOINT = 'https://api.riff-raff.dev/api/evaluate';

    public const DEFAULT_USAGE_ENDPOINT = 'https://api.riff-raff.dev/api/usage';

    private Settings $settings;

    private AuthTokenCache $tokenCache;

    public function __construct(Settings $settings, AuthTokenCache $tokenCache)
    {
        $this->settings = $settings;
        $this->tokenCache = $tokenCache;
    }

    public function evaluate(
        string $content,
        ?string $email = null,
        ?string $subject = null,
        ?bool $honeypotFilled = null,
        ?int $secondsToSubmit = null
    ): ?EvaluationResult {
        $token = $this->resolveToken();

        if ($token === null) {
            return null;
        }

        $payload = ['content' => $content];

        if ($email !== null && $email !== '') {
            $payload['email'] = $email;
        }

        if ($subject !== null && $subject !== '') {
            $payload['subject'] = $subject;
        }

        if ($honeypotFilled !== null) {
            $payload['honeypot_filled'] = $honeypotFilled;
        }

        if ($secondsToSubmit !== null) {
            $payload['seconds_to_submit'] = $secondsToSubmit;
        }

        $response = wp_remote_post($this->evaluateEndpoint(), [
            'headers' => [
                'Authorization' => 'Bearer ' . $token,
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
            ],
            'body' => wp_json_encode($payload),
            'timeout' => 10,
        ]);

        if ($response instanceof WP_Error) {
            return null;
        }

        $code = (int) wp_remote_retrieve_response_code($response);

        if ($code < 200 || $code >= 300) {
            return null;
        }

        $body = json_decode((string) wp_remote_retrieve_body($response), true);

        if (! is_array($body)) {
            return null;
        }

        $isSpam = (bool) ($body['is_spam'] ?? false);
        $score = (int) ($body['score'] ?? 0);
        $threshold = (int) ($body['threshold'] ?? 0);
        $reasons = isset($body['reasons']) && is_array($body['reasons'])
            ? array_values(array_map('strval', $body['reasons']))
            : [];

        return new EvaluationResult($isSpam, $score, $threshold, $reasons);
    }

    /**
     * Fetch the current-month usage snapshot for the team that owns the token.
     *
     * Fail-open like {@see evaluate()}: returns null on any auth / transport /
     * decoding failure so callers can render an "unavailable" state without
     * having to distinguish error modes.
     */
    public function usage(): ?UsageResult
    {
        $token = $this->resolveToken();

        if ($token === null) {
            return null;
        }

        $response = wp_remote_get($this->usageEndpoint(), [
            'headers' => [
                'Authorization' => 'Bearer ' . $token,
                'Accept' => 'application/json',
            ],
            'timeout' => 10,
        ]);

        if ($response instanceof WP_Error) {
            return null;
        }

        $code = (int) wp_remote_retrieve_response_code($response);

        if ($code < 200 || $code >= 300) {
            return null;
        }

        $body = json_decode((string) wp_remote_retrieve_body($response), true);

        if (! is_array($body)) {
            return null;
        }

        return UsageResult::fromArray($body);
    }

    /**
     * Test the configured credentials by attempting to acquire a token.
     * Used by the settings page's "Test connection" button.
     */
    public function testConnection(): bool
    {
        $this->tokenCache->forget();

        return $this->resolveToken() !== null;
    }

    private function resolveToken(): ?string
    {
        $apiKey = $this->settings->apiKey();

        if ($apiKey !== '') {
            return $apiKey;
        }

        $cached = $this->tokenCache->get();

        if ($cached !== null) {
            return $cached;
        }

        $email = $this->settings->apiEmail();
        $password = $this->settings->apiPassword();

        if ($email === '' || $password === '') {
            return null;
        }

        $response = wp_remote_post($this->authEndpoint(), [
            'headers' => [
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
            ],
            'body' => wp_json_encode([
                'email' => $email,
                'password' => $password,
            ]),
            'timeout' => 10,
        ]);

        if ($response instanceof WP_Error) {
            return null;
        }

        $code = (int) wp_remote_retrieve_response_code($response);

        if ($code < 200 || $code >= 300) {
            return null;
        }

        $body = json_decode((string) wp_remote_retrieve_body($response), true);

        if (! is_array($body) || ! isset($body['data']) || ! is_string($body['data'])) {
            return null;
        }

        $token = $body['data'];
        $this->tokenCache->put($token);

        return $token;
    }

    private function authEndpoint(): string
    {
        $endpoint = $this->settings->authEndpoint();

        return $endpoint !== '' ? $endpoint : self::DEFAULT_AUTH_ENDPOINT;
    }

    private function evaluateEndpoint(): string
    {
        $endpoint = $this->settings->evaluateEndpoint();

        return $endpoint !== '' ? $endpoint : self::DEFAULT_EVALUATE_ENDPOINT;
    }

    private function usageEndpoint(): string
    {
        $endpoint = $this->settings->usageEndpoint();

        return $endpoint !== '' ? $endpoint : self::DEFAULT_USAGE_ENDPOINT;
    }
}

<?php

declare(strict_types=1);

namespace RiffRaff\Settings;

/**
 * Immutable view of the plugin's persisted configuration.
 *
 * @phpstan-type RawSettings array{
 *     api_key?: string,
 *     api_email?: string,
 *     api_password?: string,
 *     auth_endpoint?: string,
 *     evaluate_endpoint?: string,
 *     usage_endpoint?: string,
 *     enabled?: array<string,bool>
 * }
 */
final class Settings
{
    private string $apiKey;

    private string $apiEmail;

    private string $apiPassword;

    private string $authEndpoint;

    private string $evaluateEndpoint;

    private string $usageEndpoint;

    /** @var array<string,bool> */
    private array $enabled;

    /**
     * @param  array<string,bool>  $enabled
     */
    public function __construct(
        string $apiKey = '',
        string $apiEmail = '',
        string $apiPassword = '',
        string $authEndpoint = '',
        string $evaluateEndpoint = '',
        string $usageEndpoint = '',
        array $enabled = []
    ) {
        $this->apiKey = $apiKey;
        $this->apiEmail = $apiEmail;
        $this->apiPassword = $apiPassword;
        $this->authEndpoint = $authEndpoint;
        $this->evaluateEndpoint = $evaluateEndpoint;
        $this->usageEndpoint = $usageEndpoint;
        $this->enabled = $enabled;
    }

    /**
     * @param  array<string,mixed>  $raw
     */
    public static function fromArray(array $raw): self
    {
        $enabled = [];

        if (isset($raw['enabled']) && is_array($raw['enabled'])) {
            foreach ($raw['enabled'] as $key => $value) {
                $enabled[(string) $key] = (bool) $value;
            }
        }

        return new self(
            isset($raw['api_key']) ? (string) $raw['api_key'] : '',
            isset($raw['api_email']) ? (string) $raw['api_email'] : '',
            isset($raw['api_password']) ? (string) $raw['api_password'] : '',
            self::httpsOnly($raw['auth_endpoint'] ?? ''),
            self::httpsOnly($raw['evaluate_endpoint'] ?? ''),
            self::httpsOnly($raw['usage_endpoint'] ?? ''),
            $enabled,
        );
    }

    /**
     * An endpoint override, or none when it is not https, which also covers an
     * http override saved before overrides were limited to https.
     *
     * @param  mixed  $endpoint
     */
    private static function httpsOnly($endpoint): string
    {
        $endpoint = (string) $endpoint;

        return strpos($endpoint, 'https://') === 0 ? $endpoint : '';
    }

    /**
     * @return array{
     *     api_key: string,
     *     api_email: string,
     *     api_password: string,
     *     auth_endpoint: string,
     *     evaluate_endpoint: string,
     *     usage_endpoint: string,
     *     enabled: array<string,bool>
     * }
     */
    public function toArray(): array
    {
        return [
            'api_key' => $this->apiKey,
            'api_email' => $this->apiEmail,
            'api_password' => $this->apiPassword,
            'auth_endpoint' => $this->authEndpoint,
            'evaluate_endpoint' => $this->evaluateEndpoint,
            'usage_endpoint' => $this->usageEndpoint,
            'enabled' => $this->enabled,
        ];
    }

    public function apiKey(): string
    {
        return $this->apiKey;
    }

    public function apiEmail(): string
    {
        return $this->apiEmail;
    }

    public function apiPassword(): string
    {
        return $this->apiPassword;
    }

    public function authEndpoint(): string
    {
        return $this->authEndpoint;
    }

    public function evaluateEndpoint(): string
    {
        return $this->evaluateEndpoint;
    }

    public function usageEndpoint(): string
    {
        return $this->usageEndpoint;
    }

    /**
     * @return array<string,bool>
     */
    public function enabledMap(): array
    {
        return $this->enabled;
    }

    public function isEnabled(string $adapterId): bool
    {
        return ! empty($this->enabled[$adapterId]);
    }

    public function hasCredentials(): bool
    {
        if ($this->apiKey !== '') {
            return true;
        }

        return $this->apiEmail !== '' && $this->apiPassword !== '';
    }
}

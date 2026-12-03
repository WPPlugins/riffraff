<?php

declare(strict_types=1);

namespace RiffRaff\Api;

/**
 * Snapshot of the team's current-month evaluation usage.
 *
 * Mirrors the JSON body returned by GET /api/usage. Unlimited / exempt teams
 * report null for limit, remaining and percentUsed — callers should branch on
 * {@see isUnlimited()} before showing a progress meter.
 */
final class UsageResult
{
    private ?string $planSlug;

    private ?string $planName;

    private bool $isUnlimited;

    private bool $isExempt;

    private ?int $limit;

    private int $used;

    private ?int $remaining;

    private ?int $percentUsed;

    private ?string $periodStart;

    private ?string $periodEnd;

    private ?string $resetsAt;

    public function __construct(
        ?string $planSlug,
        ?string $planName,
        bool $isUnlimited,
        bool $isExempt,
        ?int $limit,
        int $used,
        ?int $remaining,
        ?int $percentUsed,
        ?string $periodStart,
        ?string $periodEnd,
        ?string $resetsAt
    ) {
        $this->planSlug = $planSlug;
        $this->planName = $planName;
        $this->isUnlimited = $isUnlimited;
        $this->isExempt = $isExempt;
        $this->limit = $limit;
        $this->used = $used;
        $this->remaining = $remaining;
        $this->percentUsed = $percentUsed;
        $this->periodStart = $periodStart;
        $this->periodEnd = $periodEnd;
        $this->resetsAt = $resetsAt;
    }

    /**
     * @param  array<string,mixed>  $body
     */
    public static function fromArray(array $body): self
    {
        $plan = isset($body['plan']) && is_array($body['plan']) ? $body['plan'] : [];
        $period = isset($body['period']) && is_array($body['period']) ? $body['period'] : [];

        return new self(
            isset($plan['slug']) ? (string) $plan['slug'] : null,
            isset($plan['name']) ? (string) $plan['name'] : null,
            (bool) ($plan['is_unlimited'] ?? false),
            (bool) ($body['is_exempt'] ?? false),
            isset($body['limit']) && $body['limit'] !== null ? (int) $body['limit'] : null,
            (int) ($body['used'] ?? 0),
            isset($body['remaining']) && $body['remaining'] !== null ? (int) $body['remaining'] : null,
            isset($body['percent_used']) && $body['percent_used'] !== null ? (int) $body['percent_used'] : null,
            isset($period['start']) ? (string) $period['start'] : null,
            isset($period['end']) ? (string) $period['end'] : null,
            isset($period['resets_at']) ? (string) $period['resets_at'] : null,
        );
    }

    /**
     * @return array{
     *     plan: array{slug: ?string, name: ?string, is_unlimited: bool},
     *     is_exempt: bool,
     *     limit: ?int,
     *     used: int,
     *     remaining: ?int,
     *     percent_used: ?int,
     *     period: array{start: ?string, end: ?string, resets_at: ?string}
     * }
     */
    public function toArray(): array
    {
        return [
            'plan' => [
                'slug' => $this->planSlug,
                'name' => $this->planName,
                'is_unlimited' => $this->isUnlimited,
            ],
            'is_exempt' => $this->isExempt,
            'limit' => $this->limit,
            'used' => $this->used,
            'remaining' => $this->remaining,
            'percent_used' => $this->percentUsed,
            'period' => [
                'start' => $this->periodStart,
                'end' => $this->periodEnd,
                'resets_at' => $this->resetsAt,
            ],
        ];
    }

    public function planSlug(): ?string
    {
        return $this->planSlug;
    }

    public function planName(): ?string
    {
        return $this->planName;
    }

    public function isUnlimited(): bool
    {
        return $this->isUnlimited;
    }

    public function isExempt(): bool
    {
        return $this->isExempt;
    }

    public function limit(): ?int
    {
        return $this->limit;
    }

    public function used(): int
    {
        return $this->used;
    }

    public function remaining(): ?int
    {
        return $this->remaining;
    }

    public function percentUsed(): ?int
    {
        return $this->percentUsed;
    }

    public function periodStart(): ?string
    {
        return $this->periodStart;
    }

    public function periodEnd(): ?string
    {
        return $this->periodEnd;
    }

    public function resetsAt(): ?string
    {
        return $this->resetsAt;
    }
}

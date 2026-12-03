<?php

declare(strict_types=1);

namespace RiffRaff\Storage;

/**
 * Immutable value object representing a single quarantined submission.
 */
final class HeldSubmission
{
    private ?int $id;

    private string $source;

    private string $sourceRef;

    /** @var array<string,mixed> */
    private array $payload;

    private int $score;

    private int $threshold;

    private ?string $ipAddress;

    private ?string $userAgent;

    private string $createdAt;

    /** @var array<int,string> */
    private array $reasons;

    /**
     * @param  array<string,mixed>  $payload
     * @param  array<int,string>  $reasons
     */
    public function __construct(
        ?int $id,
        string $source,
        string $sourceRef,
        array $payload,
        int $score,
        int $threshold,
        ?string $ipAddress,
        ?string $userAgent,
        string $createdAt,
        array $reasons = []
    ) {
        $this->id = $id;
        $this->source = $source;
        $this->sourceRef = $sourceRef;
        $this->payload = $payload;
        $this->score = $score;
        $this->threshold = $threshold;
        $this->ipAddress = $ipAddress;
        $this->userAgent = $userAgent;
        $this->createdAt = $createdAt;
        $this->reasons = $reasons;
    }

    /**
     * @param  array<string,mixed>  $row  Database row (raw column values).
     */
    public static function fromRow(array $row): self
    {
        $payload = [];

        if (isset($row['payload']) && is_string($row['payload']) && $row['payload'] !== '') {
            $decoded = json_decode($row['payload'], true);

            if (is_array($decoded)) {
                $payload = $decoded;
            }
        }

        $reasons = [];

        if (isset($row['reasons']) && is_string($row['reasons']) && $row['reasons'] !== '') {
            $decoded = json_decode($row['reasons'], true);

            if (is_array($decoded)) {
                $reasons = array_values(array_map('strval', $decoded));
            }
        }

        return new self(
            isset($row['id']) ? (int) $row['id'] : null,
            (string) ($row['source'] ?? ''),
            (string) ($row['source_ref'] ?? ''),
            $payload,
            (int) ($row['score'] ?? 0),
            (int) ($row['threshold'] ?? 0),
            isset($row['ip_address']) && $row['ip_address'] !== '' ? (string) $row['ip_address'] : null,
            isset($row['user_agent']) && $row['user_agent'] !== '' ? (string) $row['user_agent'] : null,
            (string) ($row['created_at'] ?? gmdate('Y-m-d H:i:s')),
            $reasons,
        );
    }

    public function id(): ?int
    {
        return $this->id;
    }

    public function source(): string
    {
        return $this->source;
    }

    public function sourceRef(): string
    {
        return $this->sourceRef;
    }

    /**
     * @return array<string,mixed>
     */
    public function payload(): array
    {
        return $this->payload;
    }

    public function score(): int
    {
        return $this->score;
    }

    public function threshold(): int
    {
        return $this->threshold;
    }

    public function ipAddress(): ?string
    {
        return $this->ipAddress;
    }

    public function userAgent(): ?string
    {
        return $this->userAgent;
    }

    public function createdAt(): string
    {
        return $this->createdAt;
    }

    /**
     * @return array<int,string>
     */
    public function reasons(): array
    {
        return $this->reasons;
    }

    /**
     * Short plain-text preview of the payload for list views.
     */
    public function excerpt(int $length = 120): string
    {
        $pieces = [];

        array_walk_recursive($this->payload, static function ($value) use (&$pieces): void {
            if (is_scalar($value) && (string) $value !== '') {
                $pieces[] = (string) $value;
            }
        });

        $text = trim(implode(' ', $pieces));

        if (function_exists('mb_strlen') && mb_strlen($text) > $length) {
            return rtrim(mb_substr($text, 0, $length)) . '…';
        }

        if (strlen($text) > $length) {
            return rtrim(substr($text, 0, $length)) . '…';
        }

        return $text;
    }
}

<?php

declare(strict_types=1);

namespace RiffRaff\Api;

/**
 * Result of a /api/evaluate call against the RiffRaff API.
 */
final class EvaluationResult
{
    private bool $isSpam;

    private int $score;

    private int $threshold;

    /** @var array<int,string> */
    private array $reasons;

    /**
     * @param  array<int,string>  $reasons
     */
    public function __construct(bool $isSpam, int $score, int $threshold, array $reasons = [])
    {
        $this->isSpam = $isSpam;
        $this->score = $score;
        $this->threshold = $threshold;
        $this->reasons = $reasons;
    }

    public function isSpam(): bool
    {
        return $this->isSpam;
    }

    public function score(): int
    {
        return $this->score;
    }

    public function threshold(): int
    {
        return $this->threshold;
    }

    /**
     * @return array<int,string>
     */
    public function reasons(): array
    {
        return $this->reasons;
    }
}

<?php

declare(strict_types=1);

namespace RiffRaff\Spam;

use RiffRaff\Api\EvaluationResult;

/**
 * Outcome of a SpamChecker run — what the adapter uses to decide whether to
 * pass the submission through or block it at the host plugin.
 */
final class CheckResult
{
    private bool $isSpam;

    private ?EvaluationResult $evaluation;

    private ?int $heldId;

    private function __construct(bool $isSpam, ?EvaluationResult $evaluation, ?int $heldId)
    {
        $this->isSpam = $isSpam;
        $this->evaluation = $evaluation;
        $this->heldId = $heldId;
    }

    public static function ham(?EvaluationResult $evaluation = null): self
    {
        return new self(false, $evaluation, null);
    }

    public static function spam(EvaluationResult $evaluation, ?int $heldId): self
    {
        return new self(true, $evaluation, $heldId);
    }

    public function isSpam(): bool
    {
        return $this->isSpam;
    }

    public function evaluation(): ?EvaluationResult
    {
        return $this->evaluation;
    }

    public function heldId(): ?int
    {
        return $this->heldId;
    }
}

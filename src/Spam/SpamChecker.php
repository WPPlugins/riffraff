<?php

declare(strict_types=1);

namespace RiffRaff\Spam;

use RiffRaff\Api\Client;
use RiffRaff\Api\EvaluationResult;
use RiffRaff\Storage\HeldSubmission;
use RiffRaff\Storage\HeldSubmissionRepository;

/**
 * Orchestrates the spam-check pipeline used by every adapter.
 *
 * Failure modes (missing credentials, API errors) fail-open to match the
 * Statamic addon — callers receive a CheckResult with spam=false.
 */
final class SpamChecker
{
    private Client $client;

    private ContentFlattener $flattener;

    private HeldSubmissionRepository $repository;

    public function __construct(
        Client $client,
        ContentFlattener $flattener,
        HeldSubmissionRepository $repository
    ) {
        $this->client = $client;
        $this->flattener = $flattener;
        $this->repository = $repository;
    }

    /**
     * Run the pipeline for a submission and persist a HeldSubmission row if spam.
     *
     * @param  array<string,mixed>  $payload  Original form data for review.
     */
    public function check(
        string $source,
        string $sourceRef,
        array $payload,
        ?string $ipAddress = null,
        ?string $userAgent = null,
        ?string $email = null,
        ?string $subject = null,
        ?bool $honeypotFilled = null,
        ?int $secondsToSubmit = null
    ): CheckResult {
        $content = $this->flattener->flatten($payload);

        if ($content === '') {
            return CheckResult::ham();
        }

        $evaluation = $this->client->evaluate($content, $email, $subject, $honeypotFilled, $secondsToSubmit);

        if (! $evaluation instanceof EvaluationResult || ! $evaluation->isSpam()) {
            return CheckResult::ham($evaluation);
        }

        $held = new HeldSubmission(
            null,
            $source,
            $sourceRef,
            $payload,
            $evaluation->score(),
            $evaluation->threshold(),
            $ipAddress,
            $userAgent,
            gmdate('Y-m-d H:i:s'),
            $evaluation->reasons(),
        );

        $id = $this->repository->create($held);

        return CheckResult::spam($evaluation, $id);
    }
}

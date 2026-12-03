<?php

declare(strict_types=1);

namespace RiffRaff\Adapters;

use RiffRaff\Spam\FormSignals;
use RiffRaff\Spam\SpamChecker;
use RiffRaff\Storage\HeldSubmission;

/**
 * Integrates with native WordPress comments via pre_comment_approved.
 *
 * Held comments are stored in the riffraff_holds table AND marked as spam in
 * wp_comments — releasing flips them to approved.
 */
final class CommentsAdapter implements FormAdapter
{
    public const ID = 'comments';

    private SpamChecker $checker;

    public const MAX_CACHED_VERDICTS = 64;

    /** @var array<string,bool> */
    private array $verdicts = [];

    public function __construct(SpamChecker $checker)
    {
        $this->checker = $checker;
    }

    public function id(): string
    {
        return self::ID;
    }

    public function label(): string
    {
        return 'WordPress comments';
    }

    public function isAvailable(): bool
    {
        return true;
    }

    public function supportsRelease(): bool
    {
        return true;
    }

    public function register(): void
    {
        add_filter('pre_comment_approved', [$this, 'filterApproved'], 10, 2);
        add_action('comment_form', [$this, 'renderSignalFields']);
    }

    public function renderSignalFields(): void
    {
        echo wp_kses(FormSignals::timingField(self::ID) . FormSignals::honeypotField(), FormSignals::allowedHtml());
    }

    /**
     * @param  string|int|\WP_Error  $approved
     * @param  array<string,mixed>  $commentData
     * @return string|int|\WP_Error
     */
    public function filterApproved($approved, array $commentData)
    {
        if ($approved === 'spam' || $approved === 'trash') {
            return $approved;
        }

        $key = $this->verdictKey($commentData, ! empty($commentData['filtered']));

        if (isset($this->verdicts[$key])) {
            return $this->verdicts[$key] ? 'spam' : $approved;
        }

        $payload = $this->payload($commentData);

        $email = $payload['author_email'] !== '' ? $payload['author_email'] : null;

        $signals = FormSignals::readRequest(self::ID);

        $result = $this->checker->check(
            self::ID,
            (string) ($commentData['comment_post_ID'] ?? ''),
            $payload,
            isset($commentData['comment_author_IP']) ? (string) $commentData['comment_author_IP'] : null,
            isset($commentData['comment_agent']) ? (string) $commentData['comment_agent'] : null,
            $email,
            null,
            $signals['honeypot_filled'],
            $signals['seconds_to_submit'],
        );

        if ($result->evaluation() !== null) {
            $this->remember($this->verdictKey($commentData, false), $result->isSpam());
            $this->remember($this->verdictKey($this->coreFiltered($commentData), true), $result->isSpam());
        }

        if ($result->isSpam()) {
            return 'spam';
        }

        return $approved;
    }

    /**
     * The fields of a comment that are sent to the API.
     *
     * @param  array<string,mixed>  $commentData
     * @return array{author:string,author_email:string,author_url:string,content:string}
     */
    private function payload(array $commentData): array
    {
        return [
            'author' => (string) ($commentData['comment_author'] ?? ''),
            'author_email' => (string) ($commentData['comment_author_email'] ?? ''),
            'author_url' => (string) ($commentData['comment_author_url'] ?? ''),
            'content' => (string) ($commentData['comment_content'] ?? ''),
        ];
    }

    /**
     * Exact, unnormalised key for a comment as received, so a lookup only hits on identical data.
     *
     * Core marks the data it has run through wp_filter_comment() as filtered, and that mark is part of
     * the key so a raw comment can never match the filtered form of a different one.
     *
     * @param  array<string,mixed>  $commentData
     */
    private function verdictKey(array $commentData, bool $filtered): string
    {
        return hash('sha256', serialize([
            $filtered,
            (string) ($commentData['comment_post_ID'] ?? ''),
            (string) ($commentData['comment_parent'] ?? ''),
            (string) ($commentData['user_id'] ?? $commentData['user_ID'] ?? ''),
            (string) ($commentData['comment_author_IP'] ?? ''),
            (string) ($commentData['comment_type'] ?? ''),
            $this->payload($commentData),
        ]));
    }

    /**
     * Runs the pre_comment_* filters in the order wp_filter_comment() does, without its side effects.
     *
     * Core checks a comment again after filtering it, so the data seen by that second check is the
     * output of this chain for the current user.
     *
     * @param  array<string,mixed>  $commentData
     * @return array<string,mixed>
     */
    private function coreFiltered(array $commentData): array
    {
        $payload = $this->payload($commentData);

        // phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- core's own comment filters, applied as wp_filter_comment() applies them.
        if (isset($commentData['user_ID']) || isset($commentData['user_id'])) {
            $commentData['user_id'] = apply_filters('pre_user_id', $commentData['user_ID'] ?? $commentData['user_id']);
        }

        $commentData['comment_agent'] = apply_filters('pre_comment_user_agent', (string) ($commentData['comment_agent'] ?? ''));
        $commentData['comment_author'] = apply_filters('pre_comment_author_name', $payload['author']);
        $commentData['comment_content'] = apply_filters('pre_comment_content', $payload['content']);
        $commentData['comment_author_IP'] = apply_filters('pre_comment_user_ip', (string) ($commentData['comment_author_IP'] ?? ''));
        $commentData['comment_author_url'] = apply_filters('pre_comment_author_url', $payload['author_url']);
        $commentData['comment_author_email'] = apply_filters('pre_comment_author_email', $payload['author_email']);
        // phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound

        return $commentData;
    }

    /**
     * Stores a verdict, evicting the oldest entries once the cache is full.
     */
    private function remember(string $key, bool $isSpam): void
    {
        if (! isset($this->verdicts[$key])) {
            while (count($this->verdicts) >= self::MAX_CACHED_VERDICTS) {
                unset($this->verdicts[(string) array_key_first($this->verdicts)]);
            }
        }

        $this->verdicts[$key] = $isSpam;
    }

    public function release(HeldSubmission $held): bool
    {
        $ref = $held->sourceRef();

        if ($ref === '') {
            return false;
        }

        $comments = get_comments([
            'post_id' => (int) $ref,
            'status' => 'spam',
            'author_email' => $held->payload()['author_email'] ?? '',
            'number' => 1,
        ]);

        if (! is_array($comments) || $comments === []) {
            return false;
        }

        $comment = $comments[0];
        $commentId = (int) (is_object($comment) ? $comment->comment_ID : ($comment['comment_ID'] ?? 0));

        if ($commentId <= 0) {
            return false;
        }

        return (bool) wp_set_comment_status($commentId, 'approve');
    }
}

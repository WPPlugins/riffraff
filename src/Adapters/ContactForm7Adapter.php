<?php

declare(strict_types=1);

namespace RiffRaff\Adapters;

use RiffRaff\Adapters\Concerns\ExtractsSenderFields;
use RiffRaff\Adapters\Concerns\ReadsVisitorDetails;
use RiffRaff\Spam\FormSignals;
use RiffRaff\Spam\SpamChecker;
use RiffRaff\Storage\HeldSubmission;

/**
 * Integrates with Contact Form 7 via the wpcf7_spam filter.
 *
 * CF7 doesn't persist submissions by default, so release is unsupported — the
 * UI offers Delete only for this source.
 */
final class ContactForm7Adapter implements FormAdapter
{
    use ExtractsSenderFields;
    use ReadsVisitorDetails;

    public const ID = 'cf7';

    private SpamChecker $checker;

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
        return 'Contact Form 7';
    }

    public function isAvailable(): bool
    {
        return defined('WPCF7_VERSION') || class_exists('WPCF7_Submission');
    }

    public function supportsRelease(): bool
    {
        return false;
    }

    public function register(): void
    {
        add_filter('wpcf7_spam', [$this, 'filterSpam'], 10, 2);
        add_filter('wpcf7_form_hidden_fields', [$this, 'addTimingField']);
        add_filter('wpcf7_form_elements', [$this, 'addHoneypot']);
    }

    /**
     * @param  array<string,string>  $fields
     * @return array<string,string>
     */
    public function addTimingField(array $fields): array
    {
        $fields[FormSignals::TIMING_FIELD] = FormSignals::timingToken(self::ID);

        return $fields;
    }

    public function addHoneypot(string $elements): string
    {
        return $elements . FormSignals::honeypotField();
    }

    /**
     * @param  mixed  $submission  CF7's WPCF7_Submission instance
     */
    public function filterSpam(bool $spam, $submission): bool
    {
        if ($spam) {
            return true;
        }

        $payload = [];
        $formRef = '';

        if (is_object($submission) && method_exists($submission, 'get_posted_data')) {
            $payload = (array) $submission->get_posted_data();
        }

        if (is_object($submission) && method_exists($submission, 'get_contact_form')) {
            $form = $submission->get_contact_form();

            if (is_object($form) && method_exists($form, 'id')) {
                $formRef = (string) $form->id();
            }
        }

        $signals = FormSignals::readRequest(self::ID);

        $result = $this->checker->check(
            self::ID,
            $formRef,
            $payload,
            $this->ip(),
            $this->userAgent(),
            $this->extractEmail($payload),
            $this->extractSubject($payload),
            $signals['honeypot_filled'],
            $signals['seconds_to_submit'],
        );

        return $result->isSpam();
    }

    public function release(HeldSubmission $held): bool
    {
        return false;
    }
}

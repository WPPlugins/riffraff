<?php

declare(strict_types=1);

namespace RiffRaff\Adapters;

use RiffRaff\Adapters\Concerns\ExtractsSenderFields;
use RiffRaff\Adapters\Concerns\ReadsVisitorDetails;
use RiffRaff\Spam\FormSignals;
use RiffRaff\Spam\SpamChecker;
use RiffRaff\Storage\HeldSubmission;

/**
 * Integrates with WPForms via wpforms_process_filter.
 *
 * The filter receives the validated submission; returning an array with an
 * error keyed on the form ID short-circuits delivery, but WPForms also looks
 * at the 'spam_reason' key for entry storage — we set both.
 */
final class WpFormsAdapter implements FormAdapter
{
    use ExtractsSenderFields;
    use ReadsVisitorDetails;

    public const ID = 'wpforms';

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
        return 'WPForms';
    }

    public function isAvailable(): bool
    {
        return defined('WPFORMS_VERSION') || function_exists('wpforms');
    }

    public function supportsRelease(): bool
    {
        return false;
    }

    public function register(): void
    {
        add_filter('wpforms_process_filter', [$this, 'filterProcess'], 10, 3);
        add_action('wpforms_display_submit_before', [$this, 'renderTimingField']);
    }

    /**
     * Prints the signed load time inside the form, ahead of the submit button.
     */
    public function renderTimingField(): void
    {
        echo wp_kses(FormSignals::timingField(self::ID), FormSignals::allowedHtml());
    }

    /**
     * @param  array<int,mixed>  $fields
     * @param  array<string,mixed>  $entry
     * @param  array<string,mixed>  $form
     * @return array<int,mixed>
     */
    public function filterProcess(array $fields, array $entry, array $form): array
    {
        $payload = [];

        foreach ($fields as $field) {
            if (! is_array($field)) {
                continue;
            }

            $label = (string) ($field['name'] ?? $field['id'] ?? '');
            $value = $field['value'] ?? null;

            if ($value !== null && $value !== '') {
                $payload[$label !== '' ? $label : (string) ($field['id'] ?? '')] = $value;
            }
        }

        $formRef = (string) ($form['id'] ?? '');
        $signals = FormSignals::readRequest(self::ID);

        $result = $this->checker->check(
            self::ID,
            $formRef,
            $payload,
            $this->ip(),
            $this->userAgent(),
            $this->extractEmail($payload),
            $this->extractSubject($payload),
            null,
            $signals['seconds_to_submit'],
        );

        if ($result->isSpam()) {
            wpforms()->process->errors[$form['id']]['spam'] = __('This submission has been flagged as spam.', 'riffraff');
        }

        return $fields;
    }

    public function release(HeldSubmission $held): bool
    {
        return false;
    }
}

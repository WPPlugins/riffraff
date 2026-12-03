<?php

declare(strict_types=1);

namespace RiffRaff\Adapters;

use RiffRaff\Adapters\Concerns\ExtractsSenderFields;
use RiffRaff\Spam\FormSignals;
use RiffRaff\Spam\SpamChecker;
use RiffRaff\Storage\HeldSubmission;

/**
 * Integrates with Gravity Forms via gform_entry_is_spam.
 *
 * Held entries are flagged on Gravity's side too; release flips their status
 * back to active via GFAPI.
 */
final class GravityFormsAdapter implements FormAdapter
{
    use ExtractsSenderFields;

    public const ID = 'gravity';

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
        return 'Gravity Forms';
    }

    public function isAvailable(): bool
    {
        return class_exists('GFForms') || class_exists('GFAPI');
    }

    public function supportsRelease(): bool
    {
        return class_exists('GFAPI');
    }

    public function register(): void
    {
        add_filter('gform_entry_is_spam', [$this, 'filterSpam'], 10, 3);
        add_filter('gform_form_tag', [$this, 'addTimingField'], 60, 2);
    }

    /**
     * Appends the signed load time to the opening form tag, so it sits inside
     * the form without being a form field.
     *
     * @param  mixed  $formTag  Left untouched unless it is a non-empty string, as an earlier filter may have returned anything.
     * @param  mixed  $form
     * @return mixed
     */
    public function addTimingField($formTag, $form)
    {
        if (! is_string($formTag) || $formTag === '') {
            return $formTag;
        }

        return $formTag . FormSignals::timingField(self::ID);
    }

    /**
     * @param  array<string,mixed>  $form
     * @param  array<string,mixed>  $entry
     */
    public function filterSpam(bool $isSpam, array $form, array $entry): bool
    {
        if ($isSpam) {
            return true;
        }

        $payload = $this->extractFieldValues($form, $entry);
        $formRef = (string) ($form['id'] ?? '');
        $signals = FormSignals::readRequest(self::ID);

        $result = $this->checker->check(
            self::ID,
            $formRef,
            $payload,
            isset($entry['ip']) ? (string) $entry['ip'] : null,
            isset($entry['user_agent']) ? (string) $entry['user_agent'] : null,
            $this->extractEmail($payload),
            $this->extractSubject($payload),
            null,
            $signals['seconds_to_submit'],
        );

        return $result->isSpam();
    }

    public function release(HeldSubmission $held): bool
    {
        if (! class_exists('GFAPI')) {
            return false;
        }

        $entryId = (int) $held->sourceRef();

        if ($entryId <= 0) {
            return false;
        }

        return (bool) \GFAPI::update_entry_property($entryId, 'status', 'active');
    }

    /**
     * @param  array<string,mixed>  $form
     * @param  array<string,mixed>  $entry
     * @return array<string,mixed>
     */
    private function extractFieldValues(array $form, array $entry): array
    {
        $values = [];

        if (! isset($form['fields']) || ! is_array($form['fields'])) {
            return $entry;
        }

        foreach ($form['fields'] as $field) {
            if (! is_object($field) || ! isset($field->id)) {
                continue;
            }

            $key = (string) $field->id;
            $label = isset($field->label) ? (string) $field->label : $key;

            if (array_key_exists($key, $entry)) {
                $values[$label] = $entry[$key];
            }
        }

        return $values !== [] ? $values : $entry;
    }
}

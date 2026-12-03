<?php

declare(strict_types=1);

namespace RiffRaff\Adapters;

use RiffRaff\Adapters\Concerns\ExtractsSenderFields;
use RiffRaff\Adapters\Concerns\ReadsVisitorDetails;
use RiffRaff\Spam\FormSignals;
use RiffRaff\Spam\SpamChecker;
use RiffRaff\Storage\HeldSubmission;

/**
 * Integrates with Ninja Forms via ninja_forms_submit_data.
 *
 * The only errors Ninja Forms takes from this filter are field errors under
 * errors[fields][<field id>]. It refuses the submission on one before any of
 * its actions run, so a spam verdict is neither saved nor emailed and is held
 * only on our side.
 */
final class NinjaFormsAdapter implements FormAdapter
{
    use ExtractsSenderFields;
    use ReadsVisitorDetails;

    public const ID = 'ninja';

    /**
     * Ninja's own slug for a server-side field error that its script clears
     * once the visitor edits the field. Any other slug stays until the page is
     * reloaded and blocks every further attempt to submit.
     */
    private const ERROR_SLUG = 'unique_field';

    /**
     * Field types a visitor cannot see or type into, so an error under one
     * would not show or could not be cleared.
     */
    private const NON_EDITABLE_TYPES = [
        'button', 'hcaptcha', 'hidden', 'hr', 'html', 'note', 'recaptcha', 'recaptcha_v3',
        'repeater', 'shipping', 'submit', 'timedsubmit', 'total', 'turnstile',
    ];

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
        return 'Ninja Forms';
    }

    public function isAvailable(): bool
    {
        return class_exists('Ninja_Forms') || defined('NF_PLUGIN_VERSION');
    }

    public function supportsRelease(): bool
    {
        return false;
    }

    public function register(): void
    {
        add_filter('ninja_forms_submit_data', [$this, 'filterSubmitData'], 10, 1);
        add_filter('ninja_forms_display_form_settings', [$this, 'addTimingSetting'], 10, 1);
    }

    /**
     * Adds the signed load time to the form settings Ninja Forms hands to its
     * script. The script posts those settings back with the submission, which
     * is the only route an extra value takes: it builds the request from its
     * own field models and ignores any other input in the form.
     *
     * @param  array<string,mixed>  $settings
     * @return array<string,mixed>
     */
    public function addTimingSetting(array $settings): array
    {
        $settings[FormSignals::TIMING_FIELD] = FormSignals::timingToken(self::ID);

        return $settings;
    }

    /**
     * Score the submission and, when it is spam, refuse it with an error
     * under one of the form's fields.
     *
     * @param  array<string,mixed>  $formData
     * @return array<string,mixed>
     */
    public function filterSubmitData(array $formData): array
    {
        $payload = [];
        $formRef = '';
        $valueLengths = [];

        if (isset($formData['id'])) {
            $formRef = (string) $formData['id'];
        } elseif (isset($formData['form_id'])) {
            $formRef = (string) $formData['form_id'];
        }

        if (isset($formData['fields']) && is_array($formData['fields'])) {
            foreach ($formData['fields'] as $fieldId => $field) {
                if (! is_array($field)) {
                    continue;
                }

                $key = (string) ($field['key'] ?? $field['id'] ?? '');
                $value = $field['value'] ?? null;

                if ($value === null || $value === '') {
                    continue;
                }

                $payload[$key !== '' ? $key : (string) ($field['id'] ?? '')] = $value;
                $valueLengths[$fieldId] = is_scalar($value) ? strlen((string) $value) : 0;
            }
        }

        $signals = FormSignals::read(self::ID, [
            FormSignals::TIMING_FIELD => $formData['settings'][FormSignals::TIMING_FIELD] ?? null,
        ]);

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

        $errorFieldId = $result->isSpam() ? $this->errorFieldId((int) $formRef, $valueLengths) : null;

        if ($errorFieldId !== null) {
            $formData['errors']['fields'][$errorFieldId] = [
                'slug' => self::ERROR_SLUG,
                'message' => __('This submission has been flagged as spam.', 'riffraff'),
            ];
        }

        return $formData;
    }

    /**
     * The field to put the spam error under: the one with the longest posted
     * value, usually the message.
     *
     * Only the form's own fields are candidates, because Ninja Forms looks for
     * errors under those alone, and an error under any other posted id would
     * let the submission through. Posted ids are the fallback only when Ninja
     * Forms cannot list the form's fields.
     *
     * @param  array<int|string,int>  $valueLengths  Length of each posted value, keyed by field id.
     * @return int|string|null
     */
    private function errorFieldId(int $formId, array $valueLengths)
    {
        $chosenId = null;
        $chosenLength = -1;

        foreach ($this->formFieldIds($formId) ?: array_keys($valueLengths) as $fieldId) {
            $length = $valueLengths[$fieldId] ?? 0;

            if ($length > $chosenLength) {
                $chosenId = $fieldId;
                $chosenLength = $length;
            }
        }

        return $chosenId;
    }

    /**
     * The form's field ids in form order, keeping only those a visitor can
     * edit when the form has any.
     *
     * @return array<int,int|string>
     */
    private function formFieldIds(int $formId): array
    {
        if ($formId <= 0 || ! function_exists('Ninja_Forms')) {
            return [];
        }

        $allIds = [];
        $editableIds = [];

        foreach (Ninja_Forms()->form($formId)->get_fields() as $field) {
            $allIds[] = $field->get_id();

            if (! in_array($field->get_setting('type'), self::NON_EDITABLE_TYPES, true)) {
                $editableIds[] = $field->get_id();
            }
        }

        return $editableIds ?: $allIds;
    }

    public function release(HeldSubmission $held): bool
    {
        return false;
    }
}

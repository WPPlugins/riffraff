<?php

declare(strict_types=1);

namespace RiffRaff\Adapters;

use RiffRaff\Adapters\Concerns\ExtractsSenderFields;
use RiffRaff\Adapters\Concerns\ReadsVisitorDetails;
use RiffRaff\Spam\FormSignals;
use RiffRaff\Spam\SpamChecker;
use RiffRaff\Storage\HeldSubmission;

/**
 * Integrates with Fluent Forms via fluentform/validation_errors.
 *
 * Fluent rejects a submission when this filter returns any error, so a spam
 * verdict stops the entry being saved and its notifications being sent. Fluent
 * has no hook that stores an entry as spam without still sending them.
 */
final class FluentFormsAdapter implements FormAdapter
{
    use ExtractsSenderFields;
    use ReadsVisitorDetails;

    public const ID = 'fluent';

    private const ERROR_KEY = 'riffraff_spam';

    /**
     * Later than other validation filters, so a submission they reject is not scored.
     */
    private const PRIORITY = 99;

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
        return 'Fluent Forms';
    }

    public function isAvailable(): bool
    {
        return defined('FLUENTFORM') || defined('FLUENTFORM_VERSION') || class_exists('FluentForm\\App\\Modules\\Form\\FormHandler');
    }

    public function supportsRelease(): bool
    {
        return false;
    }

    public function register(): void
    {
        add_filter('fluentform/validation_errors', [$this, 'filterValidationErrors'], self::PRIORITY, 4);
        add_filter('fluentform/white_listed_fields', [$this, 'allowTimingField']);
        add_action('fluentform/form_element_start', [$this, 'renderTimingField']);
    }

    /**
     * Prints the signed load time inside the form, ahead of its fields.
     */
    public function renderTimingField(): void
    {
        echo wp_kses(FormSignals::timingField(self::ID), FormSignals::allowedHtml());
    }

    /**
     * Keeps the load time in the data Fluent validates, which drops any posted key that is not a form input or on this list.
     *
     * @param  array<int,string>  $whiteListedFields
     * @return array<int,string>
     */
    public function allowTimingField(array $whiteListedFields): array
    {
        $whiteListedFields[] = FormSignals::TIMING_FIELD;

        return $whiteListedFields;
    }

    /**
     * Score a submission that passed Fluent's own validation, adding an error when it is spam.
     *
     * @param  array<string,mixed>  $errors  Validation errors so far, keyed by input name.
     * @param  array<string,mixed>  $formData  Fluent's sanitised submission.
     * @param  mixed  $form  Fluent's form model.
     * @param  array<string,mixed>  $fields  The form's inputs, keyed by input name.
     * @return array<string,mixed>
     */
    public function filterValidationErrors(array $errors, array $formData, $form, array $fields): array
    {
        if ($errors !== []) {
            return $errors;
        }

        $signals = FormSignals::read(self::ID, [
            FormSignals::TIMING_FIELD => $formData[FormSignals::TIMING_FIELD] ?? null,
        ]);

        $payload = array_intersect_key($formData, $fields);

        $result = $this->checker->check(
            self::ID,
            (string) ($form->id ?? ''),
            $payload,
            $this->ip(),
            $this->userAgent(),
            $this->extractEmail($payload),
            $this->extractSubject($payload),
            null,
            $signals['seconds_to_submit'],
        );

        if ($result->isSpam()) {
            $errors[self::ERROR_KEY] = [__('This submission has been flagged as spam.', 'riffraff')];
        }

        return $errors;
    }

    public function release(HeldSubmission $held): bool
    {
        return false;
    }
}

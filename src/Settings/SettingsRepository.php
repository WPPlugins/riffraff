<?php

declare(strict_types=1);

namespace RiffRaff\Settings;

/**
 * Read/write the plugin's single options row.
 */
final class SettingsRepository
{
    public const OPTION_KEY = 'riffraff_settings';

    public function get(): Settings
    {
        $raw = get_option(self::OPTION_KEY, []);

        if (! is_array($raw)) {
            $raw = [];
        }

        return Settings::fromArray($raw);
    }

    /**
     * @param  array<string,mixed>  $raw
     */
    public function save(array $raw): Settings
    {
        $settings = Settings::fromArray($raw);
        update_option(self::OPTION_KEY, $settings->toArray());

        return $settings;
    }
}

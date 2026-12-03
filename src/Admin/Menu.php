<?php

declare(strict_types=1);

namespace RiffRaff\Admin;

/**
 * Registers the top-level RiffRaff menu and its two submenus.
 *
 * The actual rendering is delegated to HeldController and SettingsPage; this
 * class only sets up the menu structure.
 */
final class Menu
{
    public const PARENT_SLUG = 'riffraff';

    public const SETTINGS_SLUG = 'riffraff-settings';

    public const CAPABILITY = 'manage_options';

    public const SCRIPT_HANDLE = 'riffraff-admin';

    /** @var array<int,string> */
    private array $screens = [];

    public function register(): void
    {
        add_action('admin_menu', [$this, 'register_menu']);
        add_action('admin_enqueue_scripts', [$this, 'enqueueAssets']);
    }

    public function enqueueAssets(string $hookSuffix): void
    {
        if (! in_array($hookSuffix, $this->screens, true)) {
            return;
        }

        wp_enqueue_script(
            self::SCRIPT_HANDLE,
            RIFFRAFF_URL . 'assets/admin.js',
            [],
            RIFFRAFF_VERSION,
            true,
        );
    }

    public function register_menu(): void
    {
        $this->screens[] = (string) add_menu_page(
            __('RiffRaff', 'riffraff'),
            __('RiffRaff', 'riffraff'),
            self::CAPABILITY,
            self::PARENT_SLUG,
            [HeldController::class, 'renderRouter'],
            'dashicons-shield-alt',
            75,
        );

        $this->screens[] = (string) add_submenu_page(
            self::PARENT_SLUG,
            __('Held Submissions', 'riffraff'),
            __('Held Submissions', 'riffraff'),
            self::CAPABILITY,
            self::PARENT_SLUG,
            [HeldController::class, 'renderRouter'],
        );

        $this->screens[] = (string) add_submenu_page(
            self::PARENT_SLUG,
            __('Settings', 'riffraff'),
            __('Settings', 'riffraff'),
            self::CAPABILITY,
            self::SETTINGS_SLUG,
            [SettingsPage::class, 'renderRouter'],
        );
    }
}

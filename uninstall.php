<?php

/**
 * Removes the plugin's table, options and transients when it is deleted from
 * the Plugins screen, on every site of a network.
 */

declare(strict_types=1);

use RiffRaff\Admin\SettingsPage;
use RiffRaff\Api\AuthTokenCache;
use RiffRaff\Autoloader;
use RiffRaff\Settings\SettingsRepository;
use RiffRaff\Storage\Schema;

if (! defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

require_once __DIR__ . '/src/Autoloader.php';
Autoloader::register();

/**
 * Remove the plugin's data from the current site.
 */
function riffraff_uninstall_site(): void
{
    Schema::drop();

    delete_option(SettingsRepository::OPTION_KEY);
    delete_transient(AuthTokenCache::KEY);
    delete_transient(SettingsPage::USAGE_CACHE_KEY);
    delete_transient(SettingsPage::TEST_NOTICE_KEY);

    riffraff_uninstall_github_build_data();
}

/**
 * Remove the options and transients the GitHub 1.0.0 build saved under its
 * earlier prefix, which updating to a later version leaves in place.
 */
function riffraff_uninstall_github_build_data(): void
{
    delete_option('alt_riffraff_settings');
    delete_option('alt_riffraff_db_version');
    delete_transient('alt_riffraff_auth_token');
    delete_transient('alt_riffraff_usage_snapshot');
    delete_transient('alt_riffraff_test_notice');
}

if (is_multisite()) {
    foreach (get_sites(['fields' => 'ids', 'number' => 0]) as $riffraff_site_id) {
        switch_to_blog((int) $riffraff_site_id);
        riffraff_uninstall_site();
        restore_current_blog();
    }
} else {
    riffraff_uninstall_site();
}

<?php

/**
 * Plugin Name:       RiffRaff
 * Plugin URI:        https://riff-raff.dev
 * Description:       Sends form submissions and comments through the RiffRaff spam-trust API and quarantines anything flagged as spam.
 * Version:           1.1.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            Alt Design
 * Author URI:        https://alt-design.net
 * License:           MIT
 * License URI:       https://opensource.org/licenses/MIT
 * Text Domain:       riffraff
 */

declare(strict_types=1);
use RiffRaff\Autoloader;
use RiffRaff\Plugin;

if (! defined('ABSPATH')) {
    exit;
}

define('RIFFRAFF_VERSION', '1.1.0');
define('RIFFRAFF_DIR', plugin_dir_path(__FILE__));
define('RIFFRAFF_URL', plugin_dir_url(__FILE__));

if (is_readable(RIFFRAFF_DIR . 'vendor/autoload.php')) {
    require_once RIFFRAFF_DIR . 'vendor/autoload.php';
} else {
    require_once RIFFRAFF_DIR . 'src/Autoloader.php';
    Autoloader::register();
}

register_activation_hook(__FILE__, [Plugin::class, 'activate']);
register_deactivation_hook(__FILE__, [Plugin::class, 'deactivate']);

add_action('plugins_loaded', static function (): void {
    Plugin::instance()->boot();
});

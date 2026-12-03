<?php

declare(strict_types=1);

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- included from a method, so these are local variables.

if (! defined('ABSPATH')) {
    exit;
}

$backUrl = add_query_arg(['page' => \RiffRaff\Admin\Menu::PARENT_SLUG], admin_url('admin.php'));
?>
<div class="wrap">
    <h1><?php esc_html_e('Submission Not Found', 'riffraff'); ?></h1>
    <p><?php esc_html_e('That held submission no longer exists. It may have been released or deleted.', 'riffraff'); ?></p>
    <p><a href="<?php echo esc_url($backUrl); ?>" class="button"><?php esc_html_e('Back to list', 'riffraff'); ?></a></p>
</div>

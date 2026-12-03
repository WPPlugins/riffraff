<?php

declare(strict_types=1);

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- included from a method, so these are local variables.

/**
 * @var array<int,\RiffRaff\Storage\HeldSubmission> $submissions
 * @var array<string,string> $adapterLabels
 * @var array<string,bool>   $releaseable
 */

if (! defined('ABSPATH')) {
    exit;
}

$flashMap = [
    'released' => __('Submission released.', 'riffraff'),
    'release_failed' => __('Could not release this submission.', 'riffraff'),
    'deleted' => __('Submission deleted.', 'riffraff'),
    'deleted_all' => __('All held submissions deleted.', 'riffraff'),
];

$flash = null;
$flashNonce = isset($_GET['_wpnonce']) ? sanitize_text_field(wp_unslash($_GET['_wpnonce'])) : '';

if ($flashNonce !== '' && wp_verify_nonce($flashNonce, \RiffRaff\Admin\HeldController::FLASH_NONCE_ACTION)) {
    foreach ($flashMap as $key => $message) {
        if (isset($_GET[$key])) {
            $flash = $message;

            break;
        }
    }
}
?>
<div class="wrap">
    <h1 class="wp-heading-inline"><?php esc_html_e('Held Submissions', 'riffraff'); ?></h1>

    <?php if (! empty($submissions)): ?>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="display:inline-block;margin-left:8px;" data-riffraff-confirm="<?php echo esc_attr__('Delete every held submission? This cannot be undone.', 'riffraff'); ?>">
            <input type="hidden" name="action" value="<?php echo esc_attr(\RiffRaff\Admin\HeldController::ACTION_DELETE_ALL); ?>" />
            <?php wp_nonce_field(\RiffRaff\Admin\HeldController::ACTION_DELETE_ALL); ?>
            <button type="submit" class="button button-secondary"><?php esc_html_e('Delete all', 'riffraff'); ?></button>
        </form>
    <?php endif; ?>

    <hr class="wp-header-end" />

    <?php if ($flash !== null): ?>
        <div class="notice notice-info is-dismissible"><p><?php echo esc_html($flash); ?></p></div>
    <?php endif; ?>

    <?php if (empty($submissions)): ?>
        <p><?php esc_html_e('Nothing held. Your inbox is clean.', 'riffraff'); ?></p>
    <?php else: ?>
        <table class="wp-list-table widefat striped">
            <thead>
                <tr>
                    <th><?php esc_html_e('Source', 'riffraff'); ?></th>
                    <th><?php esc_html_e('Score / Threshold', 'riffraff'); ?></th>
                    <th><?php esc_html_e('Excerpt', 'riffraff'); ?></th>
                    <th><?php esc_html_e('Received', 'riffraff'); ?></th>
                    <th><?php esc_html_e('Actions', 'riffraff'); ?></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($submissions as $submission): ?>
                <?php
                $sourceId = $submission->source();
                $sourceLabel = $adapterLabels[$sourceId] ?? $sourceId;
                $viewUrl = add_query_arg([
                    'page' => \RiffRaff\Admin\Menu::PARENT_SLUG,
                    'action' => 'view',
                    'id' => $submission->id(),
                ], admin_url('admin.php'));
                $canRelease = ! empty($releaseable[$sourceId]);
                ?>
                <tr>
                    <td><?php echo esc_html($sourceLabel); ?></td>
                    <td><?php echo esc_html($submission->score() . ' / ' . $submission->threshold()); ?></td>
                    <td><?php echo esc_html($submission->excerpt()); ?></td>
                    <td><?php echo esc_html($submission->createdAt()); ?></td>
                    <td>
                        <a href="<?php echo esc_url($viewUrl); ?>" class="button button-small"><?php esc_html_e('View', 'riffraff'); ?></a>

                        <?php if ($canRelease): ?>
                            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="display:inline-block;">
                                <input type="hidden" name="action" value="<?php echo esc_attr(\RiffRaff\Admin\HeldController::ACTION_RELEASE); ?>" />
                                <input type="hidden" name="id" value="<?php echo esc_attr((string) $submission->id()); ?>" />
                                <?php wp_nonce_field(\RiffRaff\Admin\HeldController::ACTION_RELEASE . '_' . $submission->id()); ?>
                                <button type="submit" class="button button-small"><?php esc_html_e('Release', 'riffraff'); ?></button>
                            </form>
                        <?php endif; ?>

                        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="display:inline-block;" data-riffraff-confirm="<?php echo esc_attr__('Delete this submission?', 'riffraff'); ?>">
                            <input type="hidden" name="action" value="<?php echo esc_attr(\RiffRaff\Admin\HeldController::ACTION_DELETE); ?>" />
                            <input type="hidden" name="id" value="<?php echo esc_attr((string) $submission->id()); ?>" />
                            <?php wp_nonce_field(\RiffRaff\Admin\HeldController::ACTION_DELETE . '_' . $submission->id()); ?>
                            <button type="submit" class="button button-small button-link-delete"><?php esc_html_e('Delete', 'riffraff'); ?></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

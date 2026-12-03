<?php

declare(strict_types=1);

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- included from a method, so these are local variables.

/**
 * @var \RiffRaff\Storage\HeldSubmission $submission
 * @var array<string,string> $adapterLabels
 * @var array<string,bool>   $releaseable
 */

if (! defined('ABSPATH')) {
    exit;
}

$sourceId = $submission->source();
$sourceLabel = $adapterLabels[$sourceId] ?? $sourceId;
$canRelease = ! empty($releaseable[$sourceId]);
$backUrl = add_query_arg(['page' => \RiffRaff\Admin\Menu::PARENT_SLUG], admin_url('admin.php'));
?>
<div class="wrap">
    <h1 class="wp-heading-inline"><?php esc_html_e('Held Submission', 'riffraff'); ?></h1>
    <a href="<?php echo esc_url($backUrl); ?>" class="page-title-action"><?php esc_html_e('Back to list', 'riffraff'); ?></a>

    <hr class="wp-header-end" />

    <table class="form-table" role="presentation">
        <tr>
            <th scope="row"><?php esc_html_e('Source', 'riffraff'); ?></th>
            <td><?php echo esc_html($sourceLabel); ?></td>
        </tr>
        <tr>
            <th scope="row"><?php esc_html_e('Source Reference', 'riffraff'); ?></th>
            <td><code><?php echo esc_html($submission->sourceRef()); ?></code></td>
        </tr>
        <tr>
            <th scope="row"><?php esc_html_e('Score / Threshold', 'riffraff'); ?></th>
            <td><?php echo esc_html($submission->score() . ' / ' . $submission->threshold()); ?></td>
        </tr>
        <tr>
            <th scope="row"><?php esc_html_e('IP Address', 'riffraff'); ?></th>
            <td><?php echo esc_html((string) ($submission->ipAddress() ?? __('Not recorded', 'riffraff'))); ?></td>
        </tr>
        <tr>
            <th scope="row"><?php esc_html_e('User Agent', 'riffraff'); ?></th>
            <td><?php echo esc_html((string) ($submission->userAgent() ?? __('Not recorded', 'riffraff'))); ?></td>
        </tr>
        <tr>
            <th scope="row"><?php esc_html_e('Received', 'riffraff'); ?></th>
            <td><?php echo esc_html($submission->createdAt()); ?></td>
        </tr>
        <tr>
            <th scope="row"><?php esc_html_e('Reasons', 'riffraff'); ?></th>
            <td>
                <?php if ($submission->reasons() === []): ?>
                    <?php esc_html_e('None given', 'riffraff'); ?>
                <?php else: ?>
                    <ul style="margin:0;list-style:disc;padding-left:1.2em;">
                        <?php foreach ($submission->reasons() as $reason): ?>
                            <li><?php echo esc_html($reason); ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </td>
        </tr>
    </table>

    <h2><?php esc_html_e('Payload', 'riffraff'); ?></h2>
    <pre style="white-space: pre-wrap; background: #f6f7f7; padding: 1em; border-radius: 4px;"><?php
        echo esc_html((string) wp_json_encode($submission->payload(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    ?></pre>

    <p>
        <?php if ($canRelease): ?>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="display:inline-block;">
                <input type="hidden" name="action" value="<?php echo esc_attr(\RiffRaff\Admin\HeldController::ACTION_RELEASE); ?>" />
                <input type="hidden" name="id" value="<?php echo esc_attr((string) $submission->id()); ?>" />
                <?php wp_nonce_field(\RiffRaff\Admin\HeldController::ACTION_RELEASE . '_' . $submission->id()); ?>
                <button type="submit" class="button button-primary"><?php esc_html_e('Release', 'riffraff'); ?></button>
            </form>
        <?php endif; ?>

        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="display:inline-block;" data-riffraff-confirm="<?php echo esc_attr__('Delete this submission?', 'riffraff'); ?>">
            <input type="hidden" name="action" value="<?php echo esc_attr(\RiffRaff\Admin\HeldController::ACTION_DELETE); ?>" />
            <input type="hidden" name="id" value="<?php echo esc_attr((string) $submission->id()); ?>" />
            <?php wp_nonce_field(\RiffRaff\Admin\HeldController::ACTION_DELETE . '_' . $submission->id()); ?>
            <button type="submit" class="button button-link-delete"><?php esc_html_e('Delete', 'riffraff'); ?></button>
        </form>
    </p>
</div>

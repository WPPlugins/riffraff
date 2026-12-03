<?php

declare(strict_types=1);

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- included from a method, so these are local variables.

/**
 * @var \RiffRaff\Settings\Settings              $settings
 * @var array<int,\RiffRaff\Adapters\FormAdapter> $adapters
 * @var array{success:bool,message:string}|null           $testResult
 * @var \RiffRaff\Api\UsageResult|null          $usage
 */

if (! defined('ABSPATH')) {
    exit;
}

$optionKey = \RiffRaff\Settings\SettingsRepository::OPTION_KEY;
$enabled = $settings->enabledMap();
?>
<div class="wrap">
    <h1><?php esc_html_e('RiffRaff Settings', 'riffraff'); ?></h1>

    <?php if (is_array($testResult)): ?>
        <div class="notice <?php echo esc_attr($testResult['success'] ? 'notice-success' : 'notice-error'); ?>">
            <p><?php echo esc_html($testResult['message']); ?></p>
        </div>
    <?php endif; ?>

    <?php if ($settings->hasCredentials()): ?>
        <?php
        $percent = $usage !== null ? $usage->percentUsed() : null;
        $usageClasses = ['riffraff-usage'];
        if ($usage !== null && ! $usage->isUnlimited() && $percent !== null) {
            if ($percent >= 100) {
                $usageClasses[] = 'is-over';
            } elseif ($percent >= 80) {
                $usageClasses[] = 'is-warning';
            }
        }
        ?>
        <div class="<?php echo esc_attr(implode(' ', $usageClasses)); ?>" style="margin:1em 0;padding:1em 1.25em;background:#fff;border:1px solid #c3c4c7;border-left-width:4px;border-left-color:#2271b1;">
            <h2 style="margin-top:0;"><?php esc_html_e('API Usage', 'riffraff'); ?></h2>
            <?php if ($usage === null): ?>
                <p>
                    <?php esc_html_e('Could not fetch usage from the RiffRaff API. Try testing the connection or check back shortly.', 'riffraff'); ?>
                </p>
            <?php elseif ($usage->isUnlimited()): ?>
                <?php
                $planStatusLabel = $usage->isExempt()
                    ? __('Exempt', 'riffraff')
                    : __('Unlimited', 'riffraff');
                ?>
                <p>
                    <strong><?php echo esc_html(number_format_i18n($usage->used())); ?></strong>
                    <?php esc_html_e('checks this month', 'riffraff'); ?>
                    &middot;
                    <em><?php echo esc_html($planStatusLabel); ?></em>
                    <?php if ($usage->planName() !== null): ?>
                        (<?php echo esc_html($usage->planName()); ?>)
                    <?php endif; ?>
                </p>
            <?php else: ?>
                <?php
                $limit = (int) $usage->limit();
                $used = $usage->used();
                $remaining = (int) $usage->remaining();
                $percent = (int) ($usage->percentUsed() ?? 0);
                $resetsAt = $usage->resetsAt();
                $resetsDisplay = $resetsAt !== null
                    ? wp_date(get_option('date_format', 'j M Y'), strtotime($resetsAt) ?: null)
                    : null;
                ?>
                <p style="margin-bottom:0.25em;">
                    <strong><?php echo esc_html(number_format_i18n($used)); ?></strong>
                    /
                    <?php echo esc_html(number_format_i18n($limit)); ?>
                    <?php esc_html_e('checks used this month', 'riffraff'); ?>
                    <?php if ($usage->planName() !== null): ?>
                        &middot; <?php echo esc_html($usage->planName()); ?>
                    <?php endif; ?>
                </p>
                <div
                    role="progressbar"
                    aria-valuemin="0"
                    aria-valuemax="100"
                    aria-valuenow="<?php echo esc_attr((string) $percent); ?>"
                    style="height:12px;background:#f0f0f1;border-radius:6px;overflow:hidden;margin:0.5em 0;"
                >
                    <div style="height:100%;width:<?php echo esc_attr((string) min(100, max(0, $percent))); ?>%;background:<?php
                        echo esc_attr($percent >= 100 ? '#d63638' : ($percent >= 80 ? '#dba617' : '#2271b1'));
                    ?>;"></div>
                </div>
                <p style="margin:0;color:#646970;">
                    <?php echo esc_html(sprintf(
                        /* translators: 1: percent used, 2: remaining count */
                        __('%1$d%% used &middot; %2$s remaining', 'riffraff'),
                        $percent,
                        number_format_i18n(max(0, $remaining)),
                    )); ?>
                    <?php if ($resetsDisplay !== null): ?>
                        &middot;
                        <?php echo esc_html(sprintf(
                            /* translators: %s: date when usage resets */
                            __('resets %s', 'riffraff'),
                            $resetsDisplay,
                        )); ?>
                    <?php endif; ?>
                </p>
                <?php if ($percent >= 100): ?>
                    <p style="margin:0.5em 0 0;color:#d63638;">
                        <strong><?php esc_html_e('Quota exhausted.', 'riffraff'); ?></strong>
                        <?php esc_html_e('New submissions will not be checked until the period resets.', 'riffraff'); ?>
                    </p>
                <?php elseif ($percent >= 80): ?>
                    <p style="margin:0.5em 0 0;color:#996800;">
                        <?php esc_html_e('You are approaching your monthly limit. Consider upgrading your plan.', 'riffraff'); ?>
                    </p>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <form method="post" action="options.php">
        <?php settings_fields(\RiffRaff\Admin\Menu::SETTINGS_SLUG); ?>

        <h2><?php esc_html_e('Credentials', 'riffraff'); ?></h2>
        <p class="description">
            <?php esc_html_e('Provide either an API key OR an email/password pair. If both are set, the API key takes precedence.', 'riffraff'); ?>
        </p>

        <table class="form-table" role="presentation">
            <tr>
                <th scope="row"><label for="riffraff-api-key"><?php esc_html_e('API Key', 'riffraff'); ?></label></th>
                <td>
                    <input
                        type="password"
                        autocomplete="new-password"
                        id="riffraff-api-key"
                        name="<?php echo esc_attr($optionKey); ?>[api_key]"
                        value=""
                        placeholder="<?php echo esc_attr($settings->apiKey() !== '' ? '••••••••' : ''); ?>"
                        class="regular-text"
                    />
                    <?php if ($settings->apiKey() !== ''): ?>
                        <p class="description">
                            <?php esc_html_e('Leave blank to keep the current key.', 'riffraff'); ?>
                        </p>
                        <p>
                            <label>
                                <input type="checkbox" name="<?php echo esc_attr($optionKey); ?>[remove_api_key]" value="1" />
                                <?php esc_html_e('Remove the saved key', 'riffraff'); ?>
                            </label>
                        </p>
                    <?php endif; ?>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="riffraff-api-email"><?php esc_html_e('Email', 'riffraff'); ?></label></th>
                <td>
                    <input
                        type="email"
                        id="riffraff-api-email"
                        name="<?php echo esc_attr($optionKey); ?>[api_email]"
                        value="<?php echo esc_attr($settings->apiEmail()); ?>"
                        class="regular-text"
                    />
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="riffraff-api-password"><?php esc_html_e('Password', 'riffraff'); ?></label></th>
                <td>
                    <input
                        type="password"
                        autocomplete="new-password"
                        id="riffraff-api-password"
                        name="<?php echo esc_attr($optionKey); ?>[api_password]"
                        value=""
                        placeholder="<?php echo esc_attr($settings->apiPassword() !== '' ? '••••••••' : ''); ?>"
                        class="regular-text"
                    />
                    <p class="description">
                        <?php esc_html_e('Leave blank to keep the current password.', 'riffraff'); ?>
                    </p>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="riffraff-auth-endpoint"><?php esc_html_e('Auth Endpoint (optional)', 'riffraff'); ?></label></th>
                <td>
                    <input
                        type="url"
                        id="riffraff-auth-endpoint"
                        name="<?php echo esc_attr($optionKey); ?>[auth_endpoint]"
                        value="<?php echo esc_attr($settings->authEndpoint()); ?>"
                        placeholder="<?php echo esc_attr(\RiffRaff\Api\Client::DEFAULT_AUTH_ENDPOINT); ?>"
                        class="regular-text"
                    />
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="riffraff-evaluate-endpoint"><?php esc_html_e('Evaluate Endpoint (optional)', 'riffraff'); ?></label></th>
                <td>
                    <input
                        type="url"
                        id="riffraff-evaluate-endpoint"
                        name="<?php echo esc_attr($optionKey); ?>[evaluate_endpoint]"
                        value="<?php echo esc_attr($settings->evaluateEndpoint()); ?>"
                        placeholder="<?php echo esc_attr(\RiffRaff\Api\Client::DEFAULT_EVALUATE_ENDPOINT); ?>"
                        class="regular-text"
                    />
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="riffraff-usage-endpoint"><?php esc_html_e('Usage Endpoint (optional)', 'riffraff'); ?></label></th>
                <td>
                    <input
                        type="url"
                        id="riffraff-usage-endpoint"
                        name="<?php echo esc_attr($optionKey); ?>[usage_endpoint]"
                        value="<?php echo esc_attr($settings->usageEndpoint()); ?>"
                        placeholder="<?php echo esc_attr(\RiffRaff\Api\Client::DEFAULT_USAGE_ENDPOINT); ?>"
                        class="regular-text"
                    />
                </td>
            </tr>
        </table>

        <h2><?php esc_html_e('Sources', 'riffraff'); ?></h2>
        <p class="description">
            <?php esc_html_e('Enable RiffRaff per form source. Sources whose host plugin is not active are disabled.', 'riffraff'); ?>
        </p>
        <p class="description">
            <?php
            echo wp_kses(
                sprintf(
                    /* translators: 1: RiffRaff terms URL, 2: RiffRaff privacy policy URL */
                    __('For each source you enable, the text of every submission, with the sender\'s email address and subject, is sent to the RiffRaff service at api.riff-raff.dev to be checked. See the <a href="%1$s">terms of service</a> and <a href="%2$s">privacy policy</a>.', 'riffraff'),
                    esc_url(\RiffRaff\Admin\SettingsPage::TERMS_URL),
                    esc_url(\RiffRaff\Admin\SettingsPage::PRIVACY_URL),
                ),
                ['a' => ['href' => true]],
            );
            ?>
        </p>

        <table class="form-table" role="presentation">
            <?php foreach ($adapters as $adapter): ?>
                <?php
                $id = $adapter->id();
                $available = $adapter->isAvailable();
                $checked = $available && ! empty($enabled[$id]);
                ?>
                <tr>
                    <th scope="row"><?php echo esc_html($adapter->label()); ?></th>
                    <td>
                        <label>
                            <input
                                type="checkbox"
                                name="<?php echo esc_attr($optionKey); ?>[enabled][<?php echo esc_attr($id); ?>]"
                                value="1"
                                <?php checked($checked); ?>
                                <?php disabled(! $available); ?>
                            />
                            <?php if ($available): ?>
                                <?php esc_html_e('Enabled', 'riffraff'); ?>
                            <?php else: ?>
                                <em><?php esc_html_e('Plugin not detected', 'riffraff'); ?></em>
                            <?php endif; ?>
                        </label>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>

        <?php submit_button(); ?>
    </form>

    <hr />

    <h2><?php esc_html_e('Test Connection', 'riffraff'); ?></h2>
    <p class="description">
        <?php esc_html_e('Save your credentials first, then click below to verify them against the RiffRaff API.', 'riffraff'); ?>
    </p>
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
        <input type="hidden" name="action" value="<?php echo esc_attr(\RiffRaff\Admin\SettingsPage::ACTION_TEST); ?>" />
        <?php wp_nonce_field(\RiffRaff\Admin\SettingsPage::ACTION_TEST); ?>
        <?php submit_button(__('Test connection', 'riffraff'), 'secondary', 'submit', false); ?>
    </form>
</div>

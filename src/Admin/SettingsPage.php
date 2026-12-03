<?php

declare(strict_types=1);

namespace RiffRaff\Admin;

use Closure;
use RiffRaff\Adapters\FormAdapter;
use RiffRaff\Api\Client;
use RiffRaff\Api\UsageResult;
use RiffRaff\Plugin;
use RiffRaff\Settings\SettingsRepository;

/**
 * Renders and persists the Settings screen.
 *
 * Uses the Settings API to register the option, with manual rendering for the
 * per-adapter checkboxes since they depend on runtime availability of each
 * host plugin. A "Test connection" button POSTs back via admin-post.
 */
final class SettingsPage
{
    public const ACTION_TEST = 'riffraff_test_connection';

    public const USAGE_CACHE_KEY = 'riffraff_usage_snapshot';

    public const TEST_NOTICE_KEY = 'riffraff_test_notice';

    public const TERMS_URL = 'https://riff-raff.dev/terms';

    public const PRIVACY_URL = 'https://riff-raff.dev/privacy';

    public const USAGE_CACHE_TTL = 60;

    private SettingsRepository $repository;

    private Client $client;

    /** @var Closure(): array<int,FormAdapter> */
    private Closure $adapters;

    /**
     * @param  Closure(): array<int,FormAdapter>  $adapters
     */
    public function __construct(SettingsRepository $repository, Client $client, Closure $adapters)
    {
        $this->repository = $repository;
        $this->client = $client;
        $this->adapters = $adapters;
    }

    public function register(): void
    {
        add_action('admin_init', [$this, 'registerSetting']);
        add_action('admin_init', [$this, 'addPrivacyPolicyContent']);
        add_action('admin_post_' . self::ACTION_TEST, [$this, 'handleTestConnection']);
        add_action('update_option_' . SettingsRepository::OPTION_KEY, [$this, 'clearUsageCache']);
    }

    public function clearUsageCache(): void
    {
        delete_transient(self::USAGE_CACHE_KEY);
    }

    public function registerSetting(): void
    {
        register_setting(Menu::SETTINGS_SLUG, SettingsRepository::OPTION_KEY, [
            'type' => 'array',
            'sanitize_callback' => [$this, 'sanitize'],
            'default' => [],
        ]);
    }

    public static function renderRouter(): void
    {
        /** @var SettingsPage $self */
        $self = Plugin::instance()->container()->get(self::class);
        $self->render();
    }

    public function render(): void
    {
        if (! current_user_can(Menu::CAPABILITY)) {
            wp_die(esc_html__('You do not have permission to access this page.', 'riffraff'));
        }

        $settings = $this->repository->get();
        $adapters = ($this->adapters)();

        $testResult = null;
        $notice = get_transient(self::TEST_NOTICE_KEY);

        if (is_array($notice)) {
            $testResult = $notice;
            delete_transient(self::TEST_NOTICE_KEY);
        }

        $usage = $this->resolveUsage($settings->hasCredentials());

        include __DIR__ . '/views/settings.php';
    }

    public function resolveUsage(bool $hasCredentials): ?UsageResult
    {
        if (! $hasCredentials) {
            return null;
        }

        $cached = get_transient(self::USAGE_CACHE_KEY);

        if (is_array($cached)) {
            return UsageResult::fromArray($cached);
        }

        $usage = $this->client->usage();

        if ($usage !== null) {
            set_transient(self::USAGE_CACHE_KEY, $usage->toArray(), self::USAGE_CACHE_TTL);
        }

        return $usage;
    }

    /**
     * @param  array<string,mixed>  $input
     * @return array<string,mixed>
     */
    public function sanitize($input): array
    {
        if (! is_array($input)) {
            $input = [];
        }

        $current = $this->repository->get();
        $submittedKey = isset($input['api_key']) ? sanitize_text_field((string) $input['api_key']) : '';
        $submittedPassword = isset($input['api_password']) ? (string) $input['api_password'] : '';

        $clean = [
            'api_key' => $this->resolveApiKey($submittedKey, ! empty($input['remove_api_key']), $current->apiKey()),
            'api_email' => isset($input['api_email']) ? sanitize_email((string) $input['api_email']) : '',
            'api_password' => $submittedPassword !== '' ? $submittedPassword : $current->apiPassword(),
            'auth_endpoint' => isset($input['auth_endpoint']) ? esc_url_raw((string) $input['auth_endpoint'], ['https']) : '',
            'evaluate_endpoint' => isset($input['evaluate_endpoint']) ? esc_url_raw((string) $input['evaluate_endpoint'], ['https']) : '',
            'usage_endpoint' => isset($input['usage_endpoint']) ? esc_url_raw((string) $input['usage_endpoint'], ['https']) : '',
            'enabled' => [],
        ];

        $rawEnabled = isset($input['enabled']) && is_array($input['enabled']) ? $input['enabled'] : [];

        foreach (($this->adapters)() as $adapter) {
            $clean['enabled'][$adapter->id()] = ! empty($rawEnabled[$adapter->id()]);
        }

        return $clean;
    }

    /**
     * The key to store: a newly entered one, none if removal was ticked, or
     * the saved one, since the field is never filled in with it.
     */
    private function resolveApiKey(string $submitted, bool $remove, string $saved): string
    {
        if ($submitted !== '') {
            return $submitted;
        }

        return $remove ? '' : $saved;
    }

    public function addPrivacyPolicyContent(): void
    {
        $content = sprintf(
            /* translators: %s: RiffRaff privacy policy URL */
            __('This site uses RiffRaff to check comments and form submissions for spam. For each source switched on in the RiffRaff settings, the text of a submission, the sender\'s email address and the subject are sent to the RiffRaff service, run by Alt Design Limited, to be scored. Submissions flagged as spam are kept on this site, with the sender\'s IP address and browser user agent, until an administrator releases or deletes them. The RiffRaff privacy policy is at %s.', 'riffraff'),
            self::PRIVACY_URL,
        );

        wp_add_privacy_policy_content('RiffRaff', wp_kses_post(wpautop($content, false)));
    }

    public function handleTestConnection(): void
    {
        if (! current_user_can(Menu::CAPABILITY)) {
            wp_die(esc_html__('You do not have permission to do this.', 'riffraff'));
        }

        check_admin_referer(self::ACTION_TEST);

        $this->clearUsageCache();
        $success = $this->client->testConnection();

        set_transient(self::TEST_NOTICE_KEY, [
            'success' => $success,
            'message' => $success
                ? __('Connection successful, credentials accepted.', 'riffraff')
                : __('Could not authenticate with the RiffRaff API. Double-check your credentials.', 'riffraff'),
        ], 60);

        wp_safe_redirect(add_query_arg('page', Menu::SETTINGS_SLUG, admin_url('admin.php')));
        exit;
    }
}

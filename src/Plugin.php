<?php

declare(strict_types=1);

namespace RiffRaff;

use RiffRaff\Adapters\CommentsAdapter;
use RiffRaff\Adapters\ContactForm7Adapter;
use RiffRaff\Adapters\FluentFormsAdapter;
use RiffRaff\Adapters\FormAdapter;
use RiffRaff\Adapters\GravityFormsAdapter;
use RiffRaff\Adapters\NinjaFormsAdapter;
use RiffRaff\Adapters\WpFormsAdapter;
use RiffRaff\Admin\HeldController;
use RiffRaff\Admin\Menu;
use RiffRaff\Admin\SettingsPage;
use RiffRaff\Api\AuthTokenCache;
use RiffRaff\Api\Client;
use RiffRaff\Settings\Settings;
use RiffRaff\Settings\SettingsRepository;
use RiffRaff\Spam\ContentFlattener;
use RiffRaff\Spam\SpamChecker;
use RiffRaff\Storage\HeldSubmissionRepository;
use RiffRaff\Storage\Schema;

/**
 * Single-entry bootstrap for the plugin.
 *
 * Wires every dependency in {@see boot()}, exposes activation/deactivation
 * hooks as static callables, and surfaces a filter `riffraff_adapters`
 * so third-party code can extend the list of form sources.
 */
final class Plugin
{
    private static ?Plugin $instance = null;

    private Container $container;

    private bool $booted = false;

    private function __construct()
    {
        $this->container = new Container;
        $this->registerBindings();
    }

    public static function instance(): self
    {
        if (! self::$instance instanceof self) {
            self::$instance = new self;
        }

        return self::$instance;
    }

    public function container(): Container
    {
        return $this->container;
    }

    public function boot(): void
    {
        if ($this->booted) {
            return;
        }

        $this->booted = true;

        if (is_admin()) {
            Schema::install();
        }

        if (! Schema::isInstalled()) {
            add_action('admin_notices', [$this, 'renderSchemaNotice']);

            return;
        }

        /** @var SettingsRepository $repo */
        $repo = $this->container->get(SettingsRepository::class);
        $settings = $repo->get();

        $this->container->instance(Settings::class, $settings);

        foreach ($this->adapters() as $adapter) {
            if (! $adapter->isAvailable()) {
                continue;
            }

            if (! $settings->isEnabled($adapter->id())) {
                continue;
            }

            $adapter->register();
        }

        if (is_admin()) {
            /** @var Menu $menu */
            $menu = $this->container->get(Menu::class);
            $menu->register();

            /** @var SettingsPage $settingsPage */
            $settingsPage = $this->container->get(SettingsPage::class);
            $settingsPage->register();

            /** @var HeldController $controller */
            $controller = $this->container->get(HeldController::class);
            $controller->register();
        }
    }

    /**
     * @return array<int,FormAdapter>
     */
    public function adapters(): array
    {
        $defaults = [
            $this->container->get(CommentsAdapter::class),
            $this->container->get(ContactForm7Adapter::class),
            $this->container->get(GravityFormsAdapter::class),
            $this->container->get(WpFormsAdapter::class),
            $this->container->get(FluentFormsAdapter::class),
            $this->container->get(NinjaFormsAdapter::class),
        ];

        /** @var array<int,FormAdapter> $adapters */
        $adapters = apply_filters('riffraff_adapters', $defaults, $this->container);

        return array_values(array_filter($adapters, static fn ($adapter) => $adapter instanceof FormAdapter));
    }

    /**
     * Tells administrators that nothing is being checked because the plugin's
     * table could not be created.
     */
    public function renderSchemaNotice(): void
    {
        if (! current_user_can(Menu::CAPABILITY)) {
            return;
        }

        printf(
            '<div class="notice notice-error"><p>%s</p></div>',
            esc_html(sprintf(
                /* translators: %s: database table name */
                __('RiffRaff could not create its database table (%s), so submissions are not being checked. Check that the database user can create tables, then reload this page.', 'riffraff'),
                Schema::tableName(),
            )),
        );
    }

    public static function activate(): void
    {
        Schema::install();
    }

    public static function deactivate(): void
    {
        // Intentionally a no-op: deactivation should leave held submissions
        // intact in case the user reactivates. Uninstall drops the table.
    }

    private function registerBindings(): void
    {
        $c = $this->container;

        $c->set(SettingsRepository::class, static fn () => new SettingsRepository);
        $c->set(AuthTokenCache::class, static fn () => new AuthTokenCache);
        $c->set(ContentFlattener::class, static fn () => new ContentFlattener);
        $c->set(HeldSubmissionRepository::class, static fn () => new HeldSubmissionRepository);

        $c->set(Settings::class, static function (Container $c): Settings {
            /** @var SettingsRepository $repo */
            $repo = $c->get(SettingsRepository::class);

            return $repo->get();
        });

        $c->set(Client::class, static function (Container $c): Client {
            return new Client(
                $c->get(Settings::class),
                $c->get(AuthTokenCache::class),
            );
        });

        $c->set(SpamChecker::class, static function (Container $c): SpamChecker {
            return new SpamChecker(
                $c->get(Client::class),
                $c->get(ContentFlattener::class),
                $c->get(HeldSubmissionRepository::class),
            );
        });

        $adapterClasses = [
            CommentsAdapter::class,
            ContactForm7Adapter::class,
            GravityFormsAdapter::class,
            WpFormsAdapter::class,
            FluentFormsAdapter::class,
            NinjaFormsAdapter::class,
        ];

        foreach ($adapterClasses as $class) {
            $c->set($class, static fn (Container $c) => new $class($c->get(SpamChecker::class)));
        }

        $c->set(Menu::class, static fn () => new Menu);

        $c->set(SettingsPage::class, static function (Container $c): SettingsPage {
            return new SettingsPage(
                $c->get(SettingsRepository::class),
                $c->get(Client::class),
                static function (): array {
                    return Plugin::instance()->adapters();
                },
            );
        });

        $c->set(HeldController::class, static function (Container $c): HeldController {
            return new HeldController(
                $c->get(HeldSubmissionRepository::class),
                static function (): array {
                    return Plugin::instance()->adapters();
                },
            );
        });
    }
}

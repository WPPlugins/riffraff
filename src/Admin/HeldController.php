<?php

declare(strict_types=1);

namespace RiffRaff\Admin;

use Closure;
use RiffRaff\Adapters\FormAdapter;
use RiffRaff\Plugin;
use RiffRaff\Storage\HeldSubmission;
use RiffRaff\Storage\HeldSubmissionRepository;

/**
 * Handles every action and render on the Held Submissions screen:
 *
 *  - index: list table
 *  - view:  single submission detail
 *  - release / delete / delete-all: state-changing actions, all nonce-guarded
 *
 * Action handlers run on admin_init so they execute *before* render and can
 * redirect with a clean URL.
 */
final class HeldController
{
    public const ACTION_RELEASE = 'riffraff_release';

    public const ACTION_DELETE = 'riffraff_delete';

    public const ACTION_DELETE_ALL = 'riffraff_delete_all';

    public const FLASH_NONCE_ACTION = 'riffraff_flash';

    private HeldSubmissionRepository $repository;

    /** @var Closure(): array<int,FormAdapter> */
    private Closure $adapters;

    /**
     * @param  Closure(): array<int,FormAdapter>  $adapters
     */
    public function __construct(HeldSubmissionRepository $repository, Closure $adapters)
    {
        $this->repository = $repository;
        $this->adapters = $adapters;
    }

    public function register(): void
    {
        add_action('admin_post_' . self::ACTION_RELEASE, [$this, 'handleRelease']);
        add_action('admin_post_' . self::ACTION_DELETE, [$this, 'handleDelete']);
        add_action('admin_post_' . self::ACTION_DELETE_ALL, [$this, 'handleDeleteAll']);
    }

    public static function renderRouter(): void
    {
        /** @var HeldController $self */
        $self = Plugin::instance()->container()->get(self::class);
        $self->render();
    }

    public function render(): void
    {
        if (! current_user_can(Menu::CAPABILITY)) {
            wp_die(esc_html__('You do not have permission to access this page.', 'riffraff'));
        }

        $action = isset($_GET['action']) ? sanitize_key(wp_unslash($_GET['action'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- chooses which read-only screen to show.

        if ($action === 'view') {
            $this->renderShow();

            return;
        }

        $this->renderIndex();
    }

    private function renderIndex(): void
    {
        $submissions = $this->repository->all(100, 0);
        $adapterLabels = $this->adapterLabels();
        $releaseable = $this->releaseableMap();

        include __DIR__ . '/views/index.php';
    }

    private function renderShow(): void
    {
        $id = isset($_GET['id']) ? absint(wp_unslash($_GET['id'])) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- chooses which held submission to show, read only.
        $submission = $id > 0 ? $this->repository->find($id) : null;

        if (! $submission instanceof HeldSubmission) {
            include __DIR__ . '/views/not-found.php';

            return;
        }

        $adapterLabels = $this->adapterLabels();
        $releaseable = $this->releaseableMap();

        include __DIR__ . '/views/show.php';
    }

    public function handleRelease(): void
    {
        $this->authorize();

        $id = isset($_POST['id']) ? absint(wp_unslash($_POST['id'])) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- the nonce action includes the id, so it is checked on the next line.
        check_admin_referer(self::ACTION_RELEASE . '_' . $id);

        $submission = $this->repository->find($id);

        if ($submission instanceof HeldSubmission) {
            $adapter = $this->adapterFor($submission->source());

            if ($adapter !== null && $adapter->supportsRelease() && $adapter->release($submission)) {
                $this->repository->delete($id);
                $this->redirect(['released' => 1]);
            }

            $this->redirect(['release_failed' => 1]);
        }

        $this->redirect();
    }

    public function handleDelete(): void
    {
        $this->authorize();

        $id = isset($_POST['id']) ? absint(wp_unslash($_POST['id'])) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- the nonce action includes the id, so it is checked on the next line.
        check_admin_referer(self::ACTION_DELETE . '_' . $id);

        if ($id > 0) {
            $this->repository->delete($id);
        }

        $this->redirect(['deleted' => 1]);
    }

    public function handleDeleteAll(): void
    {
        $this->authorize();

        check_admin_referer(self::ACTION_DELETE_ALL);

        $this->repository->deleteAll();
        $this->redirect(['deleted_all' => 1]);
    }

    private function authorize(): void
    {
        if (! current_user_can(Menu::CAPABILITY)) {
            wp_die(esc_html__('You do not have permission to do this.', 'riffraff'));
        }
    }

    /**
     * @param  array<string,string|int>  $extra
     */
    private function redirect(array $extra = []): void
    {
        $args = array_merge([
            'page' => Menu::PARENT_SLUG,
            '_wpnonce' => wp_create_nonce(self::FLASH_NONCE_ACTION),
        ], $extra);
        wp_safe_redirect(add_query_arg($args, admin_url('admin.php')));
        exit;
    }

    private function adapterFor(string $id): ?FormAdapter
    {
        foreach (($this->adapters)() as $adapter) {
            if ($adapter->id() === $id) {
                return $adapter;
            }
        }

        return null;
    }

    /**
     * @return array<string,string>
     */
    private function adapterLabels(): array
    {
        $labels = [];

        foreach (($this->adapters)() as $adapter) {
            $labels[$adapter->id()] = $adapter->label();
        }

        return $labels;
    }

    /**
     * @return array<string,bool>
     */
    private function releaseableMap(): array
    {
        $map = [];

        foreach (($this->adapters)() as $adapter) {
            $map[$adapter->id()] = $adapter->supportsRelease();
        }

        return $map;
    }
}

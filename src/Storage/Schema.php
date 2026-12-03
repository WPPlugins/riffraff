<?php

declare(strict_types=1);

namespace RiffRaff\Storage;

/**
 * Creates / migrates the wp_riffraff_holds table via dbDelta().
 */
final class Schema
{
    public const TABLE = 'riffraff_holds';

    public const DB_VERSION = '1.1';

    public const DB_VERSION_OPTION = 'riffraff_db_version';

    public static function tableName(): string
    {
        global $wpdb;

        return $wpdb->prefix . self::TABLE;
    }

    /**
     * Whether the table for the current schema version has been created.
     */
    public static function isInstalled(): bool
    {
        return get_option(self::DB_VERSION_OPTION) === self::DB_VERSION;
    }

    /**
     * Creates or updates the table, and records the schema version only once
     * the table exists. Database errors go to the error log rather than the
     * screen, so activation prints nothing.
     */
    public static function install(): void
    {
        global $wpdb;

        if (self::isInstalled()) {
            return;
        }

        $table = self::tableName();
        $charsetCollate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE {$table} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            source varchar(32) NOT NULL,
            source_ref varchar(64) NOT NULL DEFAULT '',
            payload longtext NOT NULL,
            score int(11) NOT NULL DEFAULT 0,
            threshold int(11) NOT NULL DEFAULT 0,
            ip_address varchar(45) NULL,
            user_agent text NULL,
            created_at datetime NOT NULL,
            reasons longtext NULL,
            PRIMARY KEY  (id),
            KEY source_created (source,created_at)
        ) {$charsetCollate};";

        if (! function_exists('dbDelta')) {
            require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        }

        $showErrors = $wpdb->hide_errors();
        dbDelta($sql);
        $wpdb->show_errors($showErrors);

        if (self::tableExists()) {
            update_option(self::DB_VERSION_OPTION, self::DB_VERSION);
        }
    }

    private static function tableExists(): bool
    {
        global $wpdb;

        $table = self::tableName();

        return $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($table))) === $table; // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- confirms dbDelta() created the plugin's own table.
    }

    public static function drop(): void
    {
        global $wpdb;

        $wpdb->query($wpdb->prepare('DROP TABLE IF EXISTS %i', self::tableName())); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange -- removes the plugin's own table.

        delete_option(self::DB_VERSION_OPTION);
    }
}

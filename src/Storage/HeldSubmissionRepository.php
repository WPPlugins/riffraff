<?php

declare(strict_types=1);

namespace RiffRaff\Storage;

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- the plugin's own table, read fresh on admin screens with nothing cached to invalidate.

/**
 * CRUD for the wp_riffraff_holds table.
 *
 * Every query goes through $wpdb's prepared helpers, with the table name passed
 * as an %i identifier.
 */
class HeldSubmissionRepository
{
    public function create(HeldSubmission $submission): ?int
    {
        global $wpdb;

        $payload = wp_json_encode($submission->payload());

        if (! is_string($payload)) {
            $payload = '{}';
        }

        $reasons = wp_json_encode($submission->reasons());

        if (! is_string($reasons)) {
            $reasons = '[]';
        }

        $inserted = $wpdb->insert(
            Schema::tableName(),
            [
                'source' => $submission->source(),
                'source_ref' => $submission->sourceRef(),
                'payload' => $payload,
                'score' => $submission->score(),
                'threshold' => $submission->threshold(),
                'ip_address' => $submission->ipAddress(),
                'user_agent' => $submission->userAgent(),
                'created_at' => $submission->createdAt(),
                'reasons' => $reasons,
            ],
            ['%s', '%s', '%s', '%d', '%d', '%s', '%s', '%s', '%s'],
        );

        if ($inserted === false) {
            return null;
        }

        return (int) $wpdb->insert_id;
    }

    public function find(int $id): ?HeldSubmission
    {
        global $wpdb;

        $row = $wpdb->get_row(
            $wpdb->prepare('SELECT * FROM %i WHERE id = %d LIMIT 1', Schema::tableName(), $id),
            ARRAY_A,
        );

        if (! is_array($row)) {
            return null;
        }

        return HeldSubmission::fromRow($row);
    }

    /**
     * @return array<int,HeldSubmission>
     */
    public function all(int $limit = 50, int $offset = 0): array
    {
        global $wpdb;

        $rows = $wpdb->get_results(
            $wpdb->prepare('SELECT * FROM %i ORDER BY created_at DESC, id DESC LIMIT %d OFFSET %d', Schema::tableName(), $limit, $offset),
            ARRAY_A,
        );

        if (! is_array($rows)) {
            return [];
        }

        return array_map([HeldSubmission::class, 'fromRow'], $rows);
    }

    public function count(): int
    {
        global $wpdb;

        return (int) $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM %i', Schema::tableName()));
    }

    public function delete(int $id): bool
    {
        global $wpdb;

        $affected = $wpdb->delete(Schema::tableName(), ['id' => $id], ['%d']);

        return $affected !== false && (int) $affected > 0;
    }

    public function deleteAll(): int
    {
        global $wpdb;

        $deleted = $wpdb->query($wpdb->prepare('DELETE FROM %i', Schema::tableName()));

        return is_numeric($deleted) ? (int) $deleted : 0;
    }
}

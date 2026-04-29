<?php

declare(strict_types=1);

namespace TrueTerpenes\SemanticSearch;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Activator {

    public static function run(): void {
        self::create_embeddings_table();
        update_option( 'tt_search_db_version', TT_SEARCH_VERSION );
    }

    private static function create_embeddings_table(): void {
        global $wpdb;

        $table   = $wpdb->prefix . 'tt_search_embeddings';
        $charset = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE {$table} (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            object_id BIGINT UNSIGNED NOT NULL,
            object_type VARCHAR(50) NOT NULL DEFAULT 'post',
            model VARCHAR(100) NOT NULL,
            embedding LONGTEXT NOT NULL,
            content_hash CHAR(64) NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uq_object (object_id, object_type),
            KEY idx_type (object_type)
        ) {$charset};";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta( $sql );
    }
}

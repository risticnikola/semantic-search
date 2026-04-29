<?php

declare(strict_types=1);

namespace TrueTerpenes\SemanticSearch\Repositories;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class SearchRepository {

    private \wpdb $db;

    public function __construct() {
        global $wpdb;
        $this->db = $wpdb;
    }

    /**
     * Fetches published posts by ID, preserving the ranked order from $ids.
     *
     * @param  int[]                            $ids
     * @return array<int, array<string, mixed>>
     */
    public function find_by_ids( array $ids ): array {
        if ( empty( $ids ) ) {
            return [];
        }

        $placeholders = implode( ', ', array_fill( 0, count( $ids ), '%d' ) );

        $rows = $this->db->get_results(
            $this->db->prepare(
                "SELECT ID, post_title, post_excerpt
                 FROM {$this->db->posts}
                 WHERE ID IN ({$placeholders})
                   AND post_type   = 'product'
                   AND post_status = 'publish'",
                ...$ids
            ),
            ARRAY_A
        );

        if ( ! $rows ) {
            return [];
        }

        $order = array_flip( $ids );
        usort( $rows, static fn( $a, $b ) => $order[ $a['ID'] ] <=> $order[ $b['ID'] ] );

        return array_map( static function ( array $row ): array {
            $id = (int) $row['ID'];

            return [
                'id'      => $id,
                'title'   => $row['post_title'],
                'url'     => get_permalink( $id ),
                'excerpt' => wp_trim_excerpt( $row['post_excerpt'] ?: '', $id ),
            ];
        }, $rows );
    }
}

<?php

declare(strict_types=1);

namespace TrueTerpenes\SemanticSearch\Repositories;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class EmbeddingRepository {

    private \wpdb $db;

    public function __construct() {
        global $wpdb;
        $this->db = $wpdb;
    }

    /**
     * @param float[] $embedding
     */
    public function store(
        int $object_id,
        string $object_type,
        array $embedding,
        string $model,
        string $content_hash
    ): void {
        $this->db->replace(
            $this->table(),
            [
                'object_id'    => $object_id,
                'object_type'  => $object_type,
                'embedding'    => wp_json_encode( $embedding ),
                'model'        => $model,
                'content_hash' => $content_hash,
                'updated_at'   => current_time( 'mysql' ),
            ],
            [ '%d', '%s', '%s', '%s', '%s', '%s' ]
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function find_all( string $object_type = 'post' ): array {
        return $this->db->get_results(
            $this->db->prepare(
                "SELECT object_id, object_type, embedding
                 FROM {$this->table()}
                 WHERE object_type = %s",
                $object_type
            ),
            ARRAY_A
        ) ?: [];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function find_by_object( int $object_id, string $object_type ): ?array {
        $row = $this->db->get_row(
            $this->db->prepare(
                "SELECT * FROM {$this->table()} WHERE object_id = %d AND object_type = %s",
                $object_id,
                $object_type
            ),
            ARRAY_A
        );

        return $row ?: null;
    }

    public function delete( int $object_id, string $object_type ): void {
        $this->db->delete(
            $this->table(),
            [ 'object_id' => $object_id, 'object_type' => $object_type ],
            [ '%d', '%s' ]
        );
    }

    private function table(): string {
        return $this->db->prefix . 'tt_search_embeddings';
    }
}

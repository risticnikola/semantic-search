<?php

declare(strict_types=1);

namespace TrueTerpenes\SemanticSearch\Services;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Two-level cache over WP Object Cache (Redis via Object Cache Pro when available).
 *
 * Level 1 — query results: keyed by md5(query|limit), TTL 1 h.
 * Level 2 — embeddings index: full dataset from DB, TTL 5 min.
 *
 * wp_cache_flush_group() requires WP 6.1+ and a cache backend that supports
 * group flushing. Object Cache Pro supports it; the default runtime cache does too.
 */
final class CacheService {

    private const GROUP         = 'tt_search';
    private const TTL_RESULTS   = HOUR_IN_SECONDS;
    private const TTL_EMB_INDEX = 5 * MINUTE_IN_SECONDS;

    // -------------------------------------------------------------------------
    // Query results
    // -------------------------------------------------------------------------

    public function get_results( string $cache_key ): ?array {
        $data = wp_cache_get( $cache_key, self::GROUP );

        return is_array( $data ) ? $data : null;
    }

    public function set_results( string $cache_key, array $results ): void {
        wp_cache_set( $cache_key, $results, self::GROUP, self::TTL_RESULTS );
    }

    public function flush_results(): void {
        wp_cache_flush_group( self::GROUP );
    }

    // -------------------------------------------------------------------------
    // Embeddings index (full DB dataset, cached to avoid per-request DB scan)
    // -------------------------------------------------------------------------

    public function get_embeddings_index( string $object_type ): ?array {
        $data = wp_cache_get( 'emb_idx_' . $object_type, self::GROUP );

        return is_array( $data ) ? $data : null;
    }

    public function set_embeddings_index( string $object_type, array $rows ): void {
        wp_cache_set( 'emb_idx_' . $object_type, $rows, self::GROUP, self::TTL_EMB_INDEX );
    }

    public function invalidate_embeddings_index( string $object_type ): void {
        wp_cache_delete( 'emb_idx_' . $object_type, self::GROUP );
    }

    // -------------------------------------------------------------------------
    // Key builder
    // -------------------------------------------------------------------------

    public function make_query_key( string $query, int $limit ): string {
        return md5( $query . '|' . $limit );
    }
}

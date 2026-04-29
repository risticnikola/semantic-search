<?php

declare(strict_types=1);

namespace TrueTerpenes\SemanticSearch\Services;

use TrueTerpenes\SemanticSearch\Repositories\EmbeddingRepository;
use TrueTerpenes\SemanticSearch\Repositories\SearchRepository;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class SearchService {

    public function __construct(
        private readonly SearchRepository    $post_repository,
        private readonly EmbeddingRepository $embedding_repository,
        private readonly EmbeddingService    $embedding_service,
        private readonly SimilarityService   $similarity_service,
        private readonly CacheService        $cache
    ) {}

    /**
     * @return array<int, array<string, mixed>>
     * @throws \RuntimeException when the embedding API call fails.
     */
    public function search( string $query, int $limit ): array {
        $cache_key = $this->cache->make_query_key( $query, $limit );
        $cached    = $this->cache->get_results( $cache_key );

        if ( $cached !== null ) {
            return $cached;
        }

        $query_vector = $this->embedding_service->get_embedding( $query );

        $stored = $this->cache->get_embeddings_index( 'product' );
        if ( $stored === null ) {
            $stored = $this->embedding_repository->find_all( 'product' );
            $this->cache->set_embeddings_index( 'product', $stored );
        }

        if ( empty( $stored ) ) {
            return [];
        }

        $ranked = $this->similarity_service->rank( $query_vector, $stored, $limit );

        if ( empty( $ranked ) ) {
            return [];
        }

        $object_ids   = array_column( $ranked, 'object_id' );
        $posts        = $this->post_repository->find_by_ids( $object_ids );
        $scores_by_id = array_column( $ranked, 'score', 'object_id' );

        $results = array_map(
            static fn( array $post ) => array_merge(
                $post,
                [ 'score' => round( (float) ( $scores_by_id[ $post['id'] ] ?? 0.0 ), 6 ) ]
            ),
            $posts
        );

        $this->cache->set_results( $cache_key, $results );

        return $results;
    }
}

<?php

declare(strict_types=1);

namespace TrueTerpenes\SemanticSearch\Services;

use TrueTerpenes\SemanticSearch\Repositories\EmbeddingRepository;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class ProductIndexer {

    private const MODEL = 'text-embedding-3-small';

    public function __construct(
        private readonly EmbeddingRepository $embedding_repository,
        private readonly EmbeddingService    $embedding_service,
        private readonly CacheService        $cache
    ) {}

    /**
     * Index every published product. Skips products whose content hasn't changed.
     *
     * @throws \RuntimeException if the embedding API call fails.
     */
    public function index_all( string $post_type = 'product' ): int {
        $ids = get_posts( [
            'post_type'      => $post_type,
            'post_status'    => 'publish',
            'posts_per_page' => -1,
            'fields'         => 'ids',
        ] );

        $indexed = 0;

        foreach ( $ids as $id ) {
            if ( $this->index_single( (int) $id, $post_type ) ) {
                $indexed++;
            }
        }

        if ( $indexed > 0 ) {
            $this->cache->flush_results();
            $this->cache->invalidate_embeddings_index( $post_type );
        }

        return $indexed;
    }

    /**
     * Index a single post. Returns true if a new embedding was stored, false if skipped.
     *
     * @throws \RuntimeException if the embedding API call fails.
     */
    public function index_single( int $post_id, string $post_type = 'product' ): bool {
        $post = get_post( $post_id );

        if ( ! $post || $post->post_status !== 'publish' ) {
            return false;
        }

        $text = $this->build_index_text( $post );

        if ( $text === '' ) {
            return false;
        }

        $hash     = hash( 'sha256', $text );
        $existing = $this->embedding_repository->find_by_object( $post_id, $post_type );

        if ( $existing && $existing['content_hash'] === $hash ) {
            return false;
        }

        $embedding = $this->embedding_service->get_embedding( $text );

        $this->embedding_repository->store(
            $post_id,
            $post_type,
            $embedding,
            self::MODEL,
            $hash
        );

        return true;
    }

    private function build_index_text( \WP_Post $post ): string {
        $parts = array_filter( [
            $post->post_title,
            $post->post_excerpt,
            wp_strip_all_tags( $post->post_content ),
        ] );

        return trim( implode( "\n", $parts ) );
    }
}

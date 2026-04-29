<?php

declare(strict_types=1);

namespace TrueTerpenes\SemanticSearch;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Plugin {

    public function boot(): void {
        $this->maybe_upgrade_schema();

        $cache             = new Services\CacheService();
        $embedding_service = new Services\EmbeddingService();
        $emb_repository    = new Repositories\EmbeddingRepository();
        $indexer           = new Services\ProductIndexer( $emb_repository, $embedding_service, $cache );

        ( new Listeners\PostChangeListener( $cache ) )->register();
        ( new Frontend\SearchWidget() )->register();
        ( new Admin\IndexerPage( $indexer ) )->register();

        add_action( 'rest_api_init', function () use ( $cache, $emb_repository, $embedding_service ): void {
            $this->register_rest_routes( $cache, $emb_repository, $embedding_service );
        } );
    }

    private function register_rest_routes(
        Services\CacheService        $cache,
        Repositories\EmbeddingRepository $emb_repository,
        Services\EmbeddingService    $embedding_service
    ): void {
        $search_service = new Services\SearchService(
            new Repositories\SearchRepository(),
            $emb_repository,
            $embedding_service,
            new Services\SimilarityService(),
            $cache
        );

        ( new Controllers\SearchController( $search_service ) )->register_routes();
    }

    private function maybe_upgrade_schema(): void {
        if ( get_option( 'tt_search_db_version' ) !== TT_SEARCH_VERSION ) {
            Activator::run();
        }
    }
}

<?php

declare(strict_types=1);

namespace TrueTerpenes\SemanticSearch\Listeners;

use TrueTerpenes\SemanticSearch\Services\CacheService;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class PostChangeListener {

    public function __construct( private readonly CacheService $cache ) {}

    public function register(): void {
        add_action( 'save_post_product', [ $this, 'on_product_change' ] );
        add_action( 'delete_post',       [ $this, 'on_product_change' ] );
        add_action( 'woocommerce_product_set_stock_status', [ $this, 'on_product_change' ] );
    }

    public function on_product_change(): void {
        $this->cache->flush_results();
        $this->cache->invalidate_embeddings_index( 'product' );
    }
}

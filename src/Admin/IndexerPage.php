<?php

declare(strict_types=1);

namespace TrueTerpenes\SemanticSearch\Admin;

use TrueTerpenes\SemanticSearch\Services\ProductIndexer;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class IndexerPage {

    public function __construct( private readonly ProductIndexer $indexer ) {}

    public function register(): void {
        add_action( 'admin_menu',     [ $this, 'add_menu' ] );
        add_action( 'wp_ajax_tt_search_index', [ $this, 'handle_index' ] );
    }

    public function add_menu(): void {
        add_management_page(
            'Semantic Search Indexer',
            'Semantic Search',
            'manage_options',
            'tt-semantic-search',
            [ $this, 'render' ]
        );
    }

    public function handle_index(): void {
        check_ajax_referer( 'tt_search_index' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( 'Unauthorized', 403 );
        }

        set_time_limit( 300 );

        try {
            $count = $this->indexer->index_all( 'product' );
            wp_send_json_success( [ 'indexed' => $count ] );
        } catch ( \RuntimeException $e ) {
            wp_send_json_error( $e->getMessage() );
        }
    }

    public function render(): void {
        global $wpdb;

        $total_products = (int) $wpdb->get_var(
            "SELECT COUNT(*) FROM {$wpdb->posts}
             WHERE post_type = 'product' AND post_status = 'publish'"
        );

        $total_indexed = (int) $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*) FROM {$wpdb->prefix}tt_search_embeddings WHERE object_type = %s",
                'product'
            )
        );

        $nonce = wp_create_nonce( 'tt_search_index' );
        ?>
        <div class="wrap">
            <h1>Semantic Search — Product Indexer</h1>

            <table class="widefat fixed striped" style="max-width:400px;margin:1rem 0">
                <tr>
                    <td>Published products</td>
                    <td><strong><?php echo esc_html( $total_products ); ?></strong></td>
                </tr>
                <tr>
                    <td>Indexed (have embeddings)</td>
                    <td><strong><?php echo esc_html( $total_indexed ); ?></strong></td>
                </tr>
                <tr>
                    <td>Pending</td>
                    <td><strong><?php echo esc_html( max( 0, $total_products - $total_indexed ) ); ?></strong></td>
                </tr>
            </table>

            <p>
                Clicking <em>Index All Products</em> will call the OpenAI Embeddings API once per
                product whose content has changed since the last run. Already-indexed products are
                skipped automatically.
            </p>

            <button id="tt-index-btn" class="button button-primary">Index All Products</button>
            <span id="tt-index-status" style="margin-left:1rem;line-height:28px;"></span>
        </div>

        <script>
        ( function () {
            const btn    = document.getElementById( 'tt-index-btn' );
            const status = document.getElementById( 'tt-index-status' );

            btn.addEventListener( 'click', function () {
                btn.disabled    = true;
                btn.textContent = 'Indexing…';
                status.textContent = '';

                fetch( ajaxurl, {
                    method:  'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body:    new URLSearchParams( {
                        action:      'tt_search_index',
                        _ajax_nonce: '<?php echo esc_js( $nonce ); ?>',
                    } ),
                } )
                .then( r => r.json() )
                .then( data => {
                    if ( data.success ) {
                        const n = data.data.indexed;
                        status.textContent = n > 0
                            ? `Done — ${ n } product${ n !== 1 ? 's' : '' } newly indexed.`
                            : 'Done — all products were already up to date.';
                        location.reload();
                    } else {
                        status.textContent = 'Error: ' + ( data.data || 'Unknown error' );
                        btn.disabled    = false;
                        btn.textContent = 'Index All Products';
                    }
                } )
                .catch( () => {
                    status.textContent = 'Request failed — check error log.';
                    btn.disabled    = false;
                    btn.textContent = 'Index All Products';
                } );
            } );
        } )();
        </script>
        <?php
    }
}

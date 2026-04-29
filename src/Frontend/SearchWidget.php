<?php

declare(strict_types=1);

namespace TrueTerpenes\SemanticSearch\Frontend;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Registers the [tt_semantic_search] shortcode and enqueues front-end assets.
 *
 * Usage: [tt_semantic_search limit="10" placeholder="Search products..."]
 */
final class SearchWidget {

    public function register(): void {
        add_action( 'wp_enqueue_scripts', [ $this, 'register_assets' ] );
        add_shortcode( 'tt_semantic_search', [ $this, 'render' ] );
    }

    public function register_assets(): void {
        wp_register_style(
            'tt-search',
            TT_SEARCH_URL . 'assets/css/search.css',
            [],
            TT_SEARCH_VERSION
        );

        wp_register_script(
            'tt-search',
            TT_SEARCH_URL . 'assets/js/search.js',
            [],
            TT_SEARCH_VERSION,
            [ 'strategy' => 'defer' ]
        );

        wp_localize_script( 'tt-search', 'ttSearch', [
            'endpoint' => rest_url( 'ai-search/v1/query' ),
            'i18n'     => [
                'no_results' => __( 'No products found. Try different keywords.', 'tt-semantic-search' ),
                'error'      => __( 'Search unavailable. Please try again.', 'tt-semantic-search' ),
                'searching'  => __( 'Searching…', 'tt-semantic-search' ),
            ],
        ] );
    }

    /**
     * @param array<string, string> $atts
     */
    public function render( array|string $atts ): string {
        $atts = shortcode_atts(
            [
                'limit'       => '10',
                'placeholder' => __( 'Search products…', 'tt-semantic-search' ),
            ],
            $atts,
            'tt_semantic_search'
        );

        wp_enqueue_style( 'tt-search' );
        wp_enqueue_script( 'tt-search' );

        $limit       = absint( $atts['limit'] );
        $placeholder = esc_attr( $atts['placeholder'] );

        ob_start();
        ?>
        <div class="tt-search" data-limit="<?php echo $limit; ?>">
            <form class="tt-search__form" role="search" novalidate>
                <label class="tt-search__label" for="tt-search-input">
                    <?php esc_html_e( 'Semantic product search', 'tt-semantic-search' ); ?>
                </label>
                <div class="tt-search__input-row">
                    <input
                        id="tt-search-input"
                        class="tt-search__input"
                        type="search"
                        name="q"
                        placeholder="<?php echo $placeholder; ?>"
                        minlength="1"
                        maxlength="500"
                        autocomplete="off"
                        required
                    />
                    <button class="tt-search__button" type="submit">
                        <?php esc_html_e( 'Search', 'tt-semantic-search' ); ?>
                    </button>
                </div>
            </form>
            <p class="tt-search__status" aria-live="polite" hidden></p>
            <ul class="tt-search__results" role="list" hidden></ul>
        </div>
        <?php
        return (string) ob_get_clean();
    }
}

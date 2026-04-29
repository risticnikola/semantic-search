<?php
/**
 * Plugin Name:       Semantic Search
 * Plugin URI:        https://example.com
 * Description:       High-performance AI-powered semantic search for WooCommerce products.
 * Version:           0.1.0
 * Requires at least: 6.4
 * Requires PHP:      8.1
 * Author:            Nikola Ristic
 * License:           GPL-2.0-or-later
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'TT_SEARCH_VERSION',  '0.1.0' );
define( 'TT_SEARCH_DIR',      plugin_dir_path( __FILE__ ) );
define( 'TT_SEARCH_URL',      plugin_dir_url( __FILE__ ) );
define( 'TT_SEARCH_BASENAME', plugin_basename( __FILE__ ) );

require_once TT_SEARCH_DIR . 'includes/class-autoloader.php';
require_once TT_SEARCH_DIR . 'includes/class-activator.php';
require_once TT_SEARCH_DIR . 'includes/class-plugin.php';

TrueTerpenes\SemanticSearch\Autoloader::register();

register_activation_hook( __FILE__, [ TrueTerpenes\SemanticSearch\Activator::class, 'run' ] );

add_action( 'plugins_loaded', static function (): void {
    ( new TrueTerpenes\SemanticSearch\Plugin() )->boot();
} );

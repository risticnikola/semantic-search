<?php

declare(strict_types=1);

namespace TrueTerpenes\SemanticSearch;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Autoloader {

    private const NAMESPACE_PREFIX = 'TrueTerpenes\\SemanticSearch\\';
    private const SRC_DIR          = TT_SEARCH_DIR . 'src/';

    public static function register(): void {
        spl_autoload_register( [ self::class, 'load' ] );
    }

    public static function load( string $class ): void {
        if ( ! str_starts_with( $class, self::NAMESPACE_PREFIX ) ) {
            return;
        }

        $relative = substr( $class, strlen( self::NAMESPACE_PREFIX ) );
        $file     = self::SRC_DIR . str_replace( '\\', DIRECTORY_SEPARATOR, $relative ) . '.php';

        if ( is_file( $file ) ) {
            require_once $file;
        }
    }
}

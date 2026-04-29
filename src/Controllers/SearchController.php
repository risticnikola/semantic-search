<?php

declare(strict_types=1);

namespace TrueTerpenes\SemanticSearch\Controllers;

use TrueTerpenes\SemanticSearch\Services\SearchService;
use WP_REST_Request;
use WP_REST_Response;
use WP_Error;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class SearchController {

    private const NAMESPACE = 'ai-search/v1';
    private const ROUTE     = '/query';

    public function __construct( private readonly SearchService $search_service ) {}

    public function register_routes(): void {
        register_rest_route(
            self::NAMESPACE,
            self::ROUTE,
            [
                'methods'             => \WP_REST_Server::READABLE,
                'callback'            => [ $this, 'handle_query' ],
                'permission_callback' => '__return_true',
                'args'                => $this->get_route_args(),
            ]
        );
    }

    public function handle_query( WP_REST_Request $request ): WP_REST_Response|WP_Error {
        $query = sanitize_text_field( (string) $request->get_param( 'q' ) );
        $limit = (int) $request->get_param( 'limit' );

        try {
            $results = $this->search_service->search( $query, $limit );
        } catch ( \RuntimeException $e ) {
            return new WP_Error(
                'tt_search_embedding_error',
                $e->getMessage(),
                [ 'status' => 502 ]
            );
        }

        return rest_ensure_response( [
            'query'   => $query,
            'results' => $results,
            'total'   => count( $results ),
        ] );
    }

    private function get_route_args(): array {
        return [
            'q' => [
                'required'          => true,
                'type'              => 'string',
                'minLength'         => 1,
                'maxLength'         => 500,
                'sanitize_callback' => 'sanitize_text_field',
                'validate_callback' => static function ( $value ): bool {
                    return is_string( $value ) && trim( $value ) !== '';
                },
            ],
            'limit' => [
                'required'          => false,
                'type'              => 'integer',
                'default'           => 10,
                'minimum'           => 1,
                'maximum'           => 50,
                'sanitize_callback' => 'absint',
            ],
        ];
    }
}

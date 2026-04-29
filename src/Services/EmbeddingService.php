<?php

declare(strict_types=1);

namespace TrueTerpenes\SemanticSearch\Services;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Generates text embeddings via OpenAI (text-embedding-3-small).
 *
 * DeepSeek does not expose an embeddings endpoint — embeddings require a
 * dedicated vector model. The DeepSeek key is reserved for future chat/rerank steps.
 *
 * API key priority: TT_SEARCH_OPENAI_API_KEY constant → wp_options fallback.
 */
final class EmbeddingService {

    private const MODEL    = 'text-embedding-3-small';
    private const ENDPOINT = 'https://api.openai.com/v1/embeddings';
    private const TTL      = DAY_IN_SECONDS;

    private string $api_key;

    public function __construct() {
        $this->api_key = $this->resolve_api_key();
    }

    /**
     * @return float[]
     * @throws \RuntimeException on API failure or missing key.
     */
    public function get_embedding( string $text ): array {
        if ( $this->api_key === '' ) {
            throw new \RuntimeException( 'OpenAI API key is not configured (TT_SEARCH_OPENAI_API_KEY).' );
        }

        $cache_key = 'tt_emb_' . hash( 'sha256', $text );
        $cached    = get_transient( $cache_key );

        if ( is_array( $cached ) ) {
            return $cached;
        }

        $response = wp_remote_post( self::ENDPOINT, [
            'headers' => [
                'Authorization' => 'Bearer ' . $this->api_key,
                'Content-Type'  => 'application/json',
            ],
            'body'    => wp_json_encode( [
                'model' => self::MODEL,
                'input' => $text,
            ] ),
            'timeout' => 15,
        ] );

        if ( is_wp_error( $response ) ) {
            throw new \RuntimeException( 'OpenAI request failed: ' . $response->get_error_message() );
        }

        $code = wp_remote_retrieve_response_code( $response );
        $body = json_decode( wp_remote_retrieve_body( $response ), true );

        if ( $code !== 200 || ! isset( $body['data'][0]['embedding'] ) ) {
            $message = $body['error']['message'] ?? 'Unknown API error';
            throw new \RuntimeException( "OpenAI API error ({$code}): {$message}" );
        }

        $embedding = $body['data'][0]['embedding'];

        set_transient( $cache_key, $embedding, self::TTL );

        return $embedding;
    }

    private function resolve_api_key(): string {
        if ( defined( 'TT_SEARCH_OPENAI_API_KEY' ) && TT_SEARCH_OPENAI_API_KEY !== '' ) {
            return TT_SEARCH_OPENAI_API_KEY;
        }

        return (string) get_option( 'tt_search_openai_api_key', '' );
    }
}

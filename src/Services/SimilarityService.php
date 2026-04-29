<?php

declare(strict_types=1);

namespace TrueTerpenes\SemanticSearch\Services;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class SimilarityService {

    /**
     * Ranks stored embedding rows against a query vector and returns the top $limit.
     *
     * @param float[]                         $query_vector
     * @param array<int, array<string, mixed>> $stored_rows  Rows from EmbeddingRepository::find_all()
     * @return array<int, array{object_id: int, object_type: string, score: float}>
     */
    public function rank( array $query_vector, array $stored_rows, int $limit ): array {
        $scored = [];

        foreach ( $stored_rows as $row ) {
            $vector = json_decode( (string) $row['embedding'], true );

            if ( ! is_array( $vector ) || count( $vector ) !== count( $query_vector ) ) {
                continue;
            }

            $scored[] = [
                'object_id'   => (int) $row['object_id'],
                'object_type' => (string) $row['object_type'],
                'score'       => $this->cosine_similarity( $query_vector, $vector ),
            ];
        }

        usort( $scored, static fn( $a, $b ) => $b['score'] <=> $a['score'] );

        return array_slice( $scored, 0, $limit );
    }

    /**
     * @param float[] $a
     * @param float[] $b
     */
    private function cosine_similarity( array $a, array $b ): float {
        $dot   = 0.0;
        $mag_a = 0.0;
        $mag_b = 0.0;
        $n     = count( $a );

        for ( $i = 0; $i < $n; $i++ ) {
            $dot   += $a[ $i ] * $b[ $i ];
            $mag_a += $a[ $i ] ** 2;
            $mag_b += $b[ $i ] ** 2;
        }

        $denominator = sqrt( $mag_a ) * sqrt( $mag_b );

        return $denominator > 0.0 ? $dot / $denominator : 0.0;
    }
}

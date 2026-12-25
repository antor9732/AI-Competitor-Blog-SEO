<?php
/**
 * Keyword Service (Deterministic + AI Estimation)
 *
 * @package AI_Competitor_Blog_SEO
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ACBS_Keyword_Service {

	/**
	 * Calculate deterministic keyword placement and metrics.
	 *
	 * @param string $content HTML or markdown content
	 * @param string $primary_keyword
	 * @param string $title
	 * @return array<string, mixed>
	 */
	public static function analyze_deterministic( string $content, string $primary_keyword, string $title = '' ): array {
		$clean_text  = wp_strip_all_tags( self::lower( $content ) );
		$clean_kw    = trim( self::lower( $primary_keyword ) );
		$clean_title = self::lower( $title );
		$word_count  = self::count_words( $clean_text );

		if ( empty( $clean_kw ) ) {
			return array(
				'occurrences'       => 0,
				'word_count'        => $word_count,
				'density_percent'   => 0.0,
				'in_title'          => false,
				'in_first_paragraph'=> false,
				'heading_uses'      => 0,
			);
		}

		$occurrences = substr_count( $clean_text, $clean_kw );
		$density     = $word_count > 0 ? round( ( $occurrences / $word_count ) * 100, 2 ) : 0.0;

		$in_title = str_contains( $clean_title, $clean_kw );

		// Check first paragraph (first 300 chars of text).
		$first_p            = mb_substr( $clean_text, 0, 300 );
		$in_first_paragraph = str_contains( $first_p, $clean_kw );

		// Check heading uses.
		preg_match_all( '/<h[1-6][^>]*>(.*?)<\/h[1-6]>/i', $content, $matches );
		$heading_uses = 0;
		if ( ! empty( $matches[1] ) ) {
			foreach ( $matches[1] as $heading_text ) {
				if ( str_contains( self::lower( $heading_text ), $clean_kw ) ) {
					$heading_uses++;
				}
			}
		}

		return array(
			'occurrences'        => $occurrences,
			'word_count'         => $word_count,
			'density_percent'    => $density,
			'in_title'           => $in_title,
			'in_first_paragraph' => $in_first_paragraph,
			'heading_uses'       => $heading_uses,
		);
	}

	/**
	 * Lowercase that still works when the mbstring extension is missing.
	 */
	public static function lower( string $text ): string {
		return function_exists( 'mb_strtolower' ) ? mb_strtolower( $text ) : strtolower( $text );
	}

	/**
	 * Unicode-aware word count (works for Bangla and other scripts).
	 */
	public static function count_words( string $text ): int {
		return (int) preg_match_all( "/[\\p{L}\\p{N}][\\p{L}\\p{M}\\p{N}'’\\x{200C}\\x{200D}-]*/u", $text );
	}

	/**
	 * Get AI-assisted keyword intent, demand, difficulty estimates.
	 *
	 * @param string $keyword
	 * @return array<string, mixed>
	 */
	public static function get_ai_estimates( string $keyword ): array {
		$req = array(
			'task'  => 'keyword_analysis',
			'topic'  => $keyword,
			'prompt' => 'Estimate SEO metrics for the keyword "' . $keyword . '". Return JSON: {"search_intent":"","demand_estimate":0,"difficulty":0,"opportunity_score":0,"related_keywords":[""]} with scores from 0 to 100.',
		);

		$res = ACBS_AI_Service::generate_structured( $req, 'keyword_analysis' );

		return array(
			'primary_keyword'   => $keyword,
			'search_intent'     => $res['data']['search_intent'] ?? 'Informational',
			'demand_estimate'   => intval( $res['data']['demand_estimate'] ?? 75 ),
			'difficulty'        => intval( $res['data']['difficulty'] ?? 40 ),
			'opportunity_score' => intval( $res['data']['opportunity_score'] ?? 70 ),
			'related_keywords'  => $res['data']['related_keywords'] ?? array(),
		);
	}
}


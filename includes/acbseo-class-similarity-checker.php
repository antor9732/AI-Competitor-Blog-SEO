<?php
/**
 * Content Similarity Checker (Jaccard N-Gram Audit)
 *
 * @package AI_Competitor_Blog_SEO
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Reads and writes the plugin's own custom tables, which have no core API and must return live data.

class ACBS_Similarity_Checker {

	/**
	 * Run Jaccard N-Gram similarity check between content draft and cached competitor content.
	 *
	 * @param string $content
	 * @param int $post_id
	 * @param int $n Gram size (default 3)
	 * @return array<string, mixed>
	 */
	public static function check_similarity( string $content, int $post_id = 0, int $n = 3 ): array {
		global $wpdb;

		$draft_ngrams = self::generate_ngrams( $content, $n );
		if ( empty( $draft_ngrams ) ) {
			return array(
				'similarity_score' => 0.0,
				'highest_match'    => null,
				'matching_blocks'  => array(),
			);
		}

		$tbl_content = $wpdb->prefix . 'acbseo_competitor_content';
		$tbl_comp    = $wpdb->prefix . 'acbseo_competitors';

		// Fetch cached competitor content records.
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT c.id as content_id, c.competitor_id, c.url, c.title, c.content, comp.domain, comp.name 
			 FROM %i c 
			 JOIN %i comp ON c.competitor_id = comp.id 
			 WHERE c.content != '' AND comp.status != 'removed'
			 ORDER BY c.id DESC
			 LIMIT 300",
				$tbl_content,
				$tbl_comp
			),
			ARRAY_A
		);

		$max_score       = 0.0;
		$highest_match   = null;
		$matching_blocks = array();

		foreach ( $rows as $row ) {
			$comp_ngrams = self::generate_ngrams( (string) $row['content'], $n );
			if ( empty( $comp_ngrams ) ) {
				continue;
			}

			$intersection = count( array_intersect_key( $draft_ngrams, $comp_ngrams ) );
			$union        = count( $draft_ngrams + $comp_ngrams );

			$jaccard_score = $union > 0 ? round( ( $intersection / $union ) * 100, 2 ) : 0.0;

			if ( $jaccard_score > $max_score ) {
				$max_score     = $jaccard_score;
				$highest_match = array(
					'competitor_id' => intval( $row['competitor_id'] ),
					'domain'        => $row['domain'],
					'name'          => $row['name'],
					'url'           => $row['url'],
					'title'         => $row['title'],
					'score'         => $jaccard_score,
				);
			}

			if ( $jaccard_score > 5.0 ) {
				$matching_blocks[] = array(
					'domain' => $row['domain'],
					'url'    => $row['url'],
					'score'  => $jaccard_score,
					'snippet'=> mb_substr( wp_strip_all_tags( (string) $row['content'] ), 0, 200 ) . '...',
				);
			}
		}

		$result = array(
			'post_id'          => $post_id,
			'similarity_score' => $max_score,
			'highest_match'    => $highest_match,
			'matching_blocks'  => $matching_blocks,
			'checked_at'       => current_time( 'mysql' ),
		);

		if ( $post_id > 0 && $highest_match ) {
			$tbl_sim = $wpdb->prefix . 'acbseo_similarity_results';
			$wpdb->insert(
				$tbl_sim,
				array(
					'post_id'          => $post_id,
					'competitor_id'    => $highest_match['competitor_id'],
					'similarity_score' => $max_score,
					'matching_blocks'  => wp_json_encode( $matching_blocks ),
					'created_at'       => current_time( 'mysql' ),
				),
				array( '%d', '%d', '%f', '%s', '%s' )
			);
		}

		return $result;
	}

	/**
	 * Run job check for background queue.
	 *
	 * @param int $job_id
	 * @param array<string, mixed> $payload
	 * @return array<string, mixed>
	 */
	public static function run_job_check( int $job_id, array $payload ): array {
		$content = (string) ( $payload['content'] ?? '' );
		$post_id = intval( $payload['post_id'] ?? 0 );

		ACBS_Job_Manager::update_job( $job_id, array( 'progress' => 50 ) );

		$res = self::check_similarity( $content, $post_id );

		ACBS_Job_Manager::update_job( $job_id, array( 'progress' => 100 ) );

		return $res;
	}

	/**
	 * Generate N-Grams map from string content.
	 *
	 * @param string $text
	 * @param int $n
	 * @return array<string, bool>
	 */
	private static function generate_ngrams( string $text, int $n = 3 ): array {
		$clean  = ACBS_Keyword_Service::lower( (string) preg_replace( '/[^\p{L}\p{M}\p{N}\s]/u', '', wp_strip_all_tags( $text ) ) );
		$words  = preg_split( '/\s+/u', trim( $clean ), -1, PREG_SPLIT_NO_EMPTY );

		if ( ! is_array( $words ) || count( $words ) < $n ) {
			return array();
		}

		$ngrams = array();
		$count  = count( $words );

		for ( $i = 0; $i <= $count - $n; $i++ ) {
			$gram            = implode( ' ', array_slice( $words, $i, $n ) );
			$ngrams[ $gram ] = true;
		}

		return $ngrams;
	}
}


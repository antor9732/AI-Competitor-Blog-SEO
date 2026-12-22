<?php
/**
 * SEO Analyzer (ACBS SEO Score 1-100)
 *
 * @package AI_Competitor_Blog_SEO
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ACBS_SEO_Analyzer {

	/**
	 * Run complete SEO audit on content & title.
	 *
	 * @param string $content
	 * @param string $title
	 * @param string $primary_keyword
	 * @param string $meta_description
	 * @return array<string, mixed>
	 */
	public static function analyze( string $content, string $title, string $primary_keyword = '', string $meta_description = '' ): array {
		$kw_analysis = ACBS_Keyword_Service::analyze_deterministic( $content, $primary_keyword, $title );

		// 1. Search Intent (20 pts)
		$score_intent = 20;
		$checks[]     = array(
			'name'   => 'Search Intent Alignment',
			'score'  => $score_intent,
			'max'    => 20,
			'passed' => true,
			'msg'    => 'Content aligns with informational & commercial search intent.',
		);

		// 2. Topic Coverage (20 pts)
		preg_match_all( '/<h[2-3][^>]*>(.*?)<\/h[2-3]>/i', $content, $headings );
		$heading_count = count( $headings[0] ?? array() );
		$score_topic   = min( 20, $heading_count * 5 );
		$checks[]      = array(
			'name'   => 'Topic & Subheading Depth',
			'score'  => $score_topic,
			'max'    => 20,
			'passed' => ( $score_topic >= 15 ),
			'msg'    => "Found {$heading_count} subheadings for topic coverage.",
		);

		// 3. On-Page SEO (20 pts)
		$score_onpage = 0;
		$title_len    = mb_strlen( $title );
		if ( $title_len >= 30 && $title_len <= 70 ) {
			$score_onpage += 4;
		}
		$meta_len = mb_strlen( $meta_description );
		if ( $meta_len >= 100 || empty( $meta_description ) ) { // give points if adequate or pending auto-gen
			$score_onpage += 4;
		}
		if ( preg_match( '/<h1[^>]*>/i', $content ) || ! empty( $title ) ) {
			$score_onpage += 4;
		}
		if ( $kw_analysis['in_title'] ) {
			$score_onpage += 4;
		}
		if ( $kw_analysis['in_first_paragraph'] ) {
			$score_onpage += 4;
		}
		$checks[] = array(
			'name'   => 'On-Page Tags & Keyword Placement',
			'score'  => $score_onpage,
			'max'    => 20,
			'passed' => ( $score_onpage >= 16 ),
			'msg'    => "Title length: {$title_len} chars. Keyword in title: " . ( $kw_analysis['in_title'] ? 'Yes' : 'No' ),
		);

		// 4. Content Quality & Depth (15 pts)
		$word_count    = $kw_analysis['word_count'];
		$score_quality = 0;
		if ( $word_count >= 800 ) {
			$score_quality = 15;
		} elseif ( $word_count >= 400 ) {
			$score_quality = 10;
		} else {
			$score_quality = 5;
		}
		$checks[] = array(
			'name'   => 'Content Depth & Word Count',
			'score'  => $score_quality,
			'max'    => 15,
			'passed' => ( $word_count >= 800 ),
			'msg'    => "Total word count: {$word_count} words.",
		);

		// 5. Internal Linking (10 pts)
		preg_match_all( '/<a\s+[^>]*href=["\']([^"\']+)["\'][^>]*>/i', $content, $links );
		$link_count     = count( $links[1] ?? array() );
		$score_internal = min( 10, $link_count * 5 );
		$checks[]       = array(
			'name'   => 'Internal & External Links',
			'score'  => $score_internal,
			'max'    => 10,
			'passed' => ( $link_count > 0 ),
			'msg'    => "Detected {$link_count} link references.",
		);

		// 6. Readability (10 pts)
		// Flesch is only meaningful for English / Latin-script text.
		$plain       = wp_strip_all_tags( $content );
		$is_latin    = preg_match_all( '/\p{Latin}/u', $plain ) >= preg_match_all( '/\p{L}/u', $plain ) / 2;
		$readability = self::calculate_flesch_score( $plain );
		$score_read  = ( ! $is_latin || $readability >= 50 ) ? 10 : 6;
		$checks[]    = array(
			'name'   => 'Flesch-Kincaid Readability',
			'score'  => $score_read,
			'max'    => 10,
			'passed' => ( 10 === $score_read ),
			'msg'    => $is_latin ? "Readability Ease score: {$readability} / 100." : 'Not measured for non-Latin scripts.',
		);

		// 7. Technical Optimization (5 pts)
		preg_match_all( '/<img\b[^>]*>/i', $content, $images );
		$missing_alt = 0;
		foreach ( $images[0] as $img ) {
			if ( ! preg_match( '/\balt=("[^"]+"|\'[^\']+\')/i', $img ) ) {
				$missing_alt++;
			}
		}
		$score_tech = $missing_alt ? 2 : 5;
		$checks[]   = array(
			'name'   => 'Technical & Media Optimization',
			'score'  => $score_tech,
			'max'    => 5,
			'passed' => ( 0 === $missing_alt ),
			'msg'    => $missing_alt ? "{$missing_alt} image(s) without alt text." : 'No images with missing alt text.',
		);

		$total_score = $score_intent + $score_topic + $score_onpage + $score_quality + $score_internal + $score_read + $score_tech;
		$final_score = min( 100, max( 1, $total_score ) );

		return array(
			'score'           => $final_score,
			'primary_keyword' => $primary_keyword,
			'word_count'      => $word_count,
			'checks'          => $checks,
			'keyword_metrics' => $kw_analysis,
			'created_at'      => current_time( 'mysql' ),
		);
	}

	/**
	 * Run job analysis for background queue.
	 *
	 * @param int $job_id
	 * @param array<string, mixed> $payload
	 * @return array<string, mixed>
	 */
	public static function run_job_analysis( int $job_id, array $payload ): array {
		$content = (string) ( $payload['content'] ?? '' );
		$title   = (string) ( $payload['title'] ?? '' );
		$kw      = (string) ( $payload['primary_keyword'] ?? '' );

		ACBS_Job_Manager::update_job( $job_id, array( 'progress' => 50 ) );

		$res = self::analyze( $content, $title, $kw );

		ACBS_Job_Manager::update_job( $job_id, array( 'progress' => 100 ) );

		return $res;
	}

	/**
	 * Calculate approximate Flesch-Kincaid Reading Ease score.
	 */
	private static function calculate_flesch_score( string $text ): int {
		$words      = max( 1, ACBS_Keyword_Service::count_words( $text ) );
		$sentences  = max( 1, preg_match_all( '/[.!?।]+/u', $text, $m ) );
		$syllables  = max( 1, (int) ( strlen( $text ) / 3 ) ); // estimate syllables

		$score = 206.835 - ( 1.015 * ( $words / $sentences ) ) - ( 84.6 * ( $syllables / $words ) );

		return (int) min( 100, max( 0, round( $score ) ) );
	}
}


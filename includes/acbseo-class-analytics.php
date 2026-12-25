<?php
/**
 * Analytics Engine for Dashboard Metrics
 *
 * @package AI_Competitor_Blog_SEO
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Reads and writes the plugin's own custom tables, which have no core API and must return live data.

class ACBS_Analytics {

	/**
	 * Get summary metrics for admin dashboard.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_dashboard_metrics(): array {
		global $wpdb;

		$tbl_logs = $wpdb->prefix . 'acbseo_api_logs';
		$tbl_comp = $wpdb->prefix . 'acbseo_competitors';
		$tbl_aud  = $wpdb->prefix . 'acbseo_seo_audits';
		$tbl_sim  = $wpdb->prefix . 'acbseo_similarity_results';

		// Articles created by this plugin (they carry its SEO score meta).
		$counts = $wpdb->get_row(
			"SELECT COUNT(DISTINCT p.ID) AS total, COUNT(DISTINCT CASE WHEN p.post_status = 'publish' THEN p.ID END) AS published
			 FROM {$wpdb->posts} p
			 JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = '_acbseo_seo_score'
			 WHERE p.post_type = 'post' AND p.post_status != 'trash'"
		);
		$gen_count = (int) ( $counts->total ?? 0 );
		$pub_count = (int) ( $counts->published ?? 0 );

		// Average SEO score: latest audit of each post that still exists (0 until something has been audited).
		$avg_seo = (float) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT AVG(a.score) FROM %i a
				 JOIN (SELECT MAX(id) AS id FROM %i GROUP BY post_id) latest ON latest.id = a.id
				 JOIN {$wpdb->posts} p ON p.ID = a.post_id AND p.post_status != 'trash'",
				$tbl_aud,
				$tbl_aud
			)
		);

		// Competitors count.
		$comp_count = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE status != 'removed'", $tbl_comp ) );

		// AI Cost & Tokens.
		$total_tokens = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT SUM(total_tokens) FROM %i', $tbl_logs ) );
		$total_cost   = (float) $wpdb->get_var( $wpdb->prepare( 'SELECT SUM(estimated_cost) FROM %i', $tbl_logs ) );

		// Similarity Average.
		$avg_sim = (float) $wpdb->get_var( $wpdb->prepare( 'SELECT AVG(similarity_score) FROM %i', $tbl_sim ) );

		return array(
			'articles_generated' => $gen_count,
			'articles_published' => $pub_count,
			'average_seo_score'  => round( $avg_seo, 1 ),
			'total_competitors'  => $comp_count,
			'total_tokens_used'  => $total_tokens,
			'total_ai_cost'      => round( $total_cost, 4 ),
			'avg_similarity'     => round( $avg_sim, 1 ),
			'ai_mode'            => ACBS_Settings::get( 'ai_mode', 'sandbox' ),
			'monthly_budget'     => floatval( ACBS_Settings::get( 'monthly_budget', 50.00 ) ),
			'current_month_cost' => round( ACBS_Usage_Logger::get_monthly_spend(), 2 ),
		);
	}
}


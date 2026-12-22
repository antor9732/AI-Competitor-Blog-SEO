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

		// Average SEO Score (0 until something has been audited).
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$avg_seo = (float) $wpdb->get_var( "SELECT AVG(score) FROM {$tbl_aud}" );

		// Competitors count.
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$comp_count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$tbl_comp} WHERE status != 'removed'" );

		// AI Cost & Tokens.
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$total_tokens = (int) $wpdb->get_var( "SELECT SUM(total_tokens) FROM {$tbl_logs}" );
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$total_cost   = (float) $wpdb->get_var( "SELECT SUM(estimated_cost) FROM {$tbl_logs}" );

		// Similarity Average.
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$avg_sim = (float) $wpdb->get_var( "SELECT AVG(similarity_score) FROM {$tbl_sim}" );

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


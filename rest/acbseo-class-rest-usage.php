<?php
/**
 * Usage Logs REST Controller
 *
 * @package AI_Competitor_Blog_SEO
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Reads and writes the plugin's own custom tables, which have no core API and must return live data.

class ACBS_REST_Usage extends ACBS_REST_Controller {

	public function register_routes(): void {
		register_rest_route(
			$this->namespace,
			'/usage',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_usage_logs' ),
				'permission_callback' => fn() => $this->check_permission( ACBS_Permissions::CAP_VIEW_USAGE ),
			)
		);
	}

	public function get_usage_logs( WP_REST_Request $request ): WP_REST_Response {
		global $wpdb;

		$table = $wpdb->prefix . 'acbseo_api_logs';
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i ORDER BY id DESC LIMIT 50', $table ), ARRAY_A );

		$total_tokens = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT SUM(total_tokens) FROM %i', $table ) );
		$total_cost   = (float) $wpdb->get_var( $wpdb->prepare( 'SELECT SUM(estimated_cost) FROM %i', $table ) );

		return $this->success_response(
			array(
				'logs'         => $rows,
				'total_tokens' => $total_tokens,
				'total_cost'   => round( $total_cost, 4 ),
				'monthly_spend'=> round( ACBS_Usage_Logger::get_monthly_spend(), 2 ),
			)
		);
	}
}


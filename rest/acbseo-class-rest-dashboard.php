<?php
/**
 * Dashboard REST Controller
 *
 * @package AI_Competitor_Blog_SEO
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ACBS_REST_Dashboard extends ACBS_REST_Controller {

	public function register_routes(): void {
		register_rest_route(
			$this->namespace,
			'/dashboard',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_dashboard' ),
					'permission_callback' => fn() => $this->check_permission( ACBS_Permissions::CAP_VIEW_DASHBOARD ),
				),
			)
		);
	}

	public function get_dashboard( WP_REST_Request $request ): WP_REST_Response {
		$metrics = ACBS_Analytics::get_dashboard_metrics();

		return $this->success_response( $metrics );
	}
}


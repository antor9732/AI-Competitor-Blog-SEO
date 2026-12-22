<?php
/**
 * Competitors REST Controller
 *
 * @package AI_Competitor_Blog_SEO
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ACBS_REST_Competitors extends ACBS_REST_Controller {

	public function register_routes(): void {
		register_rest_route(
			$this->namespace,
			'/competitors',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_competitors' ),
					'permission_callback' => fn() => $this->check_permission( ACBS_Permissions::CAP_VIEW_DASHBOARD ),
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'add_competitor' ),
					'permission_callback' => fn() => $this->check_permission( ACBS_Permissions::CAP_MANAGE_COMPETITORS ),
				),
			)
		);

		register_rest_route(
			$this->namespace,
			'/competitors/discover',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'discover_competitors' ),
				'permission_callback' => fn() => $this->check_permission( ACBS_Permissions::CAP_DISCOVER_COMPETITORS ),
			)
		);

		register_rest_route(
			$this->namespace,
			'/competitors/(?P<id>\d+)',
			array(
				'methods'             => WP_REST_Server::DELETABLE,
				'callback'            => array( $this, 'delete_competitor' ),
				'permission_callback' => fn() => $this->check_permission( ACBS_Permissions::CAP_MANAGE_COMPETITORS ),
			)
		);

		register_rest_route(
			$this->namespace,
			'/competitors/(?P<id>\d+)/crawl',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'crawl_competitor' ),
				'permission_callback' => fn() => $this->check_permission( ACBS_Permissions::CAP_MANAGE_COMPETITORS ),
			)
		);
	}

	public function get_competitors( WP_REST_Request $request ): WP_REST_Response {
		$grouped = ACBS_Competitor_Manager::get_competitors_by_tier();
		return $this->success_response( $grouped );
	}

	public function add_competitor( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$domain = sanitize_text_field( $request->get_param( 'domain' ) ?? '' );
		$name   = sanitize_text_field( $request->get_param( 'name' ) ?? '' );
		$niche  = sanitize_text_field( $request->get_param( 'niche' ) ?? '' );
		$level  = sanitize_text_field( $request->get_param( 'level' ) ?? 'medium' );

		$res = ACBS_Competitor_Manager::add_competitor( $domain, $name, $niche, $level );

		if ( ! $res['success'] ) {
			return $this->error_response( $res['code'] ?? 'acbseo_error', $res['message'] ?? 'Failed to add competitor.' );
		}

		return $this->success_response( $res, 201 );
	}

	public function discover_competitors( WP_REST_Request $request ): WP_REST_Response {
		$job_id = ACBS_Job_Manager::create_job( 'competitor_discovery' );
		return $this->success_response(
			array(
				'job_id'  => $job_id,
				'message' => 'Competitor discovery job queued.',
			)
		);
	}

	public function crawl_competitor( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		global $wpdb;
		$comp_id = (int) $request->get_param( 'id' );
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		if ( ! $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$wpdb->prefix}acbseo_competitors WHERE id = %d AND status != 'removed'", $comp_id ) ) ) {
			return $this->error_response( 'acbseo_not_found', 'Competitor not found.', 404 );
		}
		$job_id  = ACBS_Job_Manager::create_job( 'competitor_crawl', array( 'competitor_id' => $comp_id ) );

		return $this->success_response(
			array(
				'job_id'  => $job_id,
				'message' => 'Competitor RSS/Sitemap crawl job queued.',
			)
		);
	}

	public function delete_competitor( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		global $wpdb;
		$comp_id = (int) $request->get_param( 'id' );

		$tbl_comp = $wpdb->prefix . 'acbseo_competitors';
		$updated = $wpdb->update( $tbl_comp, array( 'status' => 'removed' ), array( 'id' => $comp_id ), array( '%s' ), array( '%d' ) );
		if ( ! $updated ) {
			return $this->error_response( 'acbseo_not_found', 'Competitor not found.', 404 );
		}

		return $this->success_response( array( 'message' => 'Competitor removed successfully.' ) );
	}
}


<?php
/**
 * Blog Generator REST Controller
 *
 * @package AI_Competitor_Blog_SEO
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ACBS_REST_Blog extends ACBS_REST_Controller {

	public function register_routes(): void {
		register_rest_route(
			$this->namespace,
			'/blog/generate',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'trigger_generation' ),
				'permission_callback' => fn() => $this->check_permission( ACBS_Permissions::CAP_GENERATE_CONTENT ),
			)
		);

		register_rest_route(
			$this->namespace,
			'/blog/jobs/(?P<id>\d+)',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_job_status' ),
				'permission_callback' => fn() => $this->check_permission( ACBS_Permissions::CAP_VIEW_DASHBOARD ),
			)
		);

		register_rest_route(
			$this->namespace,
			'/jobs/process-spawn',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'process_spawn' ),
				'permission_callback' => '__return_true', // Internal spawn check handles authorization
			)
		);
	}

	public function trigger_generation( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$topic          = sanitize_text_field( $request->get_param( 'topic' ) ?? '' );
		$primary_kw     = sanitize_text_field( $request->get_param( 'primary_keyword' ) ?? $topic );
		$status         = sanitize_text_field( $request->get_param( 'status' ) ?? 'draft' );
		$generate_image = ! empty( $request->get_param( 'generate_image' ) );

		if ( empty( $topic ) ) {
			return $this->error_response( 'acbseo_missing_topic', 'Please provide a valid article topic.' );
		}

		$payload = array(
			'topic'           => $topic,
			'primary_keyword' => $primary_kw,
			'status'          => $status,
			'generate_image'  => $generate_image,
		);

		$job_id = ACBS_Job_Manager::create_job( 'blog_generation', $payload );

		return $this->success_response(
			array(
				'job_id'  => $job_id,
				'status'  => 'queued',
				'message' => 'Article generation background job queued.',
			),
			202
		);
	}

	public function get_job_status( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$job_id = (int) $request->get_param( 'id' );
		$job    = ACBS_Job_Manager::get_job( $job_id );

		if ( ! $job ) {
			return $this->error_response( 'acbseo_job_not_found', 'Job not found.', 404 );
		}

		return $this->success_response( $job );
	}

	public function process_spawn( WP_REST_Request $request ): WP_REST_Response {
		ACBS_Job_Manager::process_queue();
		return $this->success_response( array( 'spawned' => true ) );
	}
}


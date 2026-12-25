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
				'permission_callback' => array( $this, 'check_spawn_permission' ),
			)
		);
	}

	public function trigger_generation( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$topic          = sanitize_text_field( $this->text_param( $request, 'topic' ) );
		$primary_kw     = mb_substr( sanitize_text_field( $this->text_param( $request, 'primary_keyword', $topic ) ), 0, 200 );
		$status         = sanitize_text_field( $this->text_param( $request, 'status', 'draft' ) );
		$generate_image = rest_sanitize_boolean( $request->get_param( 'generate_image' ) ?? false );

		if ( ! in_array( $status, array( 'draft', 'pending', 'publish' ), true ) ) {
			$status = 'draft';
		}
		// Publishing needs the publish capability; everyone else goes to review.
		if ( 'publish' === $status && ! ( current_user_can( 'publish_posts' ) && ACBS_Permissions::check( ACBS_Permissions::CAP_PUBLISH_CONTENT ) ) ) {
			$status = 'pending';
		}
		if ( $generate_image && ! ACBS_Permissions::check( ACBS_Permissions::CAP_GENERATE_IMAGES ) ) {
			$generate_image = false;
		}

		if ( empty( $topic ) ) {
			return $this->error_response( 'acbseo_missing_topic', 'Please provide a valid article topic.' );
		}
		if ( mb_strlen( $topic ) > 200 ) {
			return $this->error_response( 'acbseo_topic_too_long', 'Please keep the topic within 200 characters.' );
		}

		$payload = array(
			'topic'           => $topic,
			'primary_keyword' => $primary_kw,
			'status'          => $status,
			'generate_image'  => $generate_image,
		);

		$job_id = ACBS_Job_Manager::create_job( 'blog_generation', $payload );
		if ( ! $job_id ) {
			return $this->error_response( 'acbseo_db_error', 'Could not queue the job.', 500 );
		}

		return $this->success_response(
			array(
				'job_id'  => $job_id,
				'status'  => 'queued',
				'post_status' => $status,
				'message' => 'Article generation background job queued.',
			),
			202
		);
	}

	public function get_job_status( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$job_id = (int) $request->get_param( 'id' );
		$job    = ACBS_Job_Manager::get_job( $job_id );

		// Users can only read their own jobs; admins can read all.
		if ( ! $job || ( (int) $job['user_id'] !== get_current_user_id() && ! current_user_can( 'manage_options' ) ) ) {
			return $this->error_response( 'acbseo_job_not_found', 'Job not found.', 404 );
		}

		return $this->success_response( $job );
	}

	/**
	 * The loopback worker must present the site secret; admins may also call it.
	 */
	public function check_spawn_permission( WP_REST_Request $request ): bool {
		$sent = (string) $request->get_header( 'x_acbseo_spawn' );
		return hash_equals( ACBS_Job_Manager::spawn_token(), $sent ) || current_user_can( 'manage_options' );
	}

	public function process_spawn( WP_REST_Request $request ): WP_REST_Response {
		ignore_user_abort( true );
		ACBS_Job_Manager::process_queue( absint( $this->text_param( $request, 'job_id' ) ) );
		return $this->success_response( array( 'spawned' => true ) );
	}
}


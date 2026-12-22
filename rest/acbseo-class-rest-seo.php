<?php
/**
 * SEO & Similarity REST Controller
 *
 * @package AI_Competitor_Blog_SEO
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ACBS_REST_SEO extends ACBS_REST_Controller {

	public function register_routes(): void {
		register_rest_route(
			$this->namespace,
			'/seo/analyze',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'analyze_seo' ),
				'permission_callback' => fn() => $this->check_permission( ACBS_Permissions::CAP_RUN_SEO_AUDIT ),
			)
		);

		register_rest_route(
			$this->namespace,
			'/similarity/check',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'check_similarity' ),
				'permission_callback' => fn() => $this->check_permission( ACBS_Permissions::CAP_RUN_SIMILARITY_AUDIT ),
			)
		);
	}

	public function analyze_seo( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$content    = (string) ( $request->get_param( 'content' ) ?? '' );
		$title      = (string) ( $request->get_param( 'title' ) ?? '' );
		$primary_kw = sanitize_text_field( (string) ( $request->get_param( 'primary_keyword' ) ?? '' ) );
		$post_id    = (int) ( $request->get_param( 'post_id' ) ?? 0 );

		if ( $post_id > 0 && ! current_user_can( 'edit_post', $post_id ) ) {
			return $this->error_response( 'acbseo_rest_forbidden', 'You cannot audit this post.', 403 );
		}

		if ( $post_id > 0 && empty( $content ) ) {
			$post = get_post( $post_id );
			if ( $post ) {
				$content = $post->post_content;
				$title   = $post->post_title;
			}
		}

		$result = ACBS_SEO_Analyzer::analyze( $content, $title, $primary_kw );

		if ( $post_id > 0 ) {
			global $wpdb;
			$tbl_aud = $wpdb->prefix . 'acbseo_seo_audits';
			$wpdb->insert(
				$tbl_aud,
				array(
					'post_id'         => $post_id,
					'user_id'         => get_current_user_id(),
					'score'           => $result['score'],
					'primary_keyword' => $primary_kw,
					'analysis'        => wp_json_encode( $result ),
					'created_at'      => current_time( 'mysql' ),
					'updated_at'      => current_time( 'mysql' ),
				),
				array( '%d', '%d', '%d', '%s', '%s', '%s', '%s' )
			);
		}

		return $this->success_response( $result );
	}

	public function check_similarity( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$content = (string) ( $request->get_param( 'content' ) ?? '' );
		$post_id = (int) ( $request->get_param( 'post_id' ) ?? 0 );

		if ( $post_id > 0 && ! current_user_can( 'edit_post', $post_id ) ) {
			return $this->error_response( 'acbseo_rest_forbidden', 'You cannot audit this post.', 403 );
		}

		if ( $post_id > 0 && empty( $content ) ) {
			$post = get_post( $post_id );
			if ( $post ) {
				$content = $post->post_content;
			}
		}

		$result = ACBS_Similarity_Checker::check_similarity( $content, $post_id );

		return $this->success_response( $result );
	}
}


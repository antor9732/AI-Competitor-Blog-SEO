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

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Reads and writes the plugin's own custom tables, which have no core API and must return live data.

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
		$content    = $this->text_param( $request, 'content' );
		$title      = $this->text_param( $request, 'title' );
		$primary_kw = mb_substr( sanitize_text_field( $this->text_param( $request, 'primary_keyword' ) ), 0, 255 );
		$post_id    = absint( $this->text_param( $request, 'post_id' ) );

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
		$content = $this->text_param( $request, 'content' );
		$post_id = absint( $this->text_param( $request, 'post_id' ) );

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


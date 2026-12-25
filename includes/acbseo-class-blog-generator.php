<?php
/**
 * Central AI Blog Generator Workflow
 *
 * @package AI_Competitor_Blog_SEO
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Reads and writes the plugin's own custom tables, which have no core API and must return live data.

class ACBS_Blog_Generator {

	/**
	 * Run complete multi-step AI blog generation background job.
	 *
	 * @param int $job_id
	 * @param array<string, mixed> $payload
	 * @return array<string, mixed>
	 */
	public static function run_job_workflow( int $job_id, array $payload ): array {
		$topic             = sanitize_text_field( $payload['topic'] ?? 'WordPress SEO' );
		$primary_kw        = sanitize_text_field( $payload['primary_keyword'] ?? $topic );
		$post_status       = in_array( $payload['status'] ?? '', array( 'draft', 'pending', 'future', 'publish' ), true ) ? $payload['status'] : 'draft';
		$generate_featured = ! empty( $payload['generate_image'] );

		// Step 1: Competitor & Gap Analysis (10%)
		ACBS_Job_Manager::update_job( $job_id, array( 'progress' => 10 ) );
		$comp_data = self::analyze_competitor_gaps( $topic );

		// Step 2: Keyword Analysis (25%)
		ACBS_Job_Manager::update_job( $job_id, array( 'progress' => 25 ) );
		$kw_data = ACBS_Keyword_Service::get_ai_estimates( $primary_kw );

		// Step 3: Outline Generation (40%)
		ACBS_Job_Manager::update_job( $job_id, array( 'progress' => 40 ) );
		$gap_context = $comp_data['titles'] ? ' Recent competitor article titles: ' . implode( ' | ', $comp_data['titles'] ) . '.' : '';
		$outline_req = array(
			'task'   => 'outline_generation',
			'topic'  => $topic,
			'prompt' => "Create an in-depth article outline on '{$topic}'. Target keyword: '{$primary_kw}'. Content gaps to address: " . implode( ', ', $comp_data['content_gaps'] ) . '.' . $gap_context .
				' Write in the same language as the topic. Return JSON: {"title":"","sections":[{"heading":"","points":[""]}]}',
		);
		$outline_res = ACBS_AI_Service::generate_structured( $outline_req, 'structured_generation', $job_id );
		if ( empty( $outline_res['success'] ) ) {
			return array(
				'success' => false,
				'message' => $outline_res['message'] ?? 'Outline generation failed.',
			);
		}
		$ai_title      = $outline_res['data']['title'] ?? '';
		$article_title = is_string( $ai_title ) ? mb_substr( sanitize_text_field( $ai_title ), 0, 200 ) : '';
		if ( '' === $article_title ) {
			$article_title = 'The Masterclass Guide to ' . ucwords( $topic );
		}

		// Step 4: Article Generation (65%)
		ACBS_Job_Manager::update_job( $job_id, array( 'progress' => 65 ) );
		$article_prompt = "Write an exhaustive, high-ranking SEO blog post in HTML format on '{$topic}'.\n" .
			"Title: '{$article_title}'\n" .
			"Primary Keyword: '{$primary_kw}'\n" .
			'Outline Structure: ' . wp_json_encode( $outline_res['data']['sections'] ?? array(), JSON_UNESCAPED_UNICODE ) . "\n" .
			'Incorporate headings <h2> and <h3>, lists <ul>/<li>, bold text for key concepts, and actionable insights. Write in the same language as the topic. Do not include an <h1> or markdown code block backticks.';

		// The sandbox builds its sample from the topic, not from the full instructions.
		$article_res = ACBS_AI_Service::generate_text( array( 'prompt' => $article_prompt, 'topic' => $topic ), 'text_generation', $job_id );
		if ( empty( $article_res['success'] ) || empty( $article_res['text'] ) ) {
			return array(
				'success' => false,
				'message' => $article_res['message'] ?? 'Article generation failed.',
			);
		}
		$article_html = (string) preg_replace( '/^\s*```[a-z]*\s*|\s*```\s*$/i', '', (string) $article_res['text'] );
		// The post title is already the H1.
		$article_html = trim( (string) preg_replace( '#<h1[^>]*>.*?</h1>#is', '', $article_html ) );

		// Step 5: Internal Link Injection Safeguard (70%)
		$internal_links = self::suggest_valid_internal_links( $topic );

		// Step 6: SEO Audit (75%)
		ACBS_Job_Manager::update_job( $job_id, array( 'progress' => 75 ) );
		$meta_desc = "Learn how to master {$topic} with our comprehensive guide on {$primary_kw}, strategies, and technical insights.";
		$seo_res   = ACBS_SEO_Analyzer::analyze( $article_html, $article_title, $primary_kw, $meta_desc );

		// Step 7: Content Similarity Audit (85%)
		ACBS_Job_Manager::update_job( $job_id, array( 'progress' => 85 ) );
		$sim_res = ACBS_Similarity_Checker::check_similarity( $article_html );

		// Step 8: Featured Image Generation (95%)
		$attachment_id = 0;
		$image_error   = '';
		if ( $generate_featured ) {
			ACBS_Job_Manager::update_job( $job_id, array( 'progress' => 95 ) );
			$img_res = ACBS_Image_Service::generate_featured_image( $topic, $job_id );
			if ( $img_res['success'] && ! empty( $img_res['image_url'] ) ) {
				// Attachment will be assigned after post creation.
				$featured_image_url = $img_res['image_url'];
			} else {
				$image_error = (string) ( $img_res['message'] ?? 'Image generation failed.' );
			}
		}

		// Step 9: Create WordPress Post Draft (100%)
		$post_id = wp_insert_post(
			wp_slash(
				array(
					'post_title'   => $article_title,
					'post_content' => wp_kses_post( $article_html ),
					'post_excerpt' => sanitize_text_field( $meta_desc ),
					'post_status'  => $post_status,
					'post_author'  => get_current_user_id() > 0 ? get_current_user_id() : 1,
					'post_type'    => 'post',
				)
			),
			true
		);

		if ( is_wp_error( $post_id ) ) {
			return array(
				'success' => false,
				'message' => $post_id->get_error_message(),
			);
		}

		if ( $post_id > 0 ) {
			global $wpdb;
			$wpdb->insert(
				$wpdb->prefix . 'acbseo_seo_audits',
				array(
					'post_id'         => $post_id,
					'user_id'         => get_current_user_id(),
					'score'           => $seo_res['score'],
					'primary_keyword' => $primary_kw,
					'analysis'        => wp_json_encode( $seo_res ),
					'created_at'      => current_time( 'mysql' ),
					'updated_at'      => current_time( 'mysql' ),
				),
				array( '%d', '%d', '%d', '%s', '%s', '%s', '%s' )
			);
			update_post_meta( $post_id, '_acbseo_meta_description', wp_slash( sanitize_text_field( $meta_desc ) ) );
			// Save meta SEO details.
			update_post_meta( $post_id, '_acbseo_seo_score', $seo_res['score'] );
			update_post_meta( $post_id, '_acbseo_primary_keyword', wp_slash( $primary_kw ) );
			update_post_meta( $post_id, '_acbseo_similarity_score', $sim_res['similarity_score'] );

			// Attach featured image thumbnail.
			if ( ! empty( $featured_image_url ) ) {
				$attachment_id = ACBS_Media_Service::attach_featured_image( $post_id, $featured_image_url, $article_title, $article_title );
				if ( ! $attachment_id ) {
					$image_error = 'The image could not be saved to the Media Library.';
				}
			}
		}

		return array(
			'success'          => true,
			'post_id'          => $post_id,
			'post_title'       => $article_title,
			'seo_score'        => $seo_res['score'],
			'similarity_score' => $sim_res['similarity_score'],
			'attachment_id'    => $attachment_id,
			'internal_links'   => $internal_links,
			'image_error'      => $image_error,
			'edit_url'         => (string) get_edit_post_link( $post_id, 'raw' ),
			'message'          => "Blog article successfully created (Post #{$post_id}).",
		);
	}

	/**
	 * Find competitor content gaps for topic.
	 */
	private static function analyze_competitor_gaps( string $topic ): array {
		global $wpdb;

		$tbl_content = $wpdb->prefix . 'acbseo_competitor_content';
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT title, content_snippet FROM %i ORDER BY id DESC LIMIT 10', $tbl_content ), ARRAY_A );

		$gaps = array( "Technical {$topic} tutorial", "Schema markup integration", "Comparison with top tools" );

		return array(
			'content_gaps' => $gaps,
			'sources'      => count( $rows ),
			'titles'       => array_values( array_filter( array_column( $rows, 'title' ) ) ),
		);
	}

	/**
	 * Suggest internal links by validating existing published WordPress posts.
	 * PHP validates URLs and target existence.
	 *
	 * @param string $topic
	 * @return array<int, array{target_id: int, title: string, url: string}>
	 */
	private static function suggest_valid_internal_links( string $topic ): array {
		$query = new WP_Query(
			array(
				'post_type'      => 'post',
				'post_status'    => 'publish',
				'posts_per_page' => 5,
				'orderby'        => 'rand',
			)
		);

		$suggestions = array();
		if ( $query->have_posts() ) {
			foreach ( $query->posts as $p ) {
				$url = get_permalink( $p->ID );
				if ( ! empty( $url ) && filter_var( $url, FILTER_VALIDATE_URL ) ) {
					$suggestions[] = array(
						'target_id' => $p->ID,
						'title'     => get_the_title( $p->ID ),
						'url'       => $url,
					);
				}
			}
		}

		return $suggestions;
	}
}


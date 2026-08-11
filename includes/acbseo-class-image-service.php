<?php
/**
 * Image Service
 *
 * @package AI_Competitor_Blog_SEO
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ACBS_Image_Service {

	/**
	 * Generate featured image prompt and call active AI Provider.
	 *
	 * @param string $topic
	 * @param int $job_id
	 * @return array<string, mixed>
	 */
	public static function generate_featured_image( string $topic, int $job_id = 0 ): array {
		$prompt = "Modern high-resolution editorial featured header image for blog post titled '{$topic}'. Minimalist style, vibrant modern color palette, 16:9 ratio.";

		return ACBS_AI_Service::generate_image( array( 'prompt' => $prompt ), 'image_generation', $job_id );
	}

	/**
	 * Run job generation for background queue.
	 *
	 * @param int $job_id
	 * @param array<string, mixed> $payload
	 * @return array<string, mixed>
	 */
	public static function run_job_generation( int $job_id, array $payload ): array {
		$topic   = (string) ( $payload['topic'] ?? 'AI Blog' );
		$post_id = intval( $payload['post_id'] ?? 0 );

		ACBS_Job_Manager::update_job( $job_id, array( 'progress' => 30 ) );

		$res = self::generate_featured_image( $topic, $job_id );

		ACBS_Job_Manager::update_job( $job_id, array( 'progress' => 70 ) );

		if ( $res['success'] && $post_id > 0 && ! empty( $res['image_url'] ) ) {
			$attach_id = ACBS_Media_Service::attach_featured_image( $post_id, $res['image_url'], $topic, $topic );
			$res['attachment_id'] = $attach_id;
		}

		ACBS_Job_Manager::update_job( $job_id, array( 'progress' => 100 ) );

		return $res;
	}
}


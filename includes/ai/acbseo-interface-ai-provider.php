<?php
/**
 * AI Provider Interface
 *
 * @package AI_Competitor_Blog_SEO
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

interface ACBS_AI_Provider {

	/**
	 * Generate raw or prompt-driven text content.
	 *
	 * @param array<string, mixed> $request
	 * @return array<string, mixed>
	 */
	public function generate_text( array $request ): array;

	/**
	 * Generate structured JSON payload response.
	 *
	 * @param array<string, mixed> $request
	 * @return array<string, mixed>
	 */
	public function generate_structured( array $request ): array;

	/**
	 * Generate image URL / Base64 binary.
	 *
	 * @param array<string, mixed> $request
	 * @return array<string, mixed>
	 */
	public function generate_image( array $request ): array;

	/**
	 * Extract usage metrics from provider response.
	 *
	 * @param array<string, mixed> $response
	 * @return array<string, int|float>
	 */
	public function get_usage( array $response ): array;
}


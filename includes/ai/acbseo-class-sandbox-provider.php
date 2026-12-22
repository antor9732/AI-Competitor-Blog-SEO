<?php
/**
 * Sandbox AI Provider Implementation
 *
 * @package AI_Competitor_Blog_SEO
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/acbseo-interface-ai-provider.php';

class ACBS_Sandbox_Provider implements ACBS_AI_Provider {

	/**
	 * Generate raw or prompt-driven text content in Sandbox Mode.
	 *
	 * @param array<string, mixed> $request
	 * @return array<string, mixed>
	 */
	public function generate_text( array $request ): array {
		$start_time = microtime( true );
		$prompt     = (string) ( $request['topic'] ?? $request['prompt'] ?? 'WordPress SEO Strategy' );

		// Simulate slight realistic processing latency.
		usleep( 50000 ); // 50ms

		$content = $this->build_sample_article( $prompt );

		$latency = (int) ( ( microtime( true ) - $start_time ) * 1000 );

		return array(
			'success'        => true,
			'provider'       => 'sandbox',
			'model'          => 'sandbox-model',
			'text'           => $content,
			'input_tokens'   => (int) ( strlen( $prompt ) / 4 ),
			'output_tokens'  => (int) ( strlen( $content ) / 4 ),
			'estimated_cost' => 0.00,
			'latency_ms'     => $latency,
		);
	}

	/**
	 * Generate structured JSON payload in Sandbox Mode.
	 *
	 * @param array<string, mixed> $request
	 * @return array<string, mixed>
	 */
	public function generate_structured( array $request ): array {
		$start_time = microtime( true );
		$task       = (string) ( $request['task'] ?? 'keyword_analysis' );
		$topic      = (string) ( $request['topic'] ?? 'WordPress SEO' );

		usleep( 50000 ); // 50ms

		$data = match ( $task ) {
			'competitor_discovery' => array(
				'suggestions' => array(
					array(
						'domain'     => 'yoast.com',
						'name'       => 'Yoast SEO Blog',
						'niche'      => 'WordPress SEO & Plugins',
						'rank_score' => 94.5,
						'level'      => 'top',
					),
					array(
						'domain'     => 'wpbeginner.com',
						'name'       => 'WPBeginner',
						'niche'      => 'WordPress Tutorials & SEO',
						'rank_score' => 92.0,
						'level'      => 'top',
					),
					array(
						'domain'     => 'ahrefs.com',
						'name'       => 'Ahrefs Blog',
						'niche'      => 'SEO & Keyword Research',
						'rank_score' => 89.0,
						'level'      => 'medium',
					),
				),
			),
			'competitor_analysis'  => array(
				'topics'         => array( 'WordPress SEO', 'Schema Markup', 'On-Page Optimization', 'Core Web Vitals' ),
				'common_headings'=> array( 'How to Optimize Title Tags', 'Best Schema Plugins', 'Internal Linking Best Practices' ),
				'content_gaps'   => array( 'Automated Schema Tutorials', 'WooCommerce Technical SEO', 'Local Business Geo Schema' ),
				'opportunity'    => 'High',
			),
			'keyword_analysis'     => array(
				'primary_keyword'  => $topic,
				'search_intent'    => 'Informational & Commercial',
				'demand_estimate'  => 85,
				'difficulty'       => 45,
				'opportunity_score'=> 78,
				'related_keywords' => array(
					'technical seo for wordpress',
					'best wordpress seo plugins',
					'schema markup guide wordpress',
					'on-page seo checklist',
				),
			),
			'outline_generation'   => array(
				'title'    => 'The Ultimate Guide to ' . ucwords( $topic ) . ' in 2026',
				'sections' => array(
					array(
						'heading' => 'Introduction to ' . ucwords( $topic ),
						'points'  => array( 'Why search engine optimization matters', 'Key ranking factors' ),
					),
					array(
						'heading' => 'Core On-Page Optimization Strategies',
						'points'  => array( 'Title and Meta Tag crafting', 'Headings (H1, H2, H3) architecture' ),
					),
					array(
						'heading' => 'Technical SEO & Content Gaps',
						'points'  => array( 'Structured data & Schema.org', 'Page speed optimization' ),
					),
					array(
						'heading' => 'Conclusion & Actionable Summary',
						'points'  => array( 'Summary of steps', 'Next actions for higher rankings' ),
					),
				),
			),
			default                => array( 'message' => 'Sandbox structured output generated successfully.' ),
		};

		$json_str = (string) wp_json_encode( $data );
		$latency  = (int) ( ( microtime( true ) - $start_time ) * 1000 );

		return array(
			'success'        => true,
			'provider'       => 'sandbox',
			'model'          => 'sandbox-model',
			'data'           => $data,
			'json'           => $json_str,
			'input_tokens'   => (int) ( strlen( $topic ) / 4 ),
			'output_tokens'  => (int) ( strlen( $json_str ) / 4 ),
			'estimated_cost' => 0.00,
			'latency_ms'     => $latency,
		);
	}

	/**
	 * Generate sample image in Sandbox Mode (SVG Data URI or placeholder).
	 *
	 * @param array<string, mixed> $request
	 * @return array<string, mixed>
	 */
	public function generate_image( array $request ): array {
		$prompt = (string) ( $request['prompt'] ?? 'AI Blog Featured Image' );

		// A real PNG gives WordPress proper thumbnails and dimensions.
		if ( function_exists( 'imagecreatetruecolor' ) ) {
			$png = $this->build_sample_png();

			return array(
				'success'        => true,
				'provider'       => 'sandbox',
				'model'          => 'sandbox-image',
				'image_url'      => $png,
				'data_uri'       => $png,
				'estimated_cost' => 0.00,
			);
		}

		// Generate SVG Data URI for instantaneous, high quality offline sandbox rendering.
		$bg_color  = '#1e293b';
		$accent    = '#3b82f6';
		$escaped_p = esc_html( substr( $prompt, 0, 45 ) );
		$svg       = "<svg xmlns='http://www.w3.org/2000/svg' width='1200' height='630' viewBox='0 0 1200 630'><rect width='1200' height='630' fill='{$bg_color}'/><circle cx='600' cy='315' r='200' fill='{$accent}' opacity='0.15'/><text x='50%' y='45%' dominant-baseline='middle' text-anchor='middle' fill='#ffffff' font-family='sans-serif' font-size='42' font-weight='bold'>[Sandbox AI Featured Image]</text><text x='50%' y='58%' dominant-baseline='middle' text-anchor='middle' fill='#94a3b8' font-family='sans-serif' font-size='26'>{$escaped_p}</text></svg>";

		$data_uri = 'data:image/svg+xml;base64,' . base64_encode( $svg );

		return array(
			'success'        => true,
			'provider'       => 'sandbox',
			'model'          => 'sandbox-image',
			'image_url'      => $data_uri,
			'data_uri'       => $data_uri,
			'estimated_cost' => 0.00,
		);
	}

	/**
	 * Simple 1200x630 placeholder image.
	 */
	private function build_sample_png(): string {
		$label = imagecreatetruecolor( 300, 158 );
		imagefill( $label, 0, 0, (int) imagecolorallocate( $label, 30, 41, 59 ) );
		imagefilledellipse( $label, 150, 79, 120, 120, (int) imagecolorallocate( $label, 37, 55, 90 ) );
		$text = 'Sandbox AI Featured Image';
		imagestring( $label, 5, (int) ( ( 300 - imagefontwidth( 5 ) * strlen( $text ) ) / 2 ), 71, $text, (int) imagecolorallocate( $label, 255, 255, 255 ) );

		$image = imagecreatetruecolor( 1200, 630 );
		imagecopyresampled( $image, $label, 0, 0, 0, 0, 1200, 630, 300, 158 );

		ob_start();
		imagepng( $image );
		$bytes = (string) ob_get_clean();

		return 'data:image/png;base64,' . base64_encode( $bytes );
	}

	/**
	 * Extract usage metrics.
	 *
	 * @param array<string, mixed> $response
	 * @return array<string, int|float>
	 */
	public function get_usage( array $response ): array {
		return array(
			'input_tokens'   => (int) ( $response['input_tokens'] ?? 0 ),
			'output_tokens'  => (int) ( $response['output_tokens'] ?? 0 ),
			'total_tokens'   => (int) ( ( $response['input_tokens'] ?? 0 ) + ( $response['output_tokens'] ?? 0 ) ),
			'estimated_cost' => 0.00,
		);
	}

	/**
	 * Build realistic sample article markdown/HTML.
	 */
	private function build_sample_article( string $topic ): string {
		$title = ucwords( $topic );
		return "<h1>The Complete Masterclass on {$title}</h1>\n" .
			"<p>In today's competitive digital landscape, mastering <strong>{$title}</strong> is essential for driving organic traffic, building domain authority, and outranking competitors.</p>\n\n" .
			"<h2>Why {$title} is Critical for Growth</h2>\n" .
			"<p>Search engine algorithms prioritize depth, structure, and user intent. By implementing strategic optimization, your site targets high-value topics and content gaps efficiently.</p>\n\n" .
			"<h2>Core Implementation Steps</h2>\n" .
			"<ul>\n" .
			"<li><strong>Structured Headings:</strong> Organize content logically using proper heading hierarchies.</li>\n" .
			"<li><strong>Target Keyword Integration:</strong> Naturally incorporate primary and secondary semantic keywords.</li>\n" .
			"<li><strong>Internal Linking:</strong> Connect related articles to pass link equity across site silos.</li>\n" .
			"</ul>\n\n" .
			"<h2>Summary & Key Takeaways</h2>\n" .
			"<p>Consistent focus on {$title} yields sustainable ranking improvements. Keep monitoring analytics, updating content gaps, and refining internal links for long-term growth.</p>";
	}
}


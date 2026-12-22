<?php
/**
 * Pricing Service for Token & Image Cost Calculation
 *
 * @package AI_Competitor_Blog_SEO
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ACBS_Pricing_Service {

	/**
	 * Model pricing definitions (cost per 1,000,000 tokens in USD).
	 *
	 * @var array<string, array{input: float, output: float}>
	 */
	private static array $text_pricing = array(
		'gpt-6-luna'     => array(
			'input'  => 0.10,
			'output' => 0.50,
		),
		'gpt-6.1-terra'  => array(
			'input'  => 1.00,
			'output' => 5.00,
		),
		'gpt-6.2-sol'    => array(
			'input'  => 2.00,
			'output' => 10.00,
		),
		'gpt-6.3-astra'  => array(
			'input'  => 8.00,
			'output' => 40.00,
		),
		'gpt-4o'         => array(
			'input'  => 2.50,
			'output' => 10.00,
		),
		'gpt-4o-mini'    => array(
			'input'  => 0.15,
			'output' => 0.60,
		),
		'gpt-4-turbo'    => array(
			'input'  => 10.00,
			'output' => 30.00,
		),
		'gpt-3.5-turbo'  => array(
			'input'  => 0.50,
			'output' => 1.50,
		),
		'sandbox-model'  => array(
			'input'  => 0.00,
			'output' => 0.00,
		),
	);

	/**
	 * Image pricing per generated image in USD.
	 *
	 * @var array<string, float>
	 */
	private static array $image_pricing = array(
		'dall-e-3'      => 0.040,
		'dall-e-2'      => 0.020,
		'sandbox-image' => 0.000,
	);

	/**
	 * Calculate total estimated cost for a text completion request.
	 *
	 * @param string $model
	 * @param int $input_tokens
	 * @param int $output_tokens
	 * @return float
	 */
	public static function calculate_text_cost( string $model, int $input_tokens, int $output_tokens ): float {
		if ( str_starts_with( strtolower( $model ), 'sandbox' ) ) {
			return 0.00;
		}

		$pricing = self::$text_pricing[ $model ] ?? self::$text_pricing['gpt-6.3-astra']; // Unknown model: assume the highest price so the budget holds.

		$input_cost  = ( $input_tokens / 1_000_000 ) * $pricing['input'];
		$output_cost = ( $output_tokens / 1_000_000 ) * $pricing['output'];

		return round( $input_cost + $output_cost, 6 );
	}

	/**
	 * Cost of a token-billed image request (GPT Image models).
	 */
	public static function calculate_image_token_cost( int $input_tokens, int $output_tokens ): float {
		return round( ( $input_tokens * 5.00 + $output_tokens * 30.00 ) / 1_000_000, 6 );
	}

	/**
	 * Calculate image generation cost.
	 *
	 * @param string $model
	 * @param int $image_count
	 * @return float
	 */
	public static function calculate_image_cost( string $model, int $image_count = 1 ): float {
		if ( str_starts_with( strtolower( $model ), 'sandbox' ) ) {
			return 0.00;
		}

		$unit_cost = self::$image_pricing[ $model ] ?? 0.040;
		return round( $unit_cost * $image_count, 6 );
	}
}


<?php
/**
 * AI Service Manager & Factory
 *
 * @package AI_Competitor_Blog_SEO
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/acbseo-interface-ai-provider.php';
require_once __DIR__ . '/acbseo-class-sandbox-provider.php';
require_once __DIR__ . '/acbseo-class-openai-provider.php';

class ACBS_AI_Service {

	private static ?ACBS_AI_Provider $provider_instance = null;

	/**
	 * Get the currently configured AI Provider instance.
	 *
	 * @return ACBS_AI_Provider
	 */
	public static function get_provider(): ACBS_AI_Provider {
		$mode     = (string) ACBS_Settings::get( 'ai_mode', 'sandbox' );
		$provider = (string) ACBS_Settings::get( 'ai_provider', 'openai' );

		if ( 'sandbox' === $mode ) {
			return new ACBS_Sandbox_Provider();
		}

		if ( 'openai' === $provider ) {
			return new ACBS_OpenAI_Provider();
		}

		return new ACBS_Sandbox_Provider();
	}

	/**
	 * Check permissions, daily limits, and monthly budget before premium AI requests.
	 *
	 * @param string $operation 'text_generation', 'structured_generation', or 'image_generation'
	 * @return array{allowed: bool, code?: string, message?: string}
	 */
	public static function check_limits( string $operation = 'text_generation' ): array {
		$mode = (string) ACBS_Settings::get( 'ai_mode', 'sandbox' );
		if ( 'sandbox' === $mode ) {
			return array( 'allowed' => true );
		}

		$monthly_budget = floatval( ACBS_Settings::get( 'monthly_budget', 50.00 ) );
		$current_spend  = ACBS_Usage_Logger::get_monthly_spend();

		if ( $current_spend >= $monthly_budget ) {
			return array(
				'allowed' => false,
				'code'    => 'acbseo_ai_budget_exceeded',
				'message' => 'Monthly AI budget has been reached. Current spend: $' . number_format( $current_spend, 2 ) . ' / $' . number_format( $monthly_budget, 2 ),
			);
		}

		if ( 'image_generation' === $operation ) {
			$daily_image_limit = intval( ACBS_Settings::get( 'daily_image_limit', 10 ) );
			$today_images      = ACBS_Usage_Logger::get_daily_count( 'image_generation' );
			if ( $today_images >= $daily_image_limit ) {
				return array(
					'allowed' => false,
					'code'    => 'acbseo_ai_daily_image_limit',
					'message' => "Daily image generation limit of {$daily_image_limit} reached.",
				);
			}
		} else {
			$daily_gen_limit = intval( ACBS_Settings::get( 'daily_generation_limit', 10 ) );
			$today_gens      = ACBS_Usage_Logger::get_daily_count( 'text_generation' ) + ACBS_Usage_Logger::get_daily_count( 'structured_generation' );
			if ( $today_gens >= $daily_gen_limit ) {
				return array(
					'allowed' => false,
					'code'    => 'acbseo_ai_daily_limit',
					'message' => "Daily generation limit of {$daily_gen_limit} reached.",
				);
			}
		}

		return array( 'allowed' => true );
	}

	/**
	 * Generate text via active provider with budget protection and logging.
	 *
	 * @param array<string, mixed> $request
	 * @param string $operation
	 * @param int $job_id
	 * @return array<string, mixed>
	 */
	public static function generate_text( array $request, string $operation = 'text_generation', int $job_id = 0 ): array {
		$check = self::check_limits( $operation );
		if ( ! $check['allowed'] ) {
			return array(
				'success'   => false,
				'code'      => $check['code'],
				'message'   => $check['message'],
				'retryable' => false,
			);
		}

		$provider = self::get_provider();
		$res      = $provider->generate_text( $request );

		ACBS_Usage_Logger::log(
			array(
				'job_id'         => $job_id,
				'provider'       => $res['provider'] ?? 'unknown',
				'operation'      => $operation,
				'model'          => $res['model'] ?? 'unknown',
				'request_id'     => $res['request_id'] ?? '',
				'input_tokens'   => $res['input_tokens'] ?? 0,
				'output_tokens'  => $res['output_tokens'] ?? 0,
				'cached_tokens'  => $res['cached_tokens'] ?? 0,
				'estimated_cost' => $res['estimated_cost'] ?? 0.0,
				'status'         => ( $res['success'] ?? false ) ? 'success' : 'failed',
				'error_code'     => $res['code'] ?? '',
				'latency_ms'     => $res['latency_ms'] ?? 0,
			)
		);

		return $res;
	}

	/**
	 * Generate structured data via active provider with logging.
	 *
	 * @param array<string, mixed> $request
	 * @param string $operation
	 * @param int $job_id
	 * @return array<string, mixed>
	 */
	public static function generate_structured( array $request, string $operation = 'structured_generation', int $job_id = 0 ): array {
		$check = self::check_limits( $operation );
		if ( ! $check['allowed'] ) {
			return array(
				'success'   => false,
				'code'      => $check['code'],
				'message'   => $check['message'],
				'retryable' => false,
			);
		}

		$provider = self::get_provider();
		$res      = $provider->generate_structured( $request );

		ACBS_Usage_Logger::log(
			array(
				'job_id'         => $job_id,
				'provider'       => $res['provider'] ?? 'unknown',
				'operation'      => $operation,
				'model'          => $res['model'] ?? 'unknown',
				'request_id'     => $res['request_id'] ?? '',
				'input_tokens'   => $res['input_tokens'] ?? 0,
				'output_tokens'  => $res['output_tokens'] ?? 0,
				'cached_tokens'  => $res['cached_tokens'] ?? 0,
				'estimated_cost' => $res['estimated_cost'] ?? 0.0,
				'status'         => ( $res['success'] ?? false ) ? 'success' : 'failed',
				'error_code'     => $res['code'] ?? '',
				'latency_ms'     => $res['latency_ms'] ?? 0,
			)
		);

		return $res;
	}

	/**
	 * Generate image via active provider with logging.
	 *
	 * @param array<string, mixed> $request
	 * @param string $operation
	 * @param int $job_id
	 * @return array<string, mixed>
	 */
	public static function generate_image( array $request, string $operation = 'image_generation', int $job_id = 0 ): array {
		$check = self::check_limits( $operation );
		if ( ! $check['allowed'] ) {
			return array(
				'success'   => false,
				'code'      => $check['code'],
				'message'   => $check['message'],
				'retryable' => false,
			);
		}

		$provider = self::get_provider();
		$res      = $provider->generate_image( $request );

		ACBS_Usage_Logger::log(
			array(
				'job_id'         => $job_id,
				'provider'       => $res['provider'] ?? 'unknown',
				'operation'      => $operation,
				'model'          => $res['model'] ?? 'unknown',
				'request_id'     => $res['request_id'] ?? '',
				'input_tokens'   => $res['input_tokens'] ?? 0,
				'output_tokens'  => $res['output_tokens'] ?? 0,
				'estimated_cost' => $res['estimated_cost'] ?? 0.0,
				'status'         => ( $res['success'] ?? false ) ? 'success' : 'failed',
				'error_code'     => $res['code'] ?? '',
				'latency_ms'     => $res['latency_ms'] ?? 0,
			)
		);

		return $res;
	}

	/**
	 * Test provider connection.
	 *
	 * @return array<string, mixed>
	 */
	public static function test_connection(): array {
		$provider = self::get_provider();
		return $provider->generate_text( array( 'prompt' => 'Ping connection test. Reply OK.' ) );
	}
}


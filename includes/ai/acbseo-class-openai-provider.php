<?php
/**
 * OpenAI Provider Implementation
 *
 * @package AI_Competitor_Blog_SEO
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/acbseo-interface-ai-provider.php';

class ACBS_OpenAI_Provider implements ACBS_AI_Provider {

	private string $api_key;
	private string $text_model;
	private string $image_model;

	public function __construct( ?string $api_key = null, ?string $text_model = null, ?string $image_model = null ) {
		$this->api_key     = $api_key ?? (string) ACBS_Settings::get( 'openai_api_key', '' );
		$this->text_model  = $text_model ?? (string) ACBS_Settings::get( 'text_model', 'gpt-6-luna' );
		$this->image_model = $image_model ?? (string) ACBS_Settings::get( 'image_model', 'gpt-image-2.6-flare' );
	}

	/**
	 * Generate raw text content.
	 *
	 * @param array<string, mixed> $request
	 * @return array<string, mixed>
	 */
	public function generate_text( array $request ): array {
		if ( empty( $this->api_key ) ) {
			return array(
				'success'    => false,
				'code'       => 'acbseo_ai_no_api_key',
				'message'    => 'OpenAI API key is missing. Please configure it in AI Settings.',
				'retryable'  => false,
			);
		}

		$prompt = (string) ( $request['prompt'] ?? '' );
		$system = (string) ( $request['system'] ?? 'You are an expert SEO copywriter and strategist.' );

		$body = array(
			'model'    => $this->text_model,
			'messages' => array(
				array( 'role' => 'system', 'content' => $system ),
				array( 'role' => 'user', 'content' => $prompt ),
			),
		);

		return $this->http_request( 'https://api.openai.com/v1/chat/completions', $body, 'text_generation' ); // phpcs:ignore PluginCheck.CodeAnalysis.AIProvider.DirectIntegration -- The site owner supplies their own OpenAI key; disclosed in readme "External services".
	}

	/**
	 * Generate structured JSON output.
	 *
	 * @param array<string, mixed> $request
	 * @return array<string, mixed>
	 */
	public function generate_structured( array $request ): array {
		if ( empty( $this->api_key ) ) {
			return array(
				'success'   => false,
				'code'      => 'acbseo_ai_no_api_key',
				'message'   => 'OpenAI API key is missing.',
				'retryable' => false,
			);
		}

		$prompt = (string) ( $request['prompt'] ?? '' );
		$system = (string) ( $request['system'] ?? 'Return strictly valid JSON.' );

		$body = array(
			'model'           => $this->text_model,
			'response_format' => array( 'type' => 'json_object' ),
			'messages'        => array(
				array( 'role' => 'system', 'content' => $system . ' Respond strictly with valid JSON.' ),
				array( 'role' => 'user', 'content' => $prompt ),
			),
		);

		$res = $this->http_request( 'https://api.openai.com/v1/chat/completions', $body, 'structured_generation' ); // phpcs:ignore PluginCheck.CodeAnalysis.AIProvider.DirectIntegration -- The site owner supplies their own OpenAI key; disclosed in readme "External services".

		if ( $res['success'] && ! empty( $res['text'] ) ) {
			$data = json_decode( (string) preg_replace( '/^\s*```[a-z]*\s*|\s*```\s*$/i', '', (string) $res['text'] ), true );
			if ( is_array( $data ) ) {
				$res['data'] = $data;
			} else {
				$res['data'] = array( 'raw' => $res['text'] );
			}
		}

		return $res;
	}

	/**
	 * Generate image using DALL-E model.
	 *
	 * @param array<string, mixed> $request
	 * @return array<string, mixed>
	 */
	public function generate_image( array $request ): array {
		if ( empty( $this->api_key ) ) {
			return array(
				'success'   => false,
				'code'      => 'acbseo_ai_no_api_key',
				'message'   => 'OpenAI API key is missing.',
				'retryable' => false,
			);
		}

		$prompt = (string) ( $request['prompt'] ?? 'Professional editorial featured blog header illustration.' );

		$body = array(
			'model'  => $this->image_model,
			'prompt' => $prompt,
			'n'      => 1,
			'size'   => (string) ( $request['size'] ?? '1024x1024' ),
		);

		$start_time = microtime( true );
		$response   = wp_remote_post(
			'https://api.openai.com/v1/images/generations', // phpcs:ignore PluginCheck.CodeAnalysis.AIProvider.DirectIntegration -- The site owner supplies their own OpenAI key; disclosed in readme "External services".
			array(
				'timeout' => 120,
				'headers' => array(
					'Authorization' => 'Bearer ' . $this->api_key,
					'Content-Type'  => 'application/json',
				),
				'body'    => (string) wp_json_encode( $body ),
			)
		);

		$latency = (int) ( ( microtime( true ) - $start_time ) * 1000 );

		if ( is_wp_error( $response ) ) {
			return array(
				'success'   => false,
				'code'      => 'acbseo_ai_network_error',
				'message'   => $response->get_error_message(),
				'retryable' => true,
			);
		}

		$status_code = wp_remote_retrieve_response_code( $response );
		$raw_body    = wp_remote_retrieve_body( $response );
		$data        = json_decode( $raw_body, true );

		if ( 200 !== $status_code ) {
			return $this->parse_error_response( $status_code, $data );
		}

		// GPT Image models return base64 data; older compatible APIs return a URL.
		$image_url = (string) ( $data['data'][0]['url'] ?? '' );
		if ( ! empty( $data['data'][0]['b64_json'] ) ) {
			$image_url = 'data:image/png;base64,' . $data['data'][0]['b64_json'];
		}
		if ( '' === $image_url ) {
			return array(
				'success'   => false,
				'provider'  => 'openai',
				'model'     => $this->image_model,
				'code'      => 'acbseo_ai_empty_response',
				'message'   => 'OpenAI returned no image data.',
				'retryable' => true,
			);
		}

		$input_tokens  = (int) ( $data['usage']['input_tokens'] ?? 0 );
		$output_tokens = (int) ( $data['usage']['output_tokens'] ?? 0 );
		$cost          = $output_tokens > 0
			? ACBS_Pricing_Service::calculate_image_token_cost( $input_tokens, $output_tokens )
			: ACBS_Pricing_Service::calculate_image_cost( $this->image_model, 1 );

		return array(
			'success'        => true,
			'provider'       => 'openai',
			'model'          => $this->image_model,
			'image_url'      => $image_url,
			'input_tokens'   => $input_tokens,
			'output_tokens'  => $output_tokens,
			'estimated_cost' => $cost,
			'latency_ms'     => $latency,
		);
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
			'estimated_cost' => floatval( $response['estimated_cost'] ?? 0.0 ),
		);
	}

	/**
	 * Send HTTP Request with single automatic retry on transient failure.
	 */
	private function http_request( string $url, array $body, string $operation ): array {
		$attempt = 0;
		$max_attempts = 2;
		$response = null;
		$start_time = microtime( true );

		while ( $attempt < $max_attempts ) {
			$attempt++;
			$response = wp_remote_post(
				$url,
				array(
					'timeout' => 180, // A long article from a reasoning model can take minutes.
					'headers' => array(
						'Authorization' => 'Bearer ' . $this->api_key,
						'Content-Type'  => 'application/json',
					),
					'body'    => (string) wp_json_encode( $body ),
				)
			);

			if ( ! is_wp_error( $response ) ) {
				$status_code = wp_remote_retrieve_response_code( $response );
				// If not 429 or 5xx, break retry loop.
				if ( 429 !== $status_code && $status_code < 500 ) {
					break;
				}
			} elseif ( str_contains( $response->get_error_message(), 'cURL error 28' ) ) {
				break; // Timed out: the request may still be billed, so do not send it again.
			}

			if ( $attempt < $max_attempts ) {
				sleep( 1 ); // Wait 1 sec before retrying transient failure
			}
		}

		$latency = (int) ( ( microtime( true ) - $start_time ) * 1000 );

		if ( is_wp_error( $response ) ) {
			return array(
				'success'   => false,
				'code'      => 'acbseo_ai_network_error',
				'message'   => $response->get_error_message(),
				'retryable' => true,
			);
		}

		$status_code = wp_remote_retrieve_response_code( $response );
		$raw_body    = wp_remote_retrieve_body( $response );
		$data        = json_decode( $raw_body, true );

		if ( 200 !== $status_code ) {
			return $this->parse_error_response( $status_code, $data );
		}

		$content       = $data['choices'][0]['message']['content'] ?? '';
		$prompt_tokens = intval( $data['usage']['prompt_tokens'] ?? 0 );
		$comp_tokens   = intval( $data['usage']['completion_tokens'] ?? 0 );

		$cost = ACBS_Pricing_Service::calculate_text_cost( $this->text_model, $prompt_tokens, $comp_tokens );

		if ( '' === trim( (string) $content ) ) {
			return array(
				'success'   => false,
				'provider'  => 'openai',
				'model'     => $this->text_model,
				'code'      => 'acbseo_ai_empty_response',
				'message'   => 'OpenAI returned an empty response.',
				'retryable' => true,
			);
		}

		return array(
			'success'        => true,
			'provider'       => 'openai',
			'model'          => $this->text_model,
			'request_id'     => sanitize_text_field( $data['id'] ?? '' ),
			'text'           => $content,
			'input_tokens'   => $prompt_tokens,
			'output_tokens'  => $comp_tokens,
			'cached_tokens'  => intval( $data['usage']['prompt_tokens_details']['cached_tokens'] ?? 0 ),
			'estimated_cost' => $cost,
			'latency_ms'     => $latency,
		);
	}

	/**
	 * Parse non-200 HTTP error responses into structured plugin errors.
	 */
	private function parse_error_response( int $status_code, mixed $data ): array {
		$err_msg  = $data['error']['message'] ?? 'Unknown OpenAI API error.';
		$err_type = $data['error']['type'] ?? '';

		if ( 401 === $status_code ) {
			return array(
				'success'   => false,
				'code'      => 'acbseo_ai_invalid_key',
				'message'   => 'Invalid API key provided. Please verify your OpenAI credentials.',
				'retryable' => false,
			);
		}

		if ( 429 === $status_code ) {
			return array(
				'success'   => false,
				'code'      => 'acbseo_ai_rate_limit',
				'message'   => 'AI provider rate limit reached or quota exceeded: ' . $err_msg,
				'retryable' => true,
			);
		}

		return array(
			'success'   => false,
			'code'      => 'acbseo_ai_provider_error',
			'message'   => "OpenAI error ({$status_code}): {$err_msg}",
			'retryable' => ( $status_code >= 500 ),
		);
	}
}


<?php
/**
 * Settings Management Class
 *
 * @package AI_Competitor_Blog_SEO
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ACBS_Settings {

	public const OPTION_NAME = 'acbseo_settings';

	/**
	 * Get default settings values.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_defaults(): array {
		return array(
			'ai_mode'                         => 'sandbox', // 'sandbox' or 'premium'
			'ai_provider'                     => 'openai',
			'openai_api_key'                  => '',
			'text_model'                      => 'gpt-6-luna',
			'image_model'                     => 'gpt-image-2.6-flare',
			'monthly_budget'                  => 50.00,
			'daily_generation_limit'          => 10,
			'daily_image_limit'               => 10,
			'api_log_retention_days'          => 30,
			'competitor_cache_retention_days' => 60,
			'delete_data_on_uninstall'        => 0,
		);
	}

	/**
	 * Get all settings merged with defaults.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_all(): array {
		$saved = get_option( self::OPTION_NAME, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		return array_merge( self::get_defaults(), $saved );
	}

	/**
	 * Get a specific setting value.
	 *
	 * @param string $key
	 * @param mixed $default
	 * @return mixed
	 */
	public static function get( string $key, mixed $default = null ): mixed {
		$all = self::get_all();
		return $all[ $key ] ?? $default ?? ( self::get_defaults()[ $key ] ?? null );
	}

	/**
	 * Update settings array.
	 *
	 * @param array<string, mixed> $new_settings
	 * @return bool
	 */
	public static function update( array $new_settings ): bool {
		$current  = self::get_all();
		// Ignore nested or null values so a malformed request keeps the saved setting.
		$new_settings = array_filter( $new_settings, 'is_scalar' );
		$sanitized = self::sanitize( array_merge( $current, $new_settings ) );
		return update_option( self::OPTION_NAME, $sanitized );
	}

	/**
	 * Sanitize settings inputs.
	 *
	 * @param array<string, mixed> $input
	 * @return array<string, mixed>
	 */
	public static function sanitize( array $input ): array {
		$defaults  = self::get_defaults();
		$sanitized = array();

		$sanitized['ai_mode']                         = in_array( $input['ai_mode'] ?? '', array( 'sandbox', 'premium' ), true ) ? $input['ai_mode'] : 'sandbox';
		$sanitized['ai_provider']                     = 'openai';
		$sanitized['openai_api_key']                  = sanitize_text_field( trim( (string) ( $input['openai_api_key'] ?? '' ) ) );
		$sanitized['text_model']                      = mb_substr( sanitize_text_field( (string) ( $input['text_model'] ?? '' ) ), 0, 100 ) ?: $defaults['text_model'];
		$sanitized['image_model']                     = mb_substr( sanitize_text_field( (string) ( $input['image_model'] ?? '' ) ), 0, 100 ) ?: $defaults['image_model'];
		$sanitized['monthly_budget']                  = max( 0.0, floatval( $input['monthly_budget'] ?? 50.00 ) );
		$sanitized['daily_generation_limit']          = max( 1, intval( $input['daily_generation_limit'] ?? 10 ) );
		$sanitized['daily_image_limit']               = max( 1, intval( $input['daily_image_limit'] ?? 10 ) );
		$sanitized['api_log_retention_days']          = max( 1, intval( $input['api_log_retention_days'] ?? 30 ) );
		$sanitized['competitor_cache_retention_days'] = max( 1, intval( $input['competitor_cache_retention_days'] ?? 60 ) );
		$sanitized['delete_data_on_uninstall']        = ! empty( $input['delete_data_on_uninstall'] ) ? 1 : 0;

		return $sanitized;
	}
}


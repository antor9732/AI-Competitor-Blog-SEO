<?php
/**
 * Settings Export & Import Service
 *
 * @package AI_Competitor_Blog_SEO
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ACBS_Settings_Exporter {

	public const SCHEMA_VERSION = 1;

	/**
	 * Export plugin configuration payload.
	 *
	 * @return array<string, mixed>
	 */
	public static function export_data(): array {
		$settings = ACBS_Settings::get_all();
		// Remove API key from exported backup for security.
		unset( $settings['openai_api_key'] );

		return array(
			'plugin'         => 'ai-competitor-blog-seo',
			'version'        => ACBS_VERSION,
			'schema_version' => self::SCHEMA_VERSION,
			'exported_at'    => current_time( 'mysql' ),
			'settings'       => $settings,
			'permissions'    => array(
				'capabilities' => ACBS_Permissions::get_all_capabilities(),
			),
		);
	}

	/**
	 * Import and validate JSON backup payload.
	 *
	 * @param array<string, mixed> $import_payload
	 * @return array{success: bool, message: string}
	 */
	public static function import_data( array $import_payload ): array {
		if ( empty( $import_payload['plugin'] ) || 'ai-competitor-blog-seo' !== $import_payload['plugin'] ) {
			return array(
				'success' => false,
				'message' => 'Invalid plugin backup format. Expected "ai-competitor-blog-seo".',
			);
		}

		$schema_ver = intval( $import_payload['schema_version'] ?? 0 );
		if ( $schema_ver > self::SCHEMA_VERSION ) {
			return array(
				'success' => false,
				'message' => 'Backup schema version is newer than supported by this plugin version.',
			);
		}

		$new_settings = $import_payload['settings'] ?? array();
		if ( ! is_array( $new_settings ) ) {
			return array(
				'success' => false,
				'message' => 'Invalid settings object in import file.',
			);
		}

		$sanitized = ACBS_Settings::sanitize( $new_settings );
		// Preserve existing API key if not present in backup file.
		if ( empty( $sanitized['openai_api_key'] ) ) {
			$sanitized['openai_api_key'] = (string) ACBS_Settings::get( 'openai_api_key', '' );
		}

		ACBS_Settings::update( $sanitized );

		return array(
			'success' => true,
			'message' => 'Plugin settings imported and restored successfully.',
		);
	}
}


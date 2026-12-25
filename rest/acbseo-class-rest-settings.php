<?php
/**
 * Settings REST Controller
 *
 * @package AI_Competitor_Blog_SEO
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ACBS_REST_Settings extends ACBS_REST_Controller {

	public function register_routes(): void {
		register_rest_route(
			$this->namespace,
			'/settings',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_settings' ),
					'permission_callback' => fn() => $this->check_permission( ACBS_Permissions::CAP_MANAGE_SETTINGS ),
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'update_settings' ),
					'permission_callback' => fn() => $this->check_permission( ACBS_Permissions::CAP_MANAGE_SETTINGS ),
				),
			)
		);

		register_rest_route(
			$this->namespace,
			'/settings/test-connection',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'test_connection' ),
				'permission_callback' => fn() => $this->check_permission( ACBS_Permissions::CAP_MANAGE_SETTINGS ),
			)
		);

		register_rest_route(
			$this->namespace,
			'/settings/export',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'export_settings' ),
				'permission_callback' => fn() => $this->check_permission( ACBS_Permissions::CAP_EXPORT_DATA ),
			)
		);

		register_rest_route(
			$this->namespace,
			'/settings/import',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'import_settings' ),
				'permission_callback' => fn() => $this->check_permission( ACBS_Permissions::CAP_IMPORT_DATA ),
			)
		);
	}

	public function get_settings( WP_REST_Request $request ): WP_REST_Response {
		return $this->success_response( $this->public_settings() );
	}

	/**
	 * Settings safe to send to the browser: never includes the raw API key.
	 *
	 * @return array<string, mixed>
	 */
	private function public_settings(): array {
		$settings = ACBS_Settings::get_all();
		$key      = (string) $settings['openai_api_key'];
		unset( $settings['openai_api_key'] );
		$settings['openai_api_key_masked'] = '' !== $key ? '••••••••' . substr( $key, -4 ) : '';

		return $settings;
	}

	public function update_settings( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$params = $request->get_json_params() ?: $request->get_body_params();
		if ( empty( $params ) || ! is_array( $params ) ) {
			return $this->error_response( 'acbseo_no_settings', 'No settings provided.' );
		}
		$current  = ACBS_Settings::get_all();

		// Preserve masked key if not modified.
		if ( is_string( $params['openai_api_key'] ?? null ) && str_contains( $params['openai_api_key'], '••••' ) ) {
			$params['openai_api_key'] = $current['openai_api_key'];
		}

		ACBS_Settings::update( $params );

		return $this->success_response(
			array(
				'message'  => 'Settings saved successfully.',
				'settings' => $this->public_settings(),
			)
		);
	}

	public function test_connection( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$res = ACBS_AI_Service::test_connection();

		if ( ! empty( $res['success'] ) && $res['success'] ) {
			return $this->success_response(
				array(
					'status'   => 'connected',
					'provider' => $res['provider'] ?? 'sandbox',
					'model'    => $res['model'] ?? 'default',
					'message'  => 'Connection test successful!',
				)
			);
		}

		return $this->error_response(
			$res['code'] ?? 'acbseo_connection_failed',
			$res['message'] ?? 'Connection test failed.'
		);
	}

	public function export_settings( WP_REST_Request $request ): WP_REST_Response {
		$data = ACBS_Settings_Exporter::export_data();
		return $this->success_response( $data );
	}

	public function import_settings( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$payload = $request->get_json_params();
		if ( ! is_array( $payload ) ) {
			return $this->error_response( 'acbseo_import_failed', 'Send the backup file as a JSON body.' );
		}
		// Accept a raw backup or a full API response wrapping it.
		if ( ! empty( $payload['success'] ) && isset( $payload['data'] ) && is_array( $payload['data'] ) ) {
			$payload = $payload['data'];
		}
		$result  = ACBS_Settings_Exporter::import_data( $payload );

		if ( ! $result['success'] ) {
			return $this->error_response( 'acbseo_import_failed', $result['message'] );
		}

		return $this->success_response( array( 'message' => $result['message'] ) );
	}
}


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
		$settings = ACBS_Settings::get_all();
		// Mask API Key in response for UI display security.
		if ( ! empty( $settings['openai_api_key'] ) ) {
			$settings['openai_api_key_masked'] = '••••••••' . substr( $settings['openai_api_key'], -4 );
		} else {
			$settings['openai_api_key_masked'] = '';
		}

		return $this->success_response( $settings );
	}

	public function update_settings( WP_REST_Request $request ): WP_REST_Response {
		$params   = $request->get_json_params();
		$current  = ACBS_Settings::get_all();

		// Preserve masked key if not modified.
		if ( isset( $params['openai_api_key'] ) && str_contains( (string) $params['openai_api_key'], '••••' ) ) {
			$params['openai_api_key'] = $current['openai_api_key'];
		}

		ACBS_Settings::update( $params );

		return $this->success_response(
			array(
				'message'  => 'Settings saved successfully.',
				'settings' => ACBS_Settings::get_all(),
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
		$result  = ACBS_Settings_Exporter::import_data( $payload );

		if ( ! $result['success'] ) {
			return $this->error_response( 'acbseo_import_failed', $result['message'] );
		}

		return $this->success_response( array( 'message' => $result['message'] ) );
	}
}


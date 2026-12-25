<?php
/**
 * Base REST Controller
 *
 * @package AI_Competitor_Blog_SEO
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

abstract class ACBS_REST_Controller extends WP_REST_Controller {

	protected $namespace = 'acbs/v1';

	/**
	 * Permission check callback.
	 *
	 * @param string $cap
	 * @return true|WP_Error
	 */
	protected function check_permission( string $cap = ACBS_Permissions::CAP_VIEW_DASHBOARD ): bool|WP_Error {
		if ( current_user_can( $cap ) || current_user_can( 'manage_options' ) ) {
			return true;
		}

		return new WP_Error(
			'acbseo_rest_forbidden',
			__( 'You do not have permission to access this resource.', 'ai-competitor-blog-seo' ),
			array( 'status' => 403 )
		);
	}

	/**
	 * A request value as a string; arrays and objects are treated as not sent.
	 */
	protected function text_param( WP_REST_Request $request, string $name, string $fallback = '' ): string {
		$value = $request->get_param( $name );
		return is_scalar( $value ) ? (string) $value : $fallback;
	}

	/**
	 * Format success response payload.
	 *
	 * @param mixed $data
	 * @param int $status
	 * @return WP_REST_Response
	 */
	protected function success_response( mixed $data, int $status = 200 ): WP_REST_Response {
		return new WP_REST_Response(
			array(
				'success' => true,
				'data'    => $data,
			),
			$status
		);
	}

	/**
	 * Format error response.
	 *
	 * @param string $code
	 * @param string $message
	 * @param int $status
	 * @return WP_Error
	 */
	protected function error_response( string $code, string $message, int $status = 400 ): WP_Error {
		return new WP_Error(
			$code,
			$message,
			array( 'status' => $status )
		);
	}
}


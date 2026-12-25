<?php
/**
 * API Usage Logger
 *
 * @package AI_Competitor_Blog_SEO
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Reads and writes the plugin's own custom tables, which have no core API and must return live data.

class ACBS_Usage_Logger {

	/**
	 * Log an API request.
	 *
	 * @param array<string, mixed> $data
	 * @return int Created log ID.
	 */
	public static function log( array $data ): int {
		global $wpdb;

		$table = $wpdb->prefix . 'acbseo_api_logs';

		$input_tokens  = intval( $data['input_tokens'] ?? 0 );
		$output_tokens = intval( $data['output_tokens'] ?? 0 );
		$model         = sanitize_text_field( $data['model'] ?? 'sandbox-model' );
		$provider      = sanitize_text_field( $data['provider'] ?? 'sandbox' );
		$operation     = sanitize_text_field( $data['operation'] ?? 'text_generation' );

		$estimated_cost = floatval( $data['estimated_cost'] ?? 0.0 );
		if ( $estimated_cost <= 0.0 && 'sandbox' !== $provider ) {
			if ( 'image_generation' === $operation ) {
				$estimated_cost = ACBS_Pricing_Service::calculate_image_cost( $model, 1 );
			} else {
				$estimated_cost = ACBS_Pricing_Service::calculate_text_cost( $model, $input_tokens, $output_tokens );
			}
		}

		$inserted = $wpdb->insert(
			$table,
			array(
				'user_id'        => get_current_user_id(),
				'job_id'         => intval( $data['job_id'] ?? 0 ),
				'provider'       => $provider,
				'operation'      => $operation,
				'model'          => $model,
				'request_id'     => sanitize_text_field( $data['request_id'] ?? '' ),
				'input_tokens'   => $input_tokens,
				'output_tokens'  => $output_tokens,
				'cached_tokens'  => intval( $data['cached_tokens'] ?? 0 ),
				'total_tokens'   => $input_tokens + $output_tokens,
				'estimated_cost' => $estimated_cost,
				'currency'       => 'USD',
				'status'         => sanitize_text_field( $data['status'] ?? 'success' ),
				'error_code'     => sanitize_text_field( $data['error_code'] ?? '' ),
				'latency_ms'     => intval( $data['latency_ms'] ?? 0 ),
				'created_at'     => current_time( 'mysql' ),
			),
			array( '%d', '%d', '%s', '%s', '%s', '%s', '%d', '%d', '%d', '%d', '%f', '%s', '%s', '%s', '%d', '%s' )
		);

		return $inserted ? (int) $wpdb->insert_id : 0;
	}

	/**
	 * Get monthly spend in USD for current month.
	 *
	 * @return float
	 */
	public static function get_monthly_spend(): float {
		global $wpdb;

		$table       = $wpdb->prefix . 'acbseo_api_logs';
		$start_month = current_time( 'Y-m-01 00:00:00' );

		$sum = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT SUM(estimated_cost) FROM %i WHERE created_at >= %s AND status = 'success'",
				$table,
				$start_month
			)
		);

		return floatval( $sum ?? 0.0 );
	}

	/**
	 * Get daily generation count for current date.
	 *
	 * @param string $operation Operation filter e.g. 'text_generation' or 'image_generation'
	 * @return int
	 */
	public static function get_daily_count( string $operation = 'text_generation' ): int {
		global $wpdb;

		$table      = $wpdb->prefix . 'acbseo_api_logs';
		$start_date = current_time( 'Y-m-d 00:00:00' );

		$count = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM %i WHERE created_at >= %s AND operation = %s AND status = 'success'",
				$table,
				$start_date,
				$operation
			)
		);

		return intval( $count ?? 0 );
	}

	/**
	 * Delete logs older than X days according to retention settings.
	 *
	 * @param int $days
	 * @return int Number of deleted records.
	 */
	public static function cleanup_old_logs( int $days = 30 ): int {
		global $wpdb;

		$table      = $wpdb->prefix . 'acbseo_api_logs';
		// Never delete the current month: the monthly budget is calculated from these rows.
		$cutoff_date = min( wp_date( 'Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS ), current_time( 'Y-m-01 00:00:00' ) );

		return (int) $wpdb->query(
			$wpdb->prepare(
				'DELETE FROM %i WHERE created_at < %s',
				$table,
				$cutoff_date
			)
		);
	}
}


<?php
/**
 * Cache Management Class
 *
 * @package AI_Competitor_Blog_SEO
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ACBS_Cache {

	public const CACHE_GROUP = 'acbseo_cache';

	/**
	 * Set a cached transient item.
	 *
	 * @param string $key
	 * @param mixed $value
	 * @param int $expiration Expiration time in seconds. Default 3600 (1 hour).
	 * @return bool
	 */
	public static function set( string $key, mixed $value, int $expiration = 3600 ): bool {
		$transient_key = 'acbseo_' . md5( $key );
		return set_transient( $transient_key, $value, $expiration );
	}

	/**
	 * Get a cached transient item.
	 *
	 * @param string $key
	 * @return mixed
	 */
	public static function get( string $key ): mixed {
		$transient_key = 'acbseo_' . md5( $key );
		return get_transient( $transient_key );
	}

	/**
	 * Delete a cached transient item.
	 *
	 * @param string $key
	 * @return bool
	 */
	public static function delete( string $key ): bool {
		$transient_key = 'acbseo_' . md5( $key );
		return delete_transient( $transient_key );
	}

	/**
	 * Flush all plugin transients from database.
	 */
	public static function flush_all(): void {
		global $wpdb;
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_acbseo_%' OR option_name LIKE '_transient_timeout_acbseo_%'" );
	}
}


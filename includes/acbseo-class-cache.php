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

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Reads and writes the plugin's own custom tables, which have no core API and must return live data.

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
		$wpdb->query(
			$wpdb->prepare(
				'DELETE FROM %i WHERE option_name LIKE %s OR option_name LIKE %s',
				$wpdb->options,
				$wpdb->esc_like( '_transient_acbseo_' ) . '%',
				$wpdb->esc_like( '_transient_timeout_acbseo_' ) . '%'
			)
		);
	}
}


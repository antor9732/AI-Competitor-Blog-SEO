<?php
/**
 * Runs when the plugin is deleted.
 *
 * @package AI_Competitor_Blog_SEO
 */

declare(strict_types=1);

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

require_once __DIR__ . '/includes/acbseo-class-permissions.php';

/**
 * Clean up the current site.
 */
function acbseo_uninstall_site(): void {
	global $wpdb;

	wp_clear_scheduled_hook( 'acbseo_cron_process_jobs' );
	wp_clear_scheduled_hook( 'acbseo_cron_cleanup_logs' );

	// Keep user data unless the admin explicitly opted in to delete it.
	$settings = get_option( 'acbseo_settings', array() );
	if ( empty( $settings['delete_data_on_uninstall'] ) ) {
		return;
	}

	ACBS_Permissions::remove_capabilities();

	$tables = array( 'competitors', 'competitor_content', 'api_logs', 'jobs', 'seo_audits', 'similarity_results' );
	foreach ( $tables as $table ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange -- Removing the plugin's own tables on uninstall.
		$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . 'acbseo_' . $table ) );
	}

	delete_option( 'acbseo_spawn_secret' );
	delete_option( 'acbseo_settings' );
	delete_option( 'acbseo_db_version' );
	delete_option( 'acbseo_installed_version' );
}

if ( is_multisite() ) {
	foreach ( get_sites( array( 'fields' => 'ids', 'number' => 0 ) ) as $acbseo_site_id ) {
		switch_to_blog( $acbseo_site_id );
		acbseo_uninstall_site();
		restore_current_blog();
	}
} else {
	acbseo_uninstall_site();
}
